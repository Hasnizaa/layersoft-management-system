<?php

namespace App\Services;

use App\Models\Board;
use App\Models\BoardMilestone;
use App\Models\Card;
use App\Models\Claim;
use App\Models\Document;
use App\Models\LeaveRequest;
use App\Models\Memo;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly ProjectProgressService $projectProgressService,
    ) {}

    /**
     * Gather metrics and activity lists for the administrator dashboard.
     *
     * @return array<string, mixed>
     */
    public function adminData(): array
    {
        $today = now()->toDateString();

        $pendingLeaveCount = LeaveRequest::query()
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->count();

        $pendingClaimCount = Claim::query()
            ->where('status', Claim::STATUS_PENDING)
            ->count();

        $staffOnLeaveToday = LeaveRequest::query()
            ->with(['user', 'leaveType'])
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->get();

        $recentLeaves = LeaveRequest::query()
            ->with(['user', 'leaveType'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (LeaveRequest $leave): array => [
                'type' => 'leave',
                'user_name' => $leave->user->name,
                'summary' => $leave->leaveType->name.' ('.$leave->days.' '.__('dashboard.days').')',
                'status' => $leave->status,
                'created_at' => $leave->created_at,
                'url' => route('admin.leave-requests.index'),
            ]);

        $recentClaims = Claim::query()
            ->with('user')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Claim $claim): array => [
                'type' => 'claim',
                'user_name' => $claim->user->name,
                'summary' => $claim->title.' (RM '.number_format((float) $claim->total_amount, 2).')',
                'status' => $claim->status,
                'created_at' => $claim->created_at,
                'url' => route('admin.claims.show', $claim),
            ]);

        $recentActivities = collect($recentLeaves)
            ->merge($recentClaims)
            ->sortByDesc('created_at')
            ->take(5)
            ->values();

        $documentsThisMonthCount = Document::query()
            ->where('is_latest', true)
            ->whereYear('doc_date', now()->year)
            ->whereMonth('doc_date', now()->month)
            ->count();

        $activeBoards = Board::query()
            ->where('is_archived', false)
            ->with([
                'lists' => fn ($q) => $q->where('is_archived', false)->select('id', 'board_id', 'is_done_list', 'is_archived', 'position'),
                'lists.cards' => fn ($q) => $q->where('is_archived', false)->select('id', 'board_list_id', 'is_done', 'is_archived', 'due_at'),
            ])
            ->get(['id', 'name', 'status', 'start_date', 'end_date']);

        $activeProjectsCount = $activeBoards->count();
        $projectHealthSummary = [
            'on_track' => 0,
            'at_risk' => 0,
            'overdue' => 0,
            'completed' => 0,
            'no_timeline' => 0,
        ];
        foreach ($activeBoards as $board) {
            $health = $this->projectProgressService->forBoard($board)['health'];
            $projectHealthSummary[$health] = ($projectHealthSummary[$health] ?? 0) + 1;
        }

        $overdueProjectCardsCount = Card::query()
            ->where('is_done', false)
            ->where('is_archived', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->whereHas('boardList.board', fn ($q) => $q->where('is_archived', false))
            ->count();

        $openTicketsCount = Ticket::query()->open()->count();
        $unassignedTicketsCount = Ticket::query()->whereNull('assigned_to')->open()->count();
        $overdueTicketsCount = Ticket::query()->overdue()->count();
        $resolvedThisWeekCount = Ticket::query()
            ->where('status', Ticket::STATUS_RESOLVED)
            ->where('resolved_at', '>=', now()->startOfWeek())
            ->count();

        return [
            'pendingLeaveCount' => $pendingLeaveCount,
            'pendingClaimCount' => $pendingClaimCount,
            'openTicketsCount' => $openTicketsCount,
            'unassignedTicketsCount' => $unassignedTicketsCount,
            'overdueTicketsCount' => $overdueTicketsCount,
            'resolvedThisWeekCount' => $resolvedThisWeekCount,
            'activeProjectsCount' => $activeProjectsCount,
            'overdueProjectCardsCount' => $overdueProjectCardsCount,
            'projectHealthSummary' => $projectHealthSummary,
            'documentsThisMonthCount' => $documentsThisMonthCount,
            'staffOnLeaveToday' => $staffOnLeaveToday,
            'recentActivities' => $recentActivities,
        ];
    }

    /**
     * Gather personal balances, requests, and memos for the staff user dashboard.
     *
     * @return array<string, mixed>
     */
    public function userData(User $user): array
    {
        $year = now()->year;
        $balances = $this->leaveService->ensureBalancesForUser($user, $year);

        $recentLeaves = LeaveRequest::query()
            ->with('leaveType')
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (LeaveRequest $leave): array => [
                'type' => 'leave',
                'title' => $leave->leaveType->name.' ('.$leave->days.' '.__('dashboard.days').')',
                'subtitle' => $leave->start_date->format('d/m/Y').' - '.$leave->end_date->format('d/m/Y'),
                'status' => $leave->status,
                'created_at' => $leave->created_at,
                'url' => route('modules.leave'),
            ]);

        $recentClaims = Claim::query()
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Claim $claim): array => [
                'type' => 'claim',
                'title' => $claim->title,
                'subtitle' => 'RM '.number_format((float) $claim->total_amount, 2).' | '.$claim->claim_date->format('d/m/Y'),
                'status' => $claim->status,
                'created_at' => $claim->created_at,
                'url' => route('claims.show', $claim),
            ]);

        $recentRequests = collect($recentLeaves)
            ->merge($recentClaims)
            ->sortByDesc('created_at')
            ->take(5)
            ->values();

        $canAccessMemo = $user->canAccess('memo');
        $latestMemos = $canAccessMemo
            ? Memo::query()
                ->orderByDesc('memo_date')
                ->orderByDesc('id')
                ->take(3)
                ->get()
            : new Collection;

        $projectCardsQuery = Card::query()
            ->with(['boardList.board'])
            ->where('is_done', false)
            ->where('is_archived', false)
            ->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->whereHas('boardList.board', fn ($q) => $q->where('is_archived', false));

        $projectTasksCount = (clone $projectCardsQuery)->count();
        $overdueProjectTasksCount = (clone $projectCardsQuery)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();
        $upcomingProjectTasks = (clone $projectCardsQuery)
            ->orderByRaw('due_at is null, due_at asc')
            ->take(5)
            ->get()
            ->map(fn (Card $card) => [
                'id' => $card->id,
                'title' => $card->title,
                'board_name' => $card->boardList?->board?->name,
                'due_at' => $card->due_at,
                'is_overdue' => $card->isOverdue(),
                'url' => $card->boardList?->board ? route('projects.boards.show', $card->boardList->board).'?card='.$card->id : '#',
            ]);

        $upcomingMilestones = BoardMilestone::query()
            ->with('board:id,name')
            ->where('is_done', false)
            ->whereDate('due_date', '>=', now()->toDateString())
            ->whereDate('due_date', '<=', now()->addDays(14)->toDateString())
            ->whereHas('board', function ($q) use ($user) {
                $q->where('is_archived', false);
                if (! $user->is_admin) {
                    $q->whereHas('members', fn ($m) => $m->where('users.id', $user->id));
                }
            })
            ->orderBy('due_date')
            ->take(5)
            ->get()
            ->map(fn (BoardMilestone $m) => [
                'id' => $m->id,
                'title' => $m->title,
                'due_date' => $m->due_date,
                'board_name' => $m->board?->name,
                'url' => $m->board ? route('projects.boards.show', $m->board) : '#',
            ]);

        $myDueSoonCards = Card::query()
            ->with(['boardList.board'])
            ->where('is_done', false)
            ->where('is_archived', false)
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->whereHas('boardList.board', fn ($q) => $q->where('is_archived', false))
            ->orderBy('due_at')
            ->take(5)
            ->get()
            ->map(fn (Card $card) => [
                'id' => $card->id,
                'title' => $card->title,
                'board_name' => $card->boardList?->board?->name,
                'due_at' => $card->due_at,
                'url' => $card->boardList?->board ? route('projects.boards.show', $card->boardList->board).'?card='.$card->id : '#',
            ]);

        return [
            'year' => $year,
            'balances' => $balances,
            'recentRequests' => $recentRequests,
            'canAccessMemo' => $canAccessMemo,
            'latestMemos' => $latestMemos,
            'projectTasksCount' => $projectTasksCount,
            'overdueProjectTasksCount' => $overdueProjectTasksCount,
            'upcomingProjectTasks' => $upcomingProjectTasks,
            'upcomingMilestones' => $upcomingMilestones,
            'myDueSoonCards' => $myDueSoonCards,
        ];
    }
}

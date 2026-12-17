<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreBoardRequest;
use App\Http\Requests\Project\UpdateBoardRequest;
use App\Http\Requests\Project\UpdateBoardTimelineRequest;
use App\Models\Board;
use App\Models\User;
use App\Services\BoardService;
use App\Services\CardService;
use App\Services\ProjectProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectBoardController extends Controller
{
    public function __construct(
        private readonly BoardService $boardService,
        private readonly ProjectProgressService $progressService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Board::class);

        $archived = $request->string('tab')->toString() === 'archived';
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString() ?: null;
        $health = $request->string('health')->toString() ?: null;
        $sort = $request->string('sort')->toString() ?: 'end_date';

        $boards = $this->boardService->paginateForUser($request->user(), $search, $archived, 12, $status, $health, $sort);
        $boardProgress = $this->progressService->summaryForBoards($boards->getCollection());

        $users = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'is_admin']);

        return view('projects.index', [
            'boards' => $boards,
            'search' => $search,
            'archived' => $archived,
            'boardColors' => config('projects.board_colors', []),
            'boardStatuses' => config('projects.statuses', []),
            'healthColors' => config('projects.health', []),
            'templates' => config('projects.templates', []),
            'users' => $users,
            'canCreate' => $request->user()->can('create', Board::class),
            'statusFilter' => $status,
            'healthFilter' => $health,
            'sort' => $sort,
            'boardProgress' => $boardProgress,
        ]);
    }

    public function store(StoreBoardRequest $request): RedirectResponse
    {
        Gate::authorize('create', Board::class);

        $board = $this->boardService->create($request->user(), $request->validated());

        return redirect()->route('projects.boards.show', $board)
            ->with('status', __('projects.board_created'));
    }

    public function show(Request $request, Board $board): View
    {
        Gate::authorize('view', $board);

        $board->load([
            'owner:id,name',
            'members:id,name',
            'labels' => fn ($q) => $q->orderBy('name'),
            'lists' => fn ($q) => $q->orderBy('position'),
            'lists.cards' => fn ($q) => $q->orderBy('position'),
            'lists.cards.members:id,name',
            'lists.cards.labels:id,board_id,name,color',
            'lists.cards.checklists.items:id,checklist_id,is_done',
            'milestones' => fn ($q) => $q->orderBy('due_date')->orderBy('id'),
        ])->loadCount(['activities']);

        // counts for badges
        $board->lists->each(function ($list) {
            $list->cards->loadCount(['comments', 'attachments']);
        });

        $activeLists = $board->lists->where('is_archived', false)->values();
        $archivedLists = $board->lists->where('is_archived', true)->values();
        $archivedCards = $board->lists->flatMap(fn ($l) => $l->cards->where('is_archived', true)->map(fn ($c) => [
            'id' => $c->id,
            'title' => $c->title,
            'list_name' => $l->name,
        ]))->values();

        $users = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $activities = $board->activities()->with('user:id,name', 'card:id,title')->latest('created_at')->limit(30)->get();
        $progress = $this->progressService->forBoard($board);

        $timelineCards = function ($cards) use ($board) {
            return $cards->where('is_archived', false)->map(function ($card) use ($board) {
                $checklistItems = $card->checklists->flatMap(fn ($checklist) => $checklist->items);
                $checklistTotal = $checklistItems->count();
                $checklistDone = $checklistItems->where('is_done', true)->count();

                return [
                    'id' => $card->id,
                    'title' => $card->title,
                    'start_at' => $card->start_at?->format('Y-m-d'),
                    'due_at' => $card->due_at?->format('Y-m-d'),
                    'is_done' => (bool) $card->is_done,
                    'is_overdue' => $card->isOverdue(),
                    'range_warning' => app(CardService::class)->rangeWarning($card, $board),
                    'list_id' => $card->board_list_id,
                    'label_ids' => $card->labels->pluck('id')->values()->all(),
                    'member_ids' => $card->members->pluck('id')->values()->all(),
                    'search' => mb_strtolower($card->title.' '.($card->description ?? '')),
                    'due_bucket' => ! $card->due_at ? 'none' : ($card->isOverdue() && ! $card->is_done ? 'overdue' : ($card->due_at->isSameWeek(now()) ? 'week' : 'upcoming')),
                    'label_color' => $card->labels->first()?->color,
                    'checklist_percent' => $checklistTotal > 0 ? (int) round($checklistDone / $checklistTotal * 100) : ($card->is_done ? 100 : 0),
                ];
            })->values();
        };

        $timelineData = [
            'board_id' => $board->id,
            'board_start' => $board->start_date?->format('Y-m-d'),
            'board_end' => $board->end_date?->format('Y-m-d'),
            'lists' => $activeLists->map(fn ($list) => [
                'id' => $list->id,
                'name' => $list->name,
                'cards' => $timelineCards($list->cards)->filter(fn ($card) => $card['start_at'] || $card['due_at'])->values(),
                'no_date_cards' => $timelineCards($list->cards)->filter(fn ($card) => ! $card['start_at'] && ! $card['due_at'])->values(),
            ])->values(),
            'milestones' => $board->milestones->map(fn ($milestone) => [
                'id' => $milestone->id,
                'title' => $milestone->title,
                'due_date' => $milestone->due_date->format('Y-m-d'),
                'is_done' => (bool) $milestone->is_done,
            ])->values(),
        ];

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'member' => (string) $request->query('member', ''),
            'label' => (string) $request->query('label', ''),
            'due' => (string) $request->query('due', ''),
        ];

        $view = $request->query('view') === 'timeline' ? 'timeline' : 'board';

        return view('projects.show', [
            'board' => $board,
            'activeLists' => $activeLists,
            'archivedLists' => $archivedLists,
            'archivedCards' => $archivedCards,
            'boardColors' => config('projects.board_colors', []),
            'labelColors' => config('projects.label_colors', []),
            'users' => $users,
            'activities' => $activities,
            'filters' => $filters,
            'viewMode' => $view,
            'progress' => $progress,
            'timelineData' => $timelineData,
            'boardStatuses' => config('projects.statuses', []),
            'healthColors' => config('projects.health', []),
            'canManageBoard' => $request->user()->can('update', $board),
            'canManageMembers' => $request->user()->can('manageMembers', $board),
            'canManageContent' => $request->user()->can('manageBoardContent', $board),
        ]);
    }

    public function update(UpdateBoardRequest $request, Board $board): RedirectResponse
    {
        Gate::authorize('update', $board);
        $this->boardService->update($board, $request->validated());
        return redirect()->route('projects.boards.show', $board)->with('status', __('projects.board_updated'));
    }

    public function updateTimeline(UpdateBoardTimelineRequest $request, Board $board): RedirectResponse
    {
        Gate::authorize('update', $board);
        $this->boardService->update($board, $request->validated());
        return redirect()->route('projects.boards.show', $board)->with('status', __('projects.timeline_updated'));
    }

    public function archive(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('archive', $board);
        $archived = $request->boolean('archived', true);
        $this->boardService->archive($board, $archived);

        $message = $archived ? __('projects.board_archived') : __('projects.board_restored');
        $route = $archived ? route('modules.project') : route('projects.boards.show', $board);

        return redirect($route)->with('status', $message);
    }
}

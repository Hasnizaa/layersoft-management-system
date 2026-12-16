<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreBoardRequest;
use App\Http\Requests\Project\UpdateBoardRequest;
use App\Models\Board;
use App\Models\User;
use App\Services\BoardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectBoardController extends Controller
{
    public function __construct(private readonly BoardService $boardService)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Board::class);

        $archived = $request->string('tab')->toString() === 'archived';
        $search = $request->string('search')->toString();

        $boards = $this->boardService->paginateForUser($request->user(), $search, $archived);

        $users = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'is_admin']);

        return view('projects.index', [
            'boards' => $boards,
            'search' => $search,
            'archived' => $archived,
            'boardColors' => config('projects.board_colors', []),
            'templates' => config('projects.templates', []),
            'users' => $users,
            'canCreate' => $request->user()->can('create', Board::class),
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

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'member' => (string) $request->query('member', ''),
            'label' => (string) $request->query('label', ''),
            'due' => (string) $request->query('due', ''),
        ];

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

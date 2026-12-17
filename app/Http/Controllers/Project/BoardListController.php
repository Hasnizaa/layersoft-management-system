<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Services\BoardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BoardListController extends Controller
{
    public function __construct(private readonly BoardService $boardService) {}

    public function store(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('manageBoardContent', $board);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $this->boardService->createList($board, $data['name'], $request->user());
        return redirect()->route('projects.boards.show', $board);
    }

    public function update(Request $request, BoardList $list): RedirectResponse
    {
        $list->loadMissing('board');
        Gate::authorize('manageBoardContent', $list->board);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'is_done_list' => ['sometimes', 'boolean'],
        ]);

        // Only admin/owner can mark a list as done list.
        if (array_key_exists('is_done_list', $data)) {
            Gate::authorize('update', $list->board);
        }

        $list->update($data);
        return redirect()->route('projects.boards.show', $list->board_id);
    }

    public function move(Request $request, BoardList $list)
    {
        $list->loadMissing('board');
        Gate::authorize('manageBoardContent', $list->board);
        $data = $request->validate(['position' => ['required', 'integer', 'min:0']]);
        $this->boardService->moveList($list, (int) $data['position']);
        return response()->json(['ok' => true]);
    }

    public function archive(BoardList $list): RedirectResponse
    {
        $list->loadMissing('board');
        Gate::authorize('manageBoardContent', $list->board);
        $list->update(['is_archived' => true]);
        return redirect()->route('projects.boards.show', $list->board_id)->with('status', __('projects.list_archived'));
    }

    public function restore(BoardList $list): RedirectResponse
    {
        $list->loadMissing('board');
        Gate::authorize('manageBoardContent', $list->board);
        $list->update(['is_archived' => false]);
        return redirect()->route('projects.boards.show', $list->board_id)->with('status', __('projects.list_restored'));
    }
}

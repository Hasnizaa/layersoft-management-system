<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreLabelRequest;
use App\Http\Requests\Project\UpdateLabelRequest;
use App\Models\Board;
use App\Models\BoardLabel;
use App\Services\BoardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class LabelController extends Controller
{
    public function __construct(private readonly BoardService $boardService) {}

    public function store(StoreLabelRequest $request, Board $board): RedirectResponse
    {
        Gate::authorize('manageBoardContent', $board);
        $this->boardService->createLabel($board, $request->validated());
        return redirect()->route('projects.boards.show', $board)->with('status', __('projects.label_created'));
    }

    public function update(UpdateLabelRequest $request, BoardLabel $label): RedirectResponse
    {
        $label->loadMissing('board');
        Gate::authorize('manageBoardContent', $label->board);
        $this->boardService->updateLabel($label, $request->validated());
        return redirect()->route('projects.boards.show', $label->board_id)->with('status', __('projects.label_updated'));
    }

    public function destroy(BoardLabel $label): RedirectResponse
    {
        $label->loadMissing('board');
        Gate::authorize('manageBoardContent', $label->board);
        $boardId = $label->board_id;
        $label->delete();
        return redirect()->route('projects.boards.show', $boardId)->with('status', __('projects.label_deleted'));
    }
}

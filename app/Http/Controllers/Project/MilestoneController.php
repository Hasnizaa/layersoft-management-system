<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreMilestoneRequest;
use App\Http\Requests\Project\UpdateMilestoneRequest;
use App\Models\Board;
use App\Models\BoardMilestone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MilestoneController extends Controller
{
    public function store(StoreMilestoneRequest $request, Board $board): RedirectResponse
    {
        Gate::authorize('update', $board);
        $board->milestones()->create($request->validated() + ['created_by' => $request->user()->id]);
        return back()->with('status', __('projects.milestone_created'));
    }

    public function update(UpdateMilestoneRequest $request, BoardMilestone $milestone): RedirectResponse
    {
        $milestone->loadMissing('board');
        Gate::authorize('update', $milestone->board);
        $milestone->update($request->validated());
        return back()->with('status', __('projects.milestone_updated'));
    }

    public function destroy(BoardMilestone $milestone): RedirectResponse
    {
        $milestone->loadMissing('board');
        Gate::authorize('update', $milestone->board);
        $milestone->delete();
        return back()->with('status', __('projects.milestone_deleted'));
    }
}

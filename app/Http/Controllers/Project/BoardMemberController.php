<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\AddBoardMemberRequest;
use App\Models\Board;
use App\Models\User;
use App\Notifications\BoardMemberAddedNotification;
use App\Services\BoardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class BoardMemberController extends Controller
{
    public function __construct(private readonly BoardService $boardService) {}

    public function store(AddBoardMemberRequest $request, Board $board): RedirectResponse
    {
        Gate::authorize('manageMembers', $board);
        $user = User::findOrFail($request->validated('user_id'));
        $before = $board->members()->where('users.id', $user->id)->exists();
        $this->boardService->addMember($board, $user, $request->validated('role', 'member'));
        if (! $before && $user->id !== $request->user()->id) {
            $user->notify(new BoardMemberAddedNotification($board, $request->user()));
        }
        return redirect()->route('projects.boards.show', $board)->with('status', __('projects.member_added'));
    }

    public function destroy(Board $board, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $board);
        $this->boardService->removeMember($board, $user);
        return redirect()->route('projects.boards.show', $board)->with('status', __('projects.member_removed'));
    }
}

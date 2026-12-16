<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreCommentRequest;
use App\Models\Card;
use App\Models\CardComment;
use App\Notifications\CardCommentNotification;
use App\Services\ActivityLogger;
use App\Services\CardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity, private readonly CardService $cardService) {}

    public function store(StoreCommentRequest $request, Card $card): JsonResponse
    {
        $card->loadMissing('boardList.board.members');
        Gate::authorize('update', $card);

        $comment = $card->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $this->activity->log($card->boardList->board, $request->user(), 'comment.added', $card, ['title' => $card->title]);

        $this->notifyMembers($card, $request->user(), $comment->body);

        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    public function update(StoreCommentRequest $request, CardComment $comment): JsonResponse
    {
        $card = $comment->card()->with('boardList.board')->firstOrFail();
        Gate::authorize('update', $card);
        if ($request->user()->id !== $comment->user_id && ! $request->user()->is_admin) {
            abort(403);
        }
        $comment->update(['body' => $request->validated('body')]);
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    public function destroy(Request $request, CardComment $comment): JsonResponse
    {
        $card = $comment->card()->with('boardList.board')->firstOrFail();
        Gate::authorize('update', $card);
        if ($request->user()->id !== $comment->user_id && ! $request->user()->is_admin) {
            abort(403);
        }
        $comment->delete();
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    private function notifyMembers(Card $card, $actor, string $body): void
    {
        $excerpt = mb_substr(trim(preg_replace('/\s+/', ' ', $body)), 0, 120);
        $card->loadMissing('members');
        foreach ($card->members as $member) {
            if ($member->id === $actor->id) {
                continue;
            }
            $member->notify(new CardCommentNotification($card, $actor, $excerpt));
        }
    }
}

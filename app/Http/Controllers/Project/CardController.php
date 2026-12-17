<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\MoveCardRequest;
use App\Http\Requests\Project\StoreCardRequest;
use App\Http\Requests\Project\UpdateCardDatesRequest;
use App\Http\Requests\Project\UpdateCardRequest;
use App\Models\BoardList;
use App\Models\Card;
use App\Services\CardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CardController extends Controller
{
    public function __construct(private readonly CardService $cardService) {}

    public function store(StoreCardRequest $request, BoardList $list): RedirectResponse|JsonResponse
    {
        $list->loadMissing('board');
        Gate::authorize('manageBoardContent', $list->board);

        $card = $this->cardService->create($list, $request->user(), $request->validated());
        $card->load(['members:id,name', 'labels', 'checklists.items', 'comments', 'attachments']);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card, $request->user())], 201);
        }

        return redirect()->route('projects.boards.show', $list->board_id);
    }

    public function show(Request $request, Card $card): JsonResponse
    {
        $card->loadMissing(['boardList.board', 'members:id,name', 'labels', 'checklists.items', 'comments.user:id,name', 'attachments.user:id,name']);
        Gate::authorize('view', $card);

        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card, $request->user())]);
    }

    public function update(UpdateCardRequest $request, Card $card): JsonResponse|RedirectResponse
    {
        $card->loadMissing(['boardList.board']);
        Gate::authorize('update', $card);

        $data = $request->validated();
        $card = $this->cardService->update($card, $request->user(), $data);

        if (array_key_exists('member_ids', $data)) {
            $this->cardService->syncMembers($card, $data['member_ids'] ?? [], $request->user());
        }
        if (array_key_exists('label_ids', $data)) {
            $this->cardService->syncLabels($card, $data['label_ids'] ?? []);
        }

        $card->load(['members:id,name', 'labels', 'checklists.items', 'comments.user:id,name', 'attachments.user:id,name']);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card, $request->user())]);
        }

        return redirect()->route('projects.boards.show', $card->boardList->board_id);
    }

    public function updateDates(UpdateCardDatesRequest $request, Card $card): JsonResponse
    {
        $card->loadMissing(['boardList.board']);
        Gate::authorize('update', $card);

        $card = $this->cardService->updateDates($card, $request->user(), $request->validated());
        $card->load(['members:id,name', 'labels', 'checklists.items', 'comments.user:id,name', 'attachments.user:id,name']);

        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card, $request->user())]);
    }

    public function move(MoveCardRequest $request, Card $card): JsonResponse
    {
        $card->loadMissing(['boardList.board']);
        Gate::authorize('update', $card);

        $targetList = BoardList::query()->with('board')->findOrFail($request->validated('board_list_id'));
        if ($targetList->board_id !== $card->boardList->board_id) {
            return response()->json(['ok' => false, 'message' => __('projects.cannot_move_card_cross_board')], 422);
        }

        Gate::authorize('manageBoardContent', $targetList->board);

        $card = $this->cardService->move($card, $targetList, (int) $request->validated('position'), $request->user());
        $card->load(['members:id,name', 'labels', 'checklists.items', 'comments', 'attachments']);

        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card, $request->user())]);
    }

    public function archive(Card $card): RedirectResponse
    {
        $card->loadMissing('boardList.board');
        Gate::authorize('update', $card);
        $this->cardService->update($card, request()->user(), ['is_archived' => true]);
        return redirect()->route('projects.boards.show', $card->boardList->board_id)->with('status', __('projects.card_archived'));
    }

    public function restore(Card $card): RedirectResponse
    {
        $card->loadMissing('boardList.board');
        Gate::authorize('update', $card);
        $this->cardService->update($card, request()->user(), ['is_archived' => false]);
        return redirect()->route('projects.boards.show', $card->boardList->board_id)->with('status', __('projects.card_restored'));
    }
}

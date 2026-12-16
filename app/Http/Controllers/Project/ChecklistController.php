<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreChecklistItemRequest;
use App\Http\Requests\Project\StoreChecklistRequest;
use App\Http\Requests\Project\UpdateChecklistItemRequest;
use App\Models\Card;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Services\ActivityLogger;
use App\Services\CardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChecklistController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity, private readonly CardService $cardService) {}

    public function store(StoreChecklistRequest $request, Card $card): JsonResponse
    {
        $card->loadMissing('boardList.board');
        Gate::authorize('update', $card);
        $pos = ((int) $card->checklists()->max('position')) + ($card->checklists()->exists() ? 1 : 0);
        $checklist = $card->checklists()->create(['title' => $request->validated('title'), 'position' => $pos]);
        $this->activity->log($card->boardList->board, $request->user(), 'checklist.added', $card, ['title' => $card->title, 'checklist' => $checklist->title]);
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    public function destroy(Request $request, Checklist $checklist): JsonResponse
    {
        $card = $checklist->card()->with('boardList.board')->firstOrFail();
        Gate::authorize('update', $card);
        $name = $checklist->title;
        $checklist->delete();
        $this->activity->log($card->boardList->board, $request->user(), 'checklist.removed', $card, ['title' => $card->title, 'checklist' => $name]);
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    public function storeItem(StoreChecklistItemRequest $request, Checklist $checklist): JsonResponse
    {
        $card = $checklist->card()->with('boardList.board')->firstOrFail();
        Gate::authorize('update', $card);
        $pos = ((int) $checklist->items()->max('position')) + ($checklist->items()->exists() ? 1 : 0);
        $checklist->items()->create(['content' => $request->validated('content'), 'is_done' => false, 'position' => $pos]);
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    public function updateItem(UpdateChecklistItemRequest $request, ChecklistItem $item): JsonResponse
    {
        $checklist = $item->checklist()->with('card.boardList.board')->firstOrFail();
        $card = $checklist->card;
        Gate::authorize('update', $card);
        $data = $request->validated();
        $wasDone = (bool) $item->is_done;
        if (array_key_exists('position', $data)) {
            $this->moveItem($checklist, $item, (int) $data['position']);
            unset($data['position']);
        }
        if (! empty($data)) {
            $item->update($data);
        }
        $item->refresh();
        if (array_key_exists('is_done', $data) && $wasDone !== (bool) $item->is_done) {
            $this->activity->log($card->boardList->board, $request->user(), $item->is_done ? 'checklist.item_done' : 'checklist.item_undone', $card, ['title' => $card->title, 'item' => $item->content]);
        }
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    public function destroyItem(Request $request, ChecklistItem $item): JsonResponse
    {
        $checklist = $item->checklist()->with('card.boardList.board')->firstOrFail();
        $card = $checklist->card;
        Gate::authorize('update', $card);
        $item->delete();
        // normalize positions
        $items = $checklist->items()->orderBy('position')->get();
        foreach ($items as $i => $it) { if ($it->position !== $i) $it->update(['position' => $i]); }
        return response()->json(['ok' => true, 'card' => $this->cardService->cardPayload($card->fresh(), $request->user())]);
    }

    private function moveItem(Checklist $checklist, ChecklistItem $item, int $target): void
    {
        DB::transaction(function () use ($checklist, $item, $target): void {
            $items = $checklist->items()->orderBy('position')->lockForUpdate()->get();
            $ordered = $items->reject(fn ($i) => $i->id === $item->id)->values();
            $target = max(0, min($target, $ordered->count()));
            $ordered->splice($target, 0, [$item]);
            foreach ($ordered as $index => $it) {
                if ($it->position !== $index) $it->update(['position' => $index]);
            }
        });
    }
}

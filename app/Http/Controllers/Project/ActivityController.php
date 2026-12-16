<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Board;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    public function index(Request $request, Board $board): JsonResponse
    {
        Gate::authorize('view', $board);
        $activities = $board->activities()->with('user:id,name', 'card:id,title')->latest('created_at')->limit(30)->get();
        return response()->json(['ok' => true, 'activities' => $activities->map(fn ($a) => [
            'id' => $a->id,
            'action' => $a->action,
            'meta' => $a->meta ?? [],
            'user_name' => $a->user?->name ?? '',
            'card_title' => $a->card?->title,
            'created_at_human' => $a->created_at?->locale(app()->getLocale())->diffForHumans(),
        ])->values()]);
    }
}

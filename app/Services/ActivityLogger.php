<?php

namespace App\Services;

use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\Card;
use App\Models\User;

class ActivityLogger
{
    public function log(Board $board, User $user, string $action, ?Card $card = null, array $meta = []): BoardActivity
    {
        return BoardActivity::create([
            'board_id' => $board->id,
            'card_id' => $card?->id,
            'user_id' => $user->id,
            'action' => $action,
            'meta' => $meta ?: null,
            'created_at' => now(),
        ]);
    }
}

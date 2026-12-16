<?php

namespace App\Policies;

use App\Models\BoardList;
use App\Models\User;

class BoardListPolicy
{
    public function update(User $user, BoardList $list): bool
    {
        $board = $list->relationLoaded('board') ? $list->board : $list->board()->first();
        return $board ? $user->can('manageBoardContent', $board) : false;
    }
}

<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\User;

class CardPolicy
{
    protected function boardFor(Card $card)
    {
        $list = $card->relationLoaded('boardList') ? $card->boardList : ($card->relationLoaded('list') ? $card->list : null);
        if (! $list) {
            $list = $card->boardList()->with('board')->first();
        }
        return $list?->board;
    }

    public function view(User $user, Card $card): bool
    {
        $board = $this->boardFor($card);
        return $board ? $user->can('view', $board) : false;
    }

    public function update(User $user, Card $card): bool
    {
        $board = $this->boardFor($card);
        return $board ? $user->can('manageBoardContent', $board) : false;
    }
}

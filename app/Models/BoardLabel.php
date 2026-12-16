<?php

namespace App\Models;

use App\Services\ColorService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BoardLabel extends Model
{
    protected $fillable = ['board_id', 'name', 'color'];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'card_label')->withTimestamps();
    }

    public function colorHex(): string
    {
        return ColorService::hex(config('projects.label_colors.'.$this->color), '#3b82f6');
    }

    public function textHex(): string
    {
        return ColorService::textHex($this->colorHex());
    }
}

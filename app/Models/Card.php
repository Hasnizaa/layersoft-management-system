<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Card extends Model
{
    protected $fillable = [
        'board_list_id',
        'title',
        'description',
        'position',
        'start_at',
        'due_at',
        'is_done',
        'completed_at',
        'is_archived',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'start_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'is_done' => 'boolean',
            'is_archived' => 'boolean',
        ];
    }

    public function list(): BelongsTo
    {
        return $this->belongsTo(BoardList::class, 'board_list_id');
    }

    public function boardList(): BelongsTo
    {
        return $this->list();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'card_members')->withTimestamps();
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(BoardLabel::class, 'card_label')->withTimestamps();
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class)->orderBy('position');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CardComment::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CardAttachment::class)->latest();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(BoardActivity::class)->latest();
    }

    public function isOverdue(): bool
    {
        return ! $this->is_done && $this->due_at && $this->due_at->isPast();
    }

    public function isDueSoon(): bool
    {
        if ($this->is_done || ! $this->due_at || $this->due_at->isPast()) {
            return false;
        }

        return $this->due_at->lte(now()->addHours(48));
    }

    public function checklistProgress(): array
    {
        $total = 0;
        $done = 0;
        foreach ($this->checklists as $checklist) {
            $items = $checklist->relationLoaded('items') ? $checklist->items : $checklist->items()->get();
            $total += $items->count();
            $done += $items->where('is_done', true)->count();
        }

        return ['done' => $done, 'total' => $total];
    }

    public function durationDays(): ?int
    {
        if (! $this->start_at || ! $this->due_at) {
            return null;
        }

        $days = $this->start_at->copy()->startOfDay()->diffInDays($this->due_at->copy()->startOfDay()) + 1;
        return max(1, $days);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Board extends Model
{
    protected $fillable = [
        'name',
        'description',
        'color',
        'owner_id',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'board_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function lists(): HasMany
    {
        return $this->hasMany(BoardList::class)->orderBy('position');
    }

    public function labels(): HasMany
    {
        return $this->hasMany(BoardLabel::class)->orderBy('name');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(BoardActivity::class)->latest('created_at');
    }

    public function isMember(User $user): bool
    {
        if ($this->owner_id === $user->id) {
            return true;
        }

        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $user->id);
        }

        return $this->members()->where('users.id', $user->id)->exists();
    }

    public function cards()
    {
        return $this->hasManyThrough(Card::class, BoardList::class, 'board_id', 'board_list_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_archived', false);
    }

    public function colorHex(): string
    {
        $colors = (array) config('projects.board_colors', []);
        $value = $colors[$this->color] ?? $colors['brand'] ?? '#0ea5e9';

        return is_array($value) ? (string) ($value['bg'] ?? '#0ea5e9') : (string) $value;
    }
}

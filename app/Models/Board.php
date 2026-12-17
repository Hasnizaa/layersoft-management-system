<?php

namespace App\Models;

use App\Services\ColorService;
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
        'start_date',
        'end_date',
        'status',
        'owner_id',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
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

    public function milestones(): HasMany
    {
        return $this->hasMany(BoardMilestone::class)->orderBy('due_date')->orderBy('id');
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

    /**
     * Kek lama sebelum palet diselaraskan; hanya untuk paparan board sedia ada.
     */
    private const LEGACY_COLOR_HEX = [
        'ocean' => '#0f766e',
        'forest' => '#16a34a',
        'indigo' => '#7c3aed',
        'plum' => '#7c3aed',
        'rose' => '#db2777',
        'amber' => '#ea580c',
    ];

    public function colorHex(): string
    {
        $colors = (array) config('projects.board_colors', []);
        $fallback = self::LEGACY_COLOR_HEX[$this->color] ?? '#c8102e';

        return ColorService::hex($colors[$this->color] ?? null, $fallback);
    }

    public function textHex(): string
    {
        return ColorService::textHex($this->colorHex());
    }

    public function statusHex(): string
    {
        $status = config('projects.statuses.'.$this->status, config('projects.statuses.active'));
        return $status['hex'] ?? '#2563eb';
    }
}

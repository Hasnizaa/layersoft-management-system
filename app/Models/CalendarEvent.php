<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    use HasFactory;

    public const TYPE_MEETING = 'meeting';
    public const TYPE_EVENT = 'event';
    public const TYPE_HOLIDAY = 'holiday';
    public const TYPE_DEADLINE = 'deadline';

    public const TYPES = [
        self::TYPE_MEETING,
        self::TYPE_EVENT,
        self::TYPE_HOLIDAY,
        self::TYPE_DEADLINE,
    ];

    protected $fillable = [
        'title',
        'description',
        'type',
        'start_at',
        'end_at',
        'all_day',
        'location',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'all_day' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

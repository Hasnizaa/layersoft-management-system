<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_WAITING_CLIENT = 'waiting_client';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    protected $fillable = [
        'number', 'token', 'subject', 'description', 'category_id', 'priority', 'status',
        'requester_name', 'requester_email', 'requester_company', 'requester_phone', 'locale',
        'assigned_to', 'customer_id', 'first_response_at', 'resolved_at', 'closed_at',
        'last_activity_at', 'source', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }

    public function publicReplies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->whereIn('type', [TicketReply::TYPE_CLIENT, TicketReply::TYPE_STAFF]);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->latest('created_at');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_PROGRESS, self::STATUS_WAITING_CLIENT]);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        $hours = (int) config('helpdesk.first_response_target_hours', 24);
        return $query->whereNull('first_response_at')
            ->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_PROGRESS, self::STATUS_WAITING_CLIENT])
            ->where('created_at', '<=', now()->subHours($hours));
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isOverdue(): bool
    {
        if ($this->first_response_at !== null) {
            return false;
        }
        $hours = (int) config('helpdesk.first_response_target_hours', 24);
        return $this->created_at?->lte(now()->subHours($hours)) && ! in_array($this->status, [self::STATUS_RESOLVED, self::STATUS_CLOSED], true);
    }

    public function statusColor(): string
    {
        return (string) (config('helpdesk.statuses.'.$this->status.'.color') ?? '#6b7280');
    }

    public function priorityColor(): string
    {
        return (string) (config('helpdesk.priorities.'.$this->priority.'.color') ?? '#6b7280');
    }
}

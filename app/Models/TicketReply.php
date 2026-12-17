<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketReply extends Model
{
    use HasFactory;

    public const TYPE_CLIENT = 'client';
    public const TYPE_STAFF = 'staff';
    public const TYPE_INTERNAL = 'internal_note';
    public const TYPE_SYSTEM = 'system';

    protected $fillable = ['ticket_id', 'type', 'user_id', 'author_name', 'body'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function isPublic(): bool
    {
        return in_array($this->type, [self::TYPE_CLIENT, self::TYPE_STAFF], true);
    }

    public function isInternal(): bool
    {
        return $this->type === self::TYPE_INTERNAL;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAttachment extends Model
{
    use HasFactory;

    protected $fillable = ['ticket_id', 'ticket_reply_id', 'original_name', 'path', 'mime', 'size'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function reply(): BelongsTo
    {
        return $this->belongsTo(TicketReply::class, 'ticket_reply_id');
    }

    public function isPublic(): bool
    {
        $reply = $this->relationLoaded('reply') ? $this->reply : $this->reply()->first();
        if ($reply === null) {
            // initial submission attachment: public to the ticket's tracking page
            return true;
        }
        return $reply->isPublic();
    }
}

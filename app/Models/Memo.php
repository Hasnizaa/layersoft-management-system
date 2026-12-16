<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Memo extends Model
{
    public const SOURCE_UPLOADED = 'uploaded';
    public const SOURCE_CREATED = 'created';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref_no',
        'title',
        'memo_date',
        'category',
        'source',
        'description',
        'to',
        'from',
        'body',
        'file_path',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'memo_date' => 'date',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->file_path), '.pdf');
    }

    public function isCreated(): bool
    {
        return $this->source === self::SOURCE_CREATED;
    }

    public function isUploaded(): bool
    {
        return $this->source === self::SOURCE_UPLOADED;
    }
}

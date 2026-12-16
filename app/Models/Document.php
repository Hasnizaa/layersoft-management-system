<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    public const TYPE_QUO = 'QUO';

    public const TYPE_INV = 'INV';

    public const TYPE_DN = 'DN';

    public const TYPE_DO = 'DO';

    public const TYPES = [
        self::TYPE_QUO,
        self::TYPE_INV,
        self::TYPE_DN,
        self::TYPE_DO,
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ISSUED,
        self::STATUS_VOID,
    ];

    protected $fillable = [
        'doc_type',
        'base_number',
        'revision',
        'customer_id',
        'doc_date',
        'due_date',
        'valid_until',
        'reference_no',
        'subject',
        'subtotal',
        'discount',
        'tax_rate',
        'tax_amount',
        'total',
        'notes',
        'terms',
        'status',
        'is_latest',
        'created_by',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'doc_date' => 'date',
            'due_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'is_latest' => 'boolean',
            'voided_at' => 'datetime',
        ];
    }

    protected function fullNumber(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->revision === 0) {
                return $this->base_number;
            }

            return sprintf('%s-%02d', $this->base_number, $this->revision);
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DocumentItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isIssued(): bool
    {
        return $this->status === self::STATUS_ISSUED;
    }

    public function isVoid(): bool
    {
        return $this->status === self::STATUS_VOID;
    }

    public function isSuperseded(): bool
    {
        return ! $this->is_latest && ! $this->isVoid();
    }

    public function hasPricing(): bool
    {
        return (bool) config("documents.types.{$this->doc_type}.has_pricing", true);
    }

    public function documentTitle(): string
    {
        return (string) config("documents.types.{$this->doc_type}.title", $this->doc_type);
    }
}

<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class DocumentService
{
    public function __construct(
        private readonly DocumentNumberService $numberService,
    ) {}

    /**
     * Calculate line item amounts and document totals using bcmath to prevent float rounding errors.
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     subtotal: string,
     *     discount: string,
     *     tax_rate: string,
     *     tax_amount: string,
     *     total: string
     * }
     */
    public function calculateTotals(
        string $docType,
        array $rawItems,
        string|int|float|null $discount = '0',
        string|int|float|null $taxRate = '0',
    ): array {
        $hasPricing = (bool) config("documents.types.{$docType}.has_pricing", true);
        $items = [];
        $subtotal = '0.00';

        foreach (array_values($rawItems) as $index => $item) {
            $quantity = $this->normalizeDecimal($item['quantity'] ?? '1', 2);

            if (! $hasPricing) {
                $items[] = [
                    'sort_order' => $index + 1,
                    'description' => trim((string) ($item['description'] ?? '')),
                    'quantity' => $quantity,
                    'unit' => isset($item['unit']) && trim((string) $item['unit']) !== '' ? trim((string) $item['unit']) : null,
                    'unit_price' => '0.00',
                    'amount' => '0.00',
                ];

                continue;
            }

            $unitPrice = $this->normalizeDecimal($item['unit_price'] ?? '0', 2);
            $rawAmount = bcmul($quantity, $unitPrice, 6);
            $amount = $this->roundHalfUp($rawAmount, 2);
            $subtotal = bcadd($subtotal, $amount, 2);

            $items[] = [
                'sort_order' => $index + 1,
                'description' => trim((string) ($item['description'] ?? '')),
                'quantity' => $quantity,
                'unit' => isset($item['unit']) && trim((string) $item['unit']) !== '' ? trim((string) $item['unit']) : null,
                'unit_price' => $unitPrice,
                'amount' => $amount,
            ];
        }

        if (! $hasPricing) {
            return [
                'items' => $items,
                'subtotal' => '0.00',
                'discount' => '0.00',
                'tax_rate' => '0.00',
                'tax_amount' => '0.00',
                'total' => '0.00',
            ];
        }

        $discountAmount = $this->normalizeDecimal($discount ?? '0', 2);
        if (bccomp($discountAmount, '0.00', 2) < 0) {
            $discountAmount = '0.00';
        }
        if (bccomp($discountAmount, $subtotal, 2) > 0) {
            $discountAmount = $subtotal;
        }

        $taxRateNormalized = $this->normalizeDecimal($taxRate ?? '0', 2);
        if (bccomp($taxRateNormalized, '0.00', 2) < 0) {
            $taxRateNormalized = '0.00';
        }

        $taxableAmount = bcsub($subtotal, $discountAmount, 2);
        $rawTax = bcdiv(bcmul($taxableAmount, $taxRateNormalized, 6), '100', 6);
        $taxAmount = $this->roundHalfUp($rawTax, 2);
        $total = bcadd($taxableAmount, $taxAmount, 2);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discountAmount,
            'tax_rate' => $taxRateNormalized,
            'tax_amount' => $taxAmount,
            'total' => $total,
        ];
    }

    /**
     * Create a new draft document with an assigned running number.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Document
    {
        return DB::transaction(function () use ($user, $data): Document {
            $docType = strtoupper((string) $data['doc_type']);
            $baseNumber = $this->numberService->generate($docType, $data['doc_date']);

            $calculated = $this->calculateTotals(
                $docType,
                $data['items'] ?? [],
                $data['discount'] ?? '0',
                $data['tax_rate'] ?? '0',
            );

            $document = Document::create([
                'doc_type' => $docType,
                'base_number' => $baseNumber,
                'revision' => 0,
                'customer_id' => $data['customer_id'],
                'doc_date' => $data['doc_date'],
                'due_date' => $docType === Document::TYPE_INV ? ($data['due_date'] ?? null) : null,
                'valid_until' => $docType === Document::TYPE_QUO ? ($data['valid_until'] ?? null) : null,
                'reference_no' => $data['reference_no'] ?? null,
                'subject' => $data['subject'] ?? null,
                'subtotal' => $calculated['subtotal'],
                'discount' => $calculated['discount'],
                'tax_rate' => $calculated['tax_rate'],
                'tax_amount' => $calculated['tax_amount'],
                'total' => $calculated['total'],
                'notes' => $data['notes'] ?? null,
                'terms' => $data['terms'] ?? null,
                'status' => Document::STATUS_DRAFT,
                'is_latest' => true,
                'created_by' => $user->id,
            ]);

            $document->items()->createMany($calculated['items']);

            return $document->load(['customer', 'items']);
        });
    }

    /**
     * Update an existing draft document in place without creating a new revision.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Document $document, array $data): Document
    {
        if (! $document->isDraft() || ! $document->is_latest) {
            throw new DomainException('Hanya dokumen draf terkini boleh dikemaskini.');
        }

        return DB::transaction(function () use ($document, $data): Document {
            $docType = $document->doc_type;

            $calculated = $this->calculateTotals(
                $docType,
                $data['items'] ?? [],
                $data['discount'] ?? '0',
                $data['tax_rate'] ?? '0',
            );

            $document->update([
                'customer_id' => $data['customer_id'],
                'doc_date' => $data['doc_date'],
                'due_date' => $docType === Document::TYPE_INV ? ($data['due_date'] ?? null) : null,
                'valid_until' => $docType === Document::TYPE_QUO ? ($data['valid_until'] ?? null) : null,
                'reference_no' => $data['reference_no'] ?? null,
                'subject' => $data['subject'] ?? null,
                'subtotal' => $calculated['subtotal'],
                'discount' => $calculated['discount'],
                'tax_rate' => $calculated['tax_rate'],
                'tax_amount' => $calculated['tax_amount'],
                'total' => $calculated['total'],
                'notes' => $data['notes'] ?? null,
                'terms' => $data['terms'] ?? null,
            ]);

            $document->items()->delete();
            $document->items()->createMany($calculated['items']);

            return $document->fresh(['customer', 'items']);
        });
    }

    /**
     * Issue a draft document, locking it against direct edits.
     */
    public function issue(Document $document): Document
    {
        return DB::transaction(function () use ($document): Document {
            $locked = Document::query()->lockForUpdate()->findOrFail($document->id);

            if (! $locked->isDraft() || ! $locked->is_latest) {
                throw new DomainException('Hanya dokumen draf terkini boleh diterbitkan.');
            }

            $locked->update([
                'status' => Document::STATUS_ISSUED,
            ]);

            return $locked->fresh(['customer', 'items']);
        });
    }

    /**
     * Create a new draft revision (revision + 1) from an issued latest document.
     */
    public function revise(Document $document): Document
    {
        return DB::transaction(function () use ($document): Document {
            $series = Document::query()
                ->where('doc_type', $document->doc_type)
                ->where('base_number', $document->base_number)
                ->lockForUpdate()
                ->get();

            $current = $series->firstWhere('id', $document->id);

            if (! $current || ! $current->isIssued() || ! $current->is_latest) {
                throw new DomainException('Hanya dokumen diterbitkan terkini boleh dibuat semakan semula.');
            }

            $nextRevision = ((int) $series->max('revision')) + 1;

            Document::query()
                ->where('doc_type', $document->doc_type)
                ->where('base_number', $document->base_number)
                ->update(['is_latest' => false]);

            $current->load('items');

            $revised = Document::create([
                'doc_type' => $current->doc_type,
                'base_number' => $current->base_number,
                'revision' => $nextRevision,
                'customer_id' => $current->customer_id,
                'doc_date' => $current->doc_date,
                'due_date' => $current->due_date,
                'valid_until' => $current->valid_until,
                'reference_no' => $current->reference_no,
                'subject' => $current->subject,
                'subtotal' => $current->subtotal,
                'discount' => $current->discount,
                'tax_rate' => $current->tax_rate,
                'tax_amount' => $current->tax_amount,
                'total' => $current->total,
                'notes' => $current->notes,
                'terms' => $current->terms,
                'status' => Document::STATUS_DRAFT,
                'is_latest' => true,
                'created_by' => $current->created_by,
            ]);

            $copiedItems = $current->items->map(fn ($item): array => [
                'sort_order' => $item->sort_order,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'amount' => $item->amount,
            ])->all();

            $revised->items()->createMany($copiedItems);

            return $revised->load(['customer', 'items']);
        });
    }

    /**
     * Void a document (admin only) with a mandatory reason.
     */
    public function void(Document $document, User $admin, string $reason): Document
    {
        return DB::transaction(function () use ($document, $admin, $reason): Document {
            $locked = Document::query()->lockForUpdate()->findOrFail($document->id);

            if ($locked->isVoid() || ! $locked->is_latest) {
                throw new DomainException('Dokumen ini tidak boleh dibatalkan (void).');
            }

            $locked->update([
                'status' => Document::STATUS_VOID,
                'voided_by' => $admin->id,
                'voided_at' => now(),
                'void_reason' => trim($reason),
            ]);

            return $locked->fresh(['customer', 'items', 'voider']);
        });
    }

    private function normalizeDecimal(string|int|float $value, int $scale = 2): string
    {
        $cleaned = trim((string) $value);
        if ($cleaned === '' || ! is_numeric($cleaned)) {
            $cleaned = '0';
        }

        return $this->roundHalfUp($cleaned, $scale);
    }

    private function roundHalfUp(string $number, int $scale = 2): string
    {
        $isNegative = str_starts_with($number, '-');
        $abs = ltrim($number, '+-');

        $half = '0.'.str_repeat('0', $scale).'5';
        $adjusted = bcadd($abs, $half, $scale + 2);
        $truncated = bcadd($adjusted, '0', $scale);

        return ($isNegative && bccomp($truncated, '0', $scale) !== 0) ? '-'.$truncated : $truncated;
    }
}

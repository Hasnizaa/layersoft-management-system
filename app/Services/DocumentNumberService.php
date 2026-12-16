<?php

namespace App\Services;

use App\Models\Document;
use App\Models\NumberSequence;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DocumentNumberService
{
    /**
     * Generate the next sequential base number for a document type and date.
     * Format: {PREFIX}.{TYPE}.{YY}.{NNN}, e.g. LYSM.INV.26.001.
     */
    public function generate(string $docType, CarbonInterface|string $docDate): string
    {
        $docType = strtoupper(trim($docType));

        if (! in_array($docType, Document::TYPES, true)) {
            throw new InvalidArgumentException("Invalid document type: {$docType}");
        }

        $date = $docDate instanceof CarbonInterface ? $docDate : Carbon::parse($docDate);
        $year = (int) $date->format('Y');
        $shortYear = $date->format('y');
        $prefix = (string) config('documents.number_prefix', 'LYSM');

        $nextNumber = DB::transaction(function () use ($docType, $year): int {
            $sequence = NumberSequence::query()
                ->where('doc_type', $docType)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                try {
                    $sequence = NumberSequence::create([
                        'doc_type' => $docType,
                        'year' => $year,
                        'last_number' => 0,
                    ]);
                } catch (QueryException) {
                    $sequence = NumberSequence::query()
                        ->where('doc_type', $docType)
                        ->where('year', $year)
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        });

        return sprintf('%s.%s.%s.%03d', $prefix, $docType, $shortYear, $nextNumber);
    }
}

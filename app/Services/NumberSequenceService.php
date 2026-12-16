<?php

namespace App\Services;

use App\Models\NumberSequence;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class NumberSequenceService
{
    /**
     * Generate next number for any named sequence.
     * Format: {PREFIX}.{TYPE}.{YY}.{NNN}
     */
    public function generate(string $type, CarbonInterface|string $date, ?string $prefix = null): string
    {
        $type = strtoupper(trim($type));
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $year = (int) $date->format('Y');
        $shortYear = $date->format('y');
        $prefix = $prefix ?? (string) config('documents.number_prefix', 'LYSM');

        $nextNumber = DB::transaction(function () use ($type, $year): int {
            $sequence = NumberSequence::query()
                ->where('doc_type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                try {
                    $sequence = NumberSequence::create([
                        'doc_type' => $type,
                        'year' => $year,
                        'last_number' => 0,
                    ]);
                } catch (QueryException) {
                    $sequence = NumberSequence::query()
                        ->where('doc_type', $type)
                        ->where('year', $year)
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        });

        return sprintf('%s.%s.%s.%03d', $prefix, $type, $shortYear, $nextNumber);
    }
}

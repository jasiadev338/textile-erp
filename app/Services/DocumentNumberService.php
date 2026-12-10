<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Next number such as PO-2026-00001. Row-locked so two users can never get the same number.
     */
    public function next(int $companyId, string $type, ?string $prefix = null): string
    {
        return DB::transaction(function () use ($companyId, $type, $prefix) {
            DocumentSequence::firstOrCreate(
                ['company_id' => $companyId, 'document_type' => $type],
                ['prefix' => $prefix ?? $type, 'next_number' => 1, 'padding' => 5, 'year' => (int) date('Y')]
            );

            $seq = DocumentSequence::where('company_id', $companyId)
                ->where('document_type', $type)
                ->lockForUpdate()
                ->first();

            $year = (int) date('Y');
            if ($seq->reset_yearly && $seq->year !== $year) {
                $seq->year = $year;
                $seq->next_number = 1;
            }

            $number = $seq->next_number;
            $seq->next_number = $number + 1;
            $seq->save();

            return sprintf('%s-%d-%s', $seq->prefix, $year, str_pad((string) $number, $seq->padding, '0', STR_PAD_LEFT));
        });
    }
}

<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Status transitions that are always recorded in document_status_histories.
 * Keeps "approved", "completed" and "posted" as separate, explicit events.
 */
trait HasDocumentStatus
{
    public function transitionTo(string $status, ?string $remarks = null): void
    {
        $from = $this->status;
        $this->status = $status;
        $this->save();

        DB::table('document_status_histories')->insert([
            'document_type' => static::class,
            'document_id'   => $this->getKey(),
            'from_status'   => $from,
            'to_status'     => $status,
            'remarks'       => $remarks,
            'changed_by'    => Auth::id(),
            'created_at'    => now(),
        ]);
    }

    public function isStatus(string ...$statuses): bool
    {
        return in_array($this->status, $statuses, true);
    }

    public function statusHistory()
    {
        return DB::table('document_status_histories')
            ->where('document_type', static::class)
            ->where('document_id', $this->getKey())
            ->orderBy('id')->get();
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pushes events to the Node.js Socket.IO service. Laravel remains the only writer of
 * business data; Node only fans events out to browsers. Failures never break a transaction.
 */
class RealtimeNotifier
{
    public function emit(string $event, array $payload = [], ?int $companyId = null): void
    {
        $url = config('erp.realtime.url');
        if (! $url) {
            return;
        }

        // only after the surrounding DB transaction has committed
        DB::afterCommit(function () use ($url, $event, $payload, $companyId) {
            try {
                Http::timeout(2)
                    ->withHeaders(['X-ERP-Secret' => config('erp.realtime.secret')])
                    ->post(rtrim($url, '/') . '/events', [
                        'event'      => $event,
                        'company_id' => $companyId,
                        'payload'    => $payload,
                    ]);
            } catch (\Throwable $e) {
                Log::warning('Realtime emit failed: ' . $e->getMessage());
            }
        });
    }
}

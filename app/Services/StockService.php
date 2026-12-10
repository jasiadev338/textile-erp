<?php

namespace App\Services;

use App\Exceptions\ErpException;
use App\Models\InventoryBatch;
use App\Models\PeriodClosing;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

/**
 * The single gateway for every stock change in the ERP.
 *
 *  - stock_movements is an append-only ledger (the source of truth)
 *  - stock_balances is a row-locked running summary, updated in the same DB transaction
 *  - weighted-average cost is maintained per warehouse/product/batch
 *  - negative stock is blocked unless the warehouse explicitly allows it
 *  - batches that are not 'available' (quarantine/rejected) cannot be issued
 *  - closed inventory periods reject postings
 *
 * Nothing else in the application may write to those two tables.
 */
class StockService
{
    public function __construct(private RealtimeNotifier $realtime)
    {
    }

    /** Find or create the batch for a receipt. Non batch-tracked products share a DEFAULT batch. */
    public function resolveBatch(int $companyId, int $productId, ?string $batchNumber = null, ?int $supplierId = null, string $quality = 'available'): InventoryBatch
    {
        $product = Product::withoutGlobalScopes()->findOrFail($productId);

        if (! $product->is_batch_tracked || ! $batchNumber) {
            return InventoryBatch::firstOrCreate(
                ['product_id' => $productId, 'batch_number' => 'DEFAULT'],
                ['company_id' => $companyId, 'is_default' => true]
            );
        }

        return InventoryBatch::firstOrCreate(
            ['product_id' => $productId, 'batch_number' => $batchNumber],
            ['company_id' => $companyId, 'supplier_id' => $supplierId, 'quality_status' => $quality]
        );
    }

    /**
     * Increase stock.
     * Required: company_id, warehouse_id, product_id, batch_id, quantity, unit_id, unit_cost, type, date, number
     * Optional: reference_type, reference_id, user_id, location_id, reverses
     */
    public function receive(array $a): StockMovement
    {
        return DB::transaction(fn () => $this->post('in', $a));
    }

    /** Decrease stock at the current average cost. Same arguments as receive(), minus unit_cost. */
    public function issue(array $a): StockMovement
    {
        return DB::transaction(fn () => $this->post('out', $a));
    }

    /** Move stock between warehouses atomically, carrying the source cost across. */
    public function transfer(array $a): array
    {
        return DB::transaction(function () use ($a) {
            if ((int) $a['from_warehouse_id'] === (int) $a['to_warehouse_id']) {
                throw new ErpException('Source and destination warehouse must be different.');
            }
            $base = $a;
            unset($base['from_warehouse_id'], $base['to_warehouse_id']);

            // array_merge (not +) so these keys override anything the caller passed in $base
            $out = $this->post('out', array_merge($base, ['warehouse_id' => $a['from_warehouse_id'], 'type' => 'TRANSFER_OUT']));
            $in = $this->post('in', array_merge($base, [
                'warehouse_id' => $a['to_warehouse_id'],
                'type'         => 'TRANSFER_IN',
                'unit_cost'    => $out->unit_cost,
            ]));

            return [$out, $in];
        });
    }

    /** Set a batch's counted quantity. Posts the difference as an ADJUST movement. */
    public function adjustTo(array $a, float $countedQty): ?StockMovement
    {
        return DB::transaction(function () use ($a, $countedQty) {
            $balance = $this->lockedBalance($a['warehouse_id'], $a['product_id'], $a['batch_id']);
            $diff = round($countedQty - (float) $balance->quantity_on_hand, 6);

            if (abs($diff) < 0.000001) {
                return null;
            }
            $a['type'] = 'ADJUST';
            $a['quantity'] = abs($diff);

            return $diff > 0
                ? $this->post('in', array_merge($a, ['unit_cost' => (float) $balance->avg_cost]))
                : $this->post('out', $a);
        });
    }

    /** Reverse a posted movement with an equal and opposite ledger row. */
    public function reverse(StockMovement $m, ?int $userId = null, ?string $number = null): StockMovement
    {
        return DB::transaction(function () use ($m, $userId, $number) {
            if (StockMovement::where('reverses_movement_id', $m->id)->exists()) {
                throw new ErpException("Movement {$m->id} has already been reversed.");
            }
            $base = [
                'company_id'       => $m->company_id,
                'warehouse_id'     => $m->warehouse_id,
                'product_id'       => $m->product_id,
                'batch_id'         => $m->batch_id,
                'unit_id'          => $m->unit_id,
                'type'             => 'REVERSAL',
                'number'           => $number ?? $m->transaction_number . '-REV',
                'date'             => now()->toDateString(),
                'reference_type'   => $m->reference_type,
                'reference_id'     => $m->reference_id,
                'user_id'          => $userId,
                'reverses'         => $m->id,
                'allow_unavailable' => true,
            ];

            return (float) $m->quantity_in > 0
                ? $this->post('out', $base + ['quantity' => $m->quantity_in])
                : $this->post('in', $base + ['quantity' => $m->quantity_out, 'unit_cost' => $m->unit_cost]);
        });
    }

    /** Sellable/usable quantity: on hand minus reserved, only from 'available' batches. */
    public function available(int $productId, ?int $warehouseId = null): float
    {
        $q = StockBalance::query()
            ->join('inventory_batches', 'inventory_batches.id', '=', 'stock_balances.batch_id')
            ->where('stock_balances.product_id', $productId)
            ->where('inventory_batches.quality_status', 'available');
        if ($warehouseId) {
            $q->where('stock_balances.warehouse_id', $warehouseId);
        }

        return round((float) $q->sum(DB::raw('stock_balances.quantity_on_hand - stock_balances.quantity_reserved')), 6);
    }

    /** Rebuild expected balances from the ledger and report drift (used by a nightly job / tests). */
    public function reconcile(): array
    {
        $ledger = StockMovement::query()
            ->selectRaw('warehouse_id, product_id, batch_id, SUM(quantity_in - quantity_out) AS qty')
            ->groupBy('warehouse_id', 'product_id', 'batch_id')->get();

        $drift = [];
        foreach ($ledger as $row) {
            $bal = (float) StockBalance::where([
                'warehouse_id' => $row->warehouse_id, 'product_id' => $row->product_id, 'batch_id' => $row->batch_id,
            ])->value('quantity_on_hand');
            if (abs($bal - (float) $row->qty) > 0.0001) {
                $drift[] = ['warehouse_id' => $row->warehouse_id, 'product_id' => $row->product_id,
                            'batch_id' => $row->batch_id, 'ledger' => (float) $row->qty, 'balance' => $bal];
            }
        }

        return $drift;
    }

    // ---------------------------------------------------------------------------------------

    protected function post(string $direction, array $a): StockMovement
    {
        $qty = round((float) $a['quantity'], 6);
        if ($qty <= 0) {
            throw new ErpException('Quantity must be greater than zero.');
        }

        $this->assertPeriodOpen((int) $a['company_id'], $a['date']);

        $batch = InventoryBatch::findOrFail($a['batch_id']);
        if ((int) $batch->product_id !== (int) $a['product_id']) {
            throw new ErpException('Batch does not belong to this product.');
        }

        $balance = $this->lockedBalance($a['warehouse_id'], $a['product_id'], $a['batch_id']);
        $onHand = (float) $balance->quantity_on_hand;

        if ($direction === 'in') {
            $cost = round((float) ($a['unit_cost'] ?? 0), 4);
            $newQty = round($onHand + $qty, 6);
            $balance->avg_cost = $onHand <= 0
                ? $cost
                : round((($onHand * (float) $balance->avg_cost) + ($qty * $cost)) / $newQty, 4);
            $balance->quantity_on_hand = $newQty;
        } else {
            if ($batch->quality_status !== 'available' && empty($a['allow_unavailable'])) {
                throw new ErpException("Batch {$batch->batch_number} is {$batch->quality_status} and cannot be issued.");
            }

            $allowNegative = Warehouse::withoutGlobalScopes()->whereKey($a['warehouse_id'])->value('allow_negative_stock');
            $free = round($onHand - (float) $balance->quantity_reserved, 6);
            if (! $allowNegative && $free < $qty) {
                throw new ErpException(sprintf(
                    'Insufficient stock for product #%d batch %s: need %s, available %s.',
                    $a['product_id'], $batch->batch_number, $qty, max($free, 0)
                ));
            }
            $cost = (float) $balance->avg_cost;
            $balance->quantity_on_hand = round($onHand - $qty, 6);
        }

        $balance->updated_at = now();
        $balance->save();

        $movement = StockMovement::create([
            'transaction_number'   => $a['number'],
            'transaction_type'     => $a['type'],
            'reference_type'       => $a['reference_type'] ?? null,
            'reference_id'         => $a['reference_id'] ?? null,
            'company_id'           => $a['company_id'],
            'warehouse_id'         => $a['warehouse_id'],
            'location_id'          => $a['location_id'] ?? null,
            'product_id'           => $a['product_id'],
            'batch_id'             => $a['batch_id'],
            'quantity_in'          => $direction === 'in' ? $qty : 0,
            'quantity_out'         => $direction === 'out' ? $qty : 0,
            'unit_id'              => $a['unit_id'],
            'unit_cost'            => $cost,
            'total_value'          => round($qty * $cost, 4),
            'transaction_date'     => $a['date'],
            'reverses_movement_id' => $a['reverses'] ?? null,
            'created_by'           => $a['user_id'] ?? null,
        ]);

        $this->realtime->emit('stock.moved', [
            'product_id'   => $a['product_id'],
            'warehouse_id' => $a['warehouse_id'],
            'type'         => $a['type'],
            'quantity'     => $direction === 'in' ? $qty : -$qty,
            'on_hand'      => (float) $balance->quantity_on_hand,
        ], (int) $a['company_id']);

        return $movement;
    }

    /** Insert-if-missing then SELECT ... FOR UPDATE so concurrent posts serialise on the row. */
    protected function lockedBalance(int $warehouseId, int $productId, int $batchId): StockBalance
    {
        $key = ['warehouse_id' => $warehouseId, 'product_id' => $productId, 'batch_id' => $batchId];

        DB::table('stock_balances')->insertOrIgnore($key + [
            'quantity_on_hand' => 0, 'quantity_reserved' => 0, 'avg_cost' => 0, 'updated_at' => now(),
        ]);

        return StockBalance::where($key)->lockForUpdate()->firstOrFail();
    }

    protected function assertPeriodOpen(int $companyId, string $date): void
    {
        $closedUntil = PeriodClosing::where('company_id', $companyId)
            ->where('module', 'inventory')->max('closed_until');

        if ($closedUntil && $date <= $closedUntil) {
            throw new ErpException("The inventory period is closed up to {$closedUntil}; cannot post on {$date}.");
        }
    }
}

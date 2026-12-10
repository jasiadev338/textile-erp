<?php

namespace App\Services;

use App\Exceptions\ErpException;
use App\Models\MaterialIssue;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Transfers, issues and (approved) adjustments. Each posts through StockService. */
class InventoryDocumentService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private StockService $stock,
        private ApprovalService $approvals,
    ) {
    }

    public function postTransfer(array $data, array $items, User $user): StockTransfer
    {
        return DB::transaction(function () use ($data, $items, $user) {
            $t = StockTransfer::create($data + [
                'company_id'      => $user->company_id,
                'document_number' => $this->numbers->next($user->company_id, 'ST'),
                'status'          => 'draft',
                'created_by'      => $user->id,
            ]);

            foreach ($items as $i) {
                $t->items()->create($i);
                $this->stock->transfer([
                    'company_id'        => $t->company_id,
                    'from_warehouse_id' => $t->from_warehouse_id,
                    'to_warehouse_id'   => $t->to_warehouse_id,
                    'product_id'        => $i['product_id'],
                    'batch_id'          => $i['batch_id'],
                    'quantity'          => $i['quantity'],
                    'unit_id'           => $i['unit_id'],
                    'number'            => $t->document_number,
                    'date'              => $t->transaction_date,
                    'reference_type'    => StockTransfer::class,
                    'reference_id'      => $t->id,
                    'user_id'           => $user->id,
                ]);
            }
            $t->posted_at = now();
            $t->transitionTo('posted');

            return $t->fresh('items');
        });
    }

    public function postIssue(array $data, array $items, User $user): MaterialIssue
    {
        return DB::transaction(function () use ($data, $items, $user) {
            $m = MaterialIssue::create($data + [
                'company_id'      => $user->company_id,
                'document_number' => $this->numbers->next($user->company_id, 'MI'),
                'status'          => 'draft',
                'created_by'      => $user->id,
            ]);

            foreach ($items as $i) {
                $m->items()->create($i);
                $this->stock->issue([
                    'company_id'     => $m->company_id,
                    'warehouse_id'   => $m->warehouse_id,
                    'product_id'     => $i['product_id'],
                    'batch_id'       => $i['batch_id'],
                    'quantity'       => $i['quantity'],
                    'unit_id'        => $i['unit_id'],
                    'type'           => 'ISSUE',
                    'number'         => $m->document_number,
                    'date'           => $m->transaction_date,
                    'reference_type' => MaterialIssue::class,
                    'reference_id'   => $m->id,
                    'user_id'        => $user->id,
                ]);
            }
            $m->posted_at = now();
            $m->transitionTo('posted');

            return $m->fresh('items');
        });
    }

    /** Create an adjustment from physical counts, snapshotting system quantity. Needs approval before posting. */
    public function createAdjustment(array $data, array $counts, User $user): StockAdjustment
    {
        return DB::transaction(function () use ($data, $counts, $user) {
            $adj = StockAdjustment::create($data + [
                'company_id'      => $user->company_id,
                'document_number' => $this->numbers->next($user->company_id, 'SA'),
                'status'          => 'draft',
                'created_by'      => $user->id,
            ]);

            foreach ($counts as $c) {
                $bal = StockBalance::where([
                    'warehouse_id' => $adj->warehouse_id, 'product_id' => $c['product_id'], 'batch_id' => $c['batch_id'],
                ])->first();
                $system = (float) ($bal->quantity_on_hand ?? 0);
                $counted = round((float) $c['counted_quantity'], 6);

                $adj->items()->create([
                    'product_id'      => $c['product_id'],
                    'batch_id'        => $c['batch_id'],
                    'unit_id'         => $c['unit_id'],
                    'system_quantity' => $system,
                    'counted_quantity' => $counted,
                    'difference'      => round($counted - $system, 6),
                    'unit_cost'       => (float) ($bal->avg_cost ?? 0),
                ]);
            }

            return $adj->fresh('items');
        });
    }

    public function submitAdjustment(StockAdjustment $adj, User $user): void
    {
        if (! $adj->isStatus('draft', 'returned')) {
            throw new ErpException('Only draft adjustments can be submitted.');
        }
        $value = (float) $adj->items->sum(fn ($i) => abs((float) $i->difference) * (float) $i->unit_cost);
        $this->approvals->submit($adj, $value, $user);
    }

    /** Posting is a separate act from approval. */
    public function postAdjustment(StockAdjustment $adj, User $user): StockAdjustment
    {
        if (! $adj->isStatus('approved')) {
            throw new ErpException('Stock adjustments must be approved before posting.');
        }

        return DB::transaction(function () use ($adj, $user) {
            $adj = StockAdjustment::withoutGlobalScopes()->lockForUpdate()->findOrFail($adj->id);
            if (! $adj->isStatus('approved')) {
                throw new ErpException('Adjustment already posted or changed.');
            }

            foreach ($adj->items as $i) {
                $this->stock->adjustTo([
                    'company_id'     => $adj->company_id,
                    'warehouse_id'   => $adj->warehouse_id,
                    'product_id'     => $i->product_id,
                    'batch_id'       => $i->batch_id,
                    'unit_id'        => $i->unit_id,
                    'number'         => $adj->document_number,
                    'date'           => $adj->transaction_date,
                    'reference_type' => StockAdjustment::class,
                    'reference_id'   => $adj->id,
                    'user_id'        => $user->id,
                ], (float) $i->counted_quantity);
            }
            $adj->posted_at = now();
            $adj->transitionTo('posted');

            return $adj;
        });
    }
}

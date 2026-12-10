<?php

namespace App\Services;

use App\Exceptions\ErpException;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private StockService $stock,
        private ApprovalService $approvals,
        private RealtimeNotifier $realtime,
    ) {
    }

    /**
     * @param array $data  supplier_id, warehouse_id, factory_id, transaction_date, expected_date?, remarks?, over_receipt_tolerance_pct?
     * @param array $items each: product_id, unit_id, quantity, unit_price, discount?, tax_rate?
     */
    public function createOrder(array $data, array $items, User $user): PurchaseOrder
    {
        if (count($items) === 0) {
            throw new ErpException('A purchase order needs at least one line.');
        }

        return DB::transaction(function () use ($data, $items, $user) {
            $companyId = $data['company_id'] ?? $user->company_id;

            $po = PurchaseOrder::create($data + [
                'company_id'      => $companyId,
                'document_number' => $this->numbers->next($companyId, 'PO'),
                'status'          => 'draft',
                'created_by'      => $user->id,
            ]);
            $this->syncLines($po, $items);

            return $po->fresh('items');
        });
    }

    public function updateDraft(PurchaseOrder $po, array $data, array $items): PurchaseOrder
    {
        if (! $po->isStatus('draft', 'returned')) {
            throw new ErpException('Only draft or returned purchase orders can be edited.');
        }

        return DB::transaction(function () use ($po, $data, $items) {
            $po->update($data);
            $po->items()->delete();
            $this->syncLines($po, $items);

            return $po->fresh('items');
        });
    }

    public function submit(PurchaseOrder $po, User $user): void
    {
        if (! $po->isStatus('draft', 'returned')) {
            throw new ErpException('Only draft or returned purchase orders can be submitted.');
        }
        $this->approvals->submit($po, (float) $po->total_amount, $user);
    }

    public function cancel(PurchaseOrder $po, string $reason): void
    {
        if ($po->items()->where('received_quantity', '>', 0)->exists()) {
            throw new ErpException('A purchase order with received goods cannot be cancelled; close it instead.');
        }
        if ($po->isStatus('cancelled', 'closed')) {
            throw new ErpException('This purchase order is already ' . $po->status . '.');
        }
        $po->transitionTo('cancelled', $reason);
    }

    /**
     * Post a goods receipt.
     * @param array $header supplier_challan_no?, transaction_date, remarks?
     * @param array $lines  each: purchase_order_item_id, received_quantity, rejected_quantity?, batch_number?
     */
    public function receive(PurchaseOrder $po, array $header, array $lines, User $user): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $header, $lines, $user) {
            // lock the PO so two simultaneous receipts cannot both pass the over-receipt check
            $po = PurchaseOrder::withoutGlobalScopes()->lockForUpdate()->findOrFail($po->id);
            if (! $po->isStatus('approved', 'partially_received')) {
                throw new ErpException('Goods can only be received against an approved purchase order.');
            }

            $lines = array_values(array_filter($lines, fn ($l) => (float) ($l['received_quantity'] ?? 0) > 0));
            if (! $lines) {
                throw new ErpException('Enter a received quantity on at least one line.');
            }

            $grn = GoodsReceipt::create($header + [
                'company_id'        => $po->company_id,
                'factory_id'        => $po->factory_id,
                'purchase_order_id' => $po->id,
                'supplier_id'       => $po->supplier_id,
                'warehouse_id'      => $po->warehouse_id,
                'document_number'   => $this->numbers->next($po->company_id, 'GRN'),
                'status'            => 'draft',
                'created_by'        => $user->id,
            ]);

            foreach ($lines as $i => $l) {
                $item = $po->items()->lockForUpdate()->findOrFail($l['purchase_order_item_id']);
                $received = round((float) $l['received_quantity'], 6);
                $rejected = round((float) ($l['rejected_quantity'] ?? 0), 6);
                $accepted = round($received - $rejected, 6);

                if ($rejected < 0 || $accepted < 0) {
                    throw new ErpException('Rejected quantity cannot exceed received quantity.');
                }

                $allowed = round((float) $item->quantity * (1 + (float) $po->over_receipt_tolerance_pct / 100), 6);
                if (round((float) $item->received_quantity + $accepted, 6) > $allowed) {
                    throw new ErpException(sprintf(
                        'Receiving %s would exceed the ordered quantity (%s, tolerance %s%%) for item #%d.',
                        $accepted, $item->quantity, $po->over_receipt_tolerance_pct, $item->id
                    ));
                }

                // net cost per unit after line discount
                $netCost = (float) $item->quantity > 0
                    ? round(((float) $item->unit_price * (float) $item->quantity - (float) $item->discount) / (float) $item->quantity, 4)
                    : (float) $item->unit_price;

                $batchNumber = $l['batch_number'] ?? null ?: ($grn->document_number . '-' . ($i + 1));

                $grn->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'product_id'        => $item->product_id,
                    'received_quantity' => $received,
                    'accepted_quantity' => $accepted,
                    'rejected_quantity' => $rejected,
                    'unit_id'           => $item->unit_id,
                    'unit_cost'         => $netCost,
                    'batch_number'      => $batchNumber,
                ]);

                if ($accepted > 0) {
                    $batch = $this->stock->resolveBatch($po->company_id, $item->product_id, $batchNumber, $po->supplier_id);
                    $this->stock->receive([
                        'company_id'     => $po->company_id,
                        'warehouse_id'   => $po->warehouse_id,
                        'product_id'     => $item->product_id,
                        'batch_id'       => $batch->id,
                        'quantity'       => $accepted,
                        'unit_id'        => $item->unit_id,
                        'unit_cost'      => $netCost,
                        'type'           => 'GRN',
                        'number'         => $grn->document_number,
                        'date'           => $header['transaction_date'],
                        'reference_type' => GoodsReceipt::class,
                        'reference_id'   => $grn->id,
                        'user_id'        => $user->id,
                    ]);
                }

                $item->received_quantity = round((float) $item->received_quantity + $accepted, 6);
                $item->save();
            }

            $grn->posted_at = now();
            $grn->transitionTo('posted');

            $fullyReceived = ! $po->items()->whereColumn('received_quantity', '<', 'quantity')->exists();
            $po->transitionTo($fullyReceived ? 'received' : 'partially_received');

            $this->realtime->emit('purchase.received', [
                'po' => $po->document_number, 'grn' => $grn->document_number,
            ], $po->company_id);

            return $grn->fresh('items');
        });
    }

    protected function syncLines(PurchaseOrder $po, array $items): void
    {
        $subtotal = 0;
        $tax = 0;

        foreach ($items as $i) {
            $qty = round((float) $i['quantity'], 6);
            $price = round((float) $i['unit_price'], 4);
            $discount = round((float) ($i['discount'] ?? 0), 4);
            $rate = (float) ($i['tax_rate'] ?? 0);

            if ($qty <= 0 || $price < 0) {
                throw new ErpException('Line quantity must be positive and price cannot be negative.');
            }

            $net = round($qty * $price - $discount, 4);
            $lineTax = round($net * $rate / 100, 4);

            $po->items()->create([
                'product_id'    => $i['product_id'],
                'description'   => $i['description'] ?? null,
                'quantity'      => $qty,
                'unit_id'       => $i['unit_id'],
                'unit_price'    => $price,
                'discount'      => $discount,
                'tax_rate'      => $rate,
                'tax_amount'    => $lineTax,
                'line_total'    => $net + $lineTax,
                'expected_date' => $i['expected_date'] ?? $po->expected_date,
            ]);

            $subtotal += $net;
            $tax += $lineTax;
        }

        $po->update([
            'subtotal'     => round($subtotal, 4),
            'tax_amount'   => round($tax, 4),
            'total_amount' => round($subtotal + $tax, 4),
        ]);
    }
}

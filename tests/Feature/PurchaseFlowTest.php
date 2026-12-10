<?php

namespace Tests\Feature;

use App\Exceptions\ErpException;
use App\Models\PurchaseOrder;
use App\Models\WorkflowInstance;
use App\Services\ApprovalService;
use App\Services\PurchaseService;
use App\Services\StockService;
use Tests\ErpTestCase;

class PurchaseFlowTest extends ErpTestCase
{
    private PurchaseService $purchases;
    private ApprovalService $approvals;

    protected function setUp(): void
    {
        parent::setUp();
        $this->purchases = app(PurchaseService::class);
        $this->approvals = app(ApprovalService::class);
    }

    private function makePo(float $qty, float $price, array $over = []): PurchaseOrder
    {
        return $this->purchases->createOrder($this->poData($over), [[
            'product_id' => $this->yarn->id, 'unit_id' => $this->kg, 'quantity' => $qty, 'unit_price' => $price,
        ]], $this->officer);
    }

    private function approvedPo(float $qty = 100, float $price = 10, array $over = []): PurchaseOrder
    {
        $po = $this->makePo($qty, $price, $over);
        $this->purchases->submit($po, $this->officer);
        $this->approvals->approve(WorkflowInstance::latest('id')->first(), $this->manager);

        return $po->fresh();
    }

    public function test_po_gets_sequential_number_and_totals(): void
    {
        $a = $this->makePo(10, 100);
        $b = $this->makePo(1, 1);

        $this->assertMatchesRegularExpression('/^PO-\d{4}-00001$/', $a->document_number);
        $this->assertMatchesRegularExpression('/^PO-\d{4}-00002$/', $b->document_number);
        $this->assertEquals(1000, (float) $a->total_amount);
    }

    public function test_tax_and_discount_are_included_in_total(): void
    {
        $po = $this->purchases->createOrder($this->poData(), [[
            'product_id' => $this->yarn->id, 'unit_id' => $this->kg, 'quantity' => 10, 'unit_price' => 100, 'discount' => 100, 'tax_rate' => 10,
        ]], $this->officer);

        $this->assertEquals(900, (float) $po->subtotal);
        $this->assertEquals(90, (float) $po->tax_amount);
        $this->assertEquals(990, (float) $po->total_amount);
    }

    public function test_cannot_approve_own_submission(): void
    {
        $po = $this->makePo(10, 10);
        $this->purchases->submit($po, $this->officer);

        $this->expectException(ErpException::class);
        $this->approvals->approve(WorkflowInstance::first(), $this->officer);
    }

    public function test_wrong_role_cannot_approve(): void
    {
        $po = $this->makePo(10, 10);
        $this->purchases->submit($po, $this->officer);

        $this->expectException(ErpException::class);
        $this->approvals->approve(WorkflowInstance::first(), $this->store);
    }

    public function test_small_po_needs_one_approval(): void
    {
        $po = $this->approvedPo(10, 10);

        $this->assertSame('approved', $po->status);
        $this->assertSame($this->manager->id, (int) $po->approved_by);
    }

    public function test_high_value_po_needs_management_approval_too(): void
    {
        $po = $this->makePo(1000, 600);          // 600,000 >= 500,000 threshold
        $this->purchases->submit($po, $this->officer);
        $instance = WorkflowInstance::first();

        $this->approvals->approve($instance, $this->manager);
        $this->assertSame('submitted', $po->fresh()->status);

        $this->approvals->approve($instance->fresh(), $this->director);
        $this->assertSame('approved', $po->fresh()->status);
    }

    public function test_rejection_requires_reason_and_stops_the_document(): void
    {
        $po = $this->makePo(10, 10);
        $this->purchases->submit($po, $this->officer);

        try {
            $this->approvals->reject(WorkflowInstance::first(), $this->manager, ' ');
            $this->fail('reason should be required');
        } catch (ErpException) {
        }

        $this->approvals->reject(WorkflowInstance::first(), $this->manager, 'Price too high');
        $this->assertSame('rejected', $po->fresh()->status);
    }

    public function test_cannot_receive_against_unapproved_po(): void
    {
        $po = $this->makePo(100, 10);
        $item = $po->items()->first();

        $this->expectException(ErpException::class);
        $this->purchases->receive($po, ['transaction_date' => now()->toDateString()],
            [['purchase_order_item_id' => $item->id, 'received_quantity' => 10]], $this->store);
    }

    public function test_partial_receipt_then_completion_updates_stock_and_status(): void
    {
        $po = $this->approvedPo(1000, 10);
        $item = $po->items()->first();
        $today = ['transaction_date' => now()->toDateString()];

        $grn = $this->purchases->receive($po, $today, [
            ['purchase_order_item_id' => $item->id, 'received_quantity' => 400, 'rejected_quantity' => 50],
        ], $this->store);

        $this->assertSame('posted', $grn->status);
        $this->assertSame('partially_received', $po->fresh()->status);
        $this->assertEquals(350, app(StockService::class)->available($this->yarn->id, $this->rm->id));   // rejected 50 never entered stock
        $this->assertEquals(350, (float) $item->fresh()->received_quantity);

        $this->purchases->receive($po->fresh(), $today, [
            ['purchase_order_item_id' => $item->id, 'received_quantity' => 650],
        ], $this->store);

        $this->assertSame('received', $po->fresh()->status);
        $this->assertEquals(1000, app(StockService::class)->available($this->yarn->id, $this->rm->id));
        $this->assertSame([], app(StockService::class)->reconcile());
    }

    public function test_over_receipt_blocked_unless_within_tolerance(): void
    {
        $po = $this->approvedPo(100, 10);
        $item = $po->items()->first();

        try {
            $this->purchases->receive($po, ['transaction_date' => now()->toDateString()],
                [['purchase_order_item_id' => $item->id, 'received_quantity' => 101]], $this->store);
            $this->fail('over-receipt should be blocked');
        } catch (ErpException) {
        }
        $this->assertEquals(0, app(StockService::class)->available($this->yarn->id, $this->rm->id));

        $tolerant = $this->approvedPo(100, 10, ['over_receipt_tolerance_pct' => 5]);
        $this->purchases->receive($tolerant, ['transaction_date' => now()->toDateString()],
            [['purchase_order_item_id' => $tolerant->items()->first()->id, 'received_quantity' => 105]], $this->store);
        $this->assertEquals(105, app(StockService::class)->available($this->yarn->id, $this->rm->id));
    }

    public function test_received_po_cannot_be_cancelled(): void
    {
        $po = $this->approvedPo(10, 10);
        $this->purchases->receive($po, ['transaction_date' => now()->toDateString()],
            [['purchase_order_item_id' => $po->items()->first()->id, 'received_quantity' => 5]], $this->store);

        $this->expectException(ErpException::class);
        $this->purchases->cancel($po->fresh(), 'changed mind');
    }

    public function test_status_history_is_recorded(): void
    {
        $po = $this->approvedPo(10, 10);
        $states = collect($po->statusHistory())->pluck('to_status')->all();

        $this->assertSame(['submitted', 'approved'], $states);
    }
}

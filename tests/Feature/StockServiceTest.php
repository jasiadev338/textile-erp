<?php

namespace Tests\Feature;

use App\Exceptions\ErpException;
use App\Models\PeriodClosing;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Services\StockService;
use Tests\ErpTestCase;

class StockServiceTest extends ErpTestCase
{
    private StockService $stock;
    private int $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stock = app(StockService::class);
        $this->batch = $this->stock->resolveBatch($this->rm->company_id, $this->yarn->id, 'LOT-1')->id;
    }

    private function receive(float $qty, float $cost): StockMovement
    {
        return $this->stock->receive($this->line(['batch_id' => $this->batch, 'quantity' => $qty, 'unit_cost' => $cost]));
    }

    private function issue(float $qty): StockMovement
    {
        return $this->stock->issue($this->line(['batch_id' => $this->batch, 'quantity' => $qty, 'type' => 'ISSUE']));
    }

    private function onHand(): float
    {
        return (float) StockBalance::where(['warehouse_id' => $this->rm->id, 'batch_id' => $this->batch])->value('quantity_on_hand');
    }

    public function test_receipt_increases_balance_and_writes_ledger_row(): void
    {
        $m = $this->receive(100, 10);

        $this->assertEquals(100, $this->onHand());
        $this->assertEquals(100, (float) $m->quantity_in);
        $this->assertEquals(1000, (float) $m->total_value);
    }

    public function test_weighted_average_cost(): void
    {
        $this->receive(100, 10);
        $this->receive(100, 20);

        $avg = (float) StockBalance::where('batch_id', $this->batch)->value('avg_cost');
        $this->assertEquals(15.0, $avg);
    }

    public function test_issue_uses_average_cost_and_reduces_stock(): void
    {
        $this->receive(100, 10);
        $this->receive(100, 20);
        $m = $this->issue(50);

        $this->assertEquals(15.0, (float) $m->unit_cost);
        $this->assertEquals(150, $this->onHand());
    }

    public function test_negative_stock_is_blocked(): void
    {
        $this->receive(10, 10);

        $this->expectException(ErpException::class);
        $this->issue(11);
    }

    public function test_failed_issue_leaves_balance_untouched(): void
    {
        $this->receive(10, 10);
        try {
            $this->issue(11);
        } catch (ErpException) {
        }

        $this->assertEquals(10, $this->onHand());
        $this->assertCount(1, StockMovement::all());
    }

    public function test_negative_stock_allowed_only_when_warehouse_permits(): void
    {
        $this->rm->update(['allow_negative_stock' => true]);
        $this->issue(5);

        $this->assertEquals(-5, $this->onHand());
    }

    public function test_quarantined_batch_cannot_be_issued(): void
    {
        $this->receive(100, 10);
        \App\Models\InventoryBatch::whereKey($this->batch)->update(['quality_status' => 'quarantine']);

        $this->expectException(ErpException::class);
        $this->issue(1);
    }

    public function test_closed_period_blocks_posting(): void
    {
        PeriodClosing::create(['company_id' => $this->rm->company_id, 'module' => 'inventory', 'closed_until' => now()->toDateString()]);

        $this->expectException(ErpException::class);
        $this->receive(1, 1);
    }

    public function test_ledger_rows_are_immutable(): void
    {
        $m = $this->receive(10, 1);

        $this->expectException(\LogicException::class);
        $m->update(['quantity_in' => 999]);
    }

    public function test_reversal_restores_balance_and_cannot_repeat(): void
    {
        $in = $this->receive(40, 5);
        $this->stock->reverse($in);
        $this->assertEquals(0, $this->onHand());

        $this->expectException(ErpException::class);
        $this->stock->reverse($in);
    }

    public function test_transfer_moves_stock_and_carries_cost(): void
    {
        $this->receive(100, 12);
        [$out, $in] = $this->stock->transfer($this->line([
            'batch_id' => $this->batch, 'quantity' => 30, 'from_warehouse_id' => $this->rm->id, 'to_warehouse_id' => $this->fg->id,
        ]));

        $this->assertEquals(70, $this->onHand());
        $this->assertEquals(30, (float) StockBalance::where(['warehouse_id' => $this->fg->id, 'batch_id' => $this->batch])->value('quantity_on_hand'));
        $this->assertEquals((float) $out->unit_cost, (float) $in->unit_cost);
    }

    public function test_adjust_to_counted_quantity(): void
    {
        $this->receive(100, 10);
        $this->stock->adjustTo($this->line(['batch_id' => $this->batch, 'number' => 'SA-1']), 92);

        $this->assertEquals(92, $this->onHand());
    }

    public function test_ledger_and_balances_reconcile_after_mixed_activity(): void
    {
        $this->receive(100, 10);
        $this->issue(30);
        $this->receive(5, 11);
        $this->stock->transfer($this->line(['batch_id' => $this->batch, 'quantity' => 20, 'from_warehouse_id' => $this->rm->id, 'to_warehouse_id' => $this->fg->id]));

        $this->assertSame([], $this->stock->reconcile());
    }

    public function test_available_excludes_reserved_and_unavailable_batches(): void
    {
        $this->receive(100, 10);
        StockBalance::where('batch_id', $this->batch)->update(['quantity_reserved' => 25]);

        $this->assertEquals(75, $this->stock->available($this->yarn->id, $this->rm->id));
    }
}

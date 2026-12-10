<?php

namespace App\Http\Controllers;

use App\Models\MaterialIssue;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\InventoryDocumentService;
use Illuminate\Http\Request;

/** Stock transfers, material issues and stock adjustments (count -> approve -> post). */
class InventoryDocumentController extends Controller
{
    public function __construct(private InventoryDocumentService $docs)
    {
    }

    // ---- transfers ---------------------------------------------------------------------
    public function transfers()
    {
        return view('inventory.transfers.index', ['rows' => StockTransfer::with(['fromWarehouse', 'toWarehouse'])->latest('id')->paginate(20)]);
    }

    public function transferForm()
    {
        return view('inventory.transfers.form', $this->lookups());
    }

    public function transferStore(Request $request)
    {
        $v = $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id', 'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'transaction_date' => 'required|date', 'remarks' => 'nullable|string',
            ...$this->itemRules(),
        ]);
        $items = $v['items'];
        unset($v['items']);

        return $this->attempt(fn () => $this->docs->postTransfer($v, $items, $this->user()), 'Transfer posted.', route('inventory.transfers'));
    }

    // ---- issues ------------------------------------------------------------------------
    public function issueForm()
    {
        return view('inventory.issues.form', $this->lookups());
    }

    public function issueStore(Request $request)
    {
        $v = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id', 'department_id' => 'nullable|exists:departments,id',
            'transaction_date' => 'required|date', 'remarks' => 'nullable|string',
            ...$this->itemRules(),
        ]);
        $items = $v['items'];
        unset($v['items']);

        return $this->attempt(fn () => $this->docs->postIssue($v, $items, $this->user()), 'Material issued.', route('inventory.balances'));
    }

    // ---- adjustments -------------------------------------------------------------------
    public function adjustments()
    {
        return view('inventory.adjustments.index', ['rows' => StockAdjustment::with('warehouse')->latest('id')->paginate(20)]);
    }

    public function adjustmentForm()
    {
        return view('inventory.adjustments.form', $this->lookups());
    }

    public function adjustmentStore(Request $request)
    {
        $v = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id', 'transaction_date' => 'required|date', 'reason' => 'required|string|max:120',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id', 'items.*.batch_id' => 'required|exists:inventory_batches,id',
            'items.*.unit_id' => 'required|exists:units,id', 'items.*.counted_quantity' => 'required|numeric|min:0',
        ]);
        $items = $v['items'];
        unset($v['items']);

        return $this->attempt(
            function () use ($v, $items) {
                $adj = $this->docs->createAdjustment($v, $items, $this->user());
                $this->docs->submitAdjustment($adj, $this->user());
            },
            'Adjustment submitted for approval.', route('inventory.adjustments')
        );
    }

    public function adjustmentShow(StockAdjustment $adjustment)
    {
        return view('inventory.adjustments.show', [
            'adj' => $adjustment->load(['items.product', 'items.batch', 'warehouse', 'workflowInstance']),
            'history' => $adjustment->statusHistory(),
        ]);
    }

    public function adjustmentPost(StockAdjustment $adjustment)
    {
        return $this->attempt(fn () => $this->docs->postAdjustment($adjustment, $this->user()), 'Adjustment posted to stock.');
    }

    // ------------------------------------------------------------------------------------
    protected function itemRules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id' => 'required|exists:inventory_batches,id',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.quantity' => 'required|numeric|gt:0',
        ];
    }

    protected function lookups(): array
    {
        return [
            'warehouses'  => Warehouse::orderBy('name')->get(['id', 'name']),
            'products'    => Product::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit_id']),
            'units'       => Unit::get(['id', 'abbreviation']),
            'departments' => \App\Models\Department::orderBy('name')->get(['id', 'name']),
        ];
    }
}

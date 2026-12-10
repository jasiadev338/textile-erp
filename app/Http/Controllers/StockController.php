<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function balances(Request $request)
    {
        $warehouses = Warehouse::orderBy('name')->get(['id', 'name']);

        $q = StockBalance::with(['product', 'warehouse', 'batch'])
            ->whereIn('warehouse_id', $warehouses->pluck('id'))
            ->where('quantity_on_hand', '<>', 0);

        if ($w = $request->get('warehouse_id')) {
            $q->where('warehouse_id', $w);
        }
        if ($term = trim((string) $request->get('q'))) {
            $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"));
        }

        $rows = $q->orderBy('product_id')->paginate(25)->withQueryString();

        return view('inventory.balances', ['rows' => $rows, 'warehouses' => $warehouses]);
    }

    public function ledger(Request $request)
    {
        $warehouseIds = Warehouse::pluck('id');

        $q = StockMovement::with(['product', 'warehouse', 'batch'])->whereIn('warehouse_id', $warehouseIds);
        foreach (['product_id', 'warehouse_id', 'transaction_type'] as $f) {
            if ($v = $request->get($f)) {
                $q->where($f, $v);
            }
        }
        if ($from = $request->get('from')) {
            $q->whereDate('transaction_date', '>=', $from);
        }
        if ($to = $request->get('to')) {
            $q->whereDate('transaction_date', '<=', $to);
        }

        return view('inventory.ledger', [
            'rows'       => $q->orderByDesc('id')->paginate(30)->withQueryString(),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'products'   => Product::orderBy('name')->get(['id', 'sku', 'name']),
        ]);
    }

    /** JSON for transfer / issue forms: batches of a product that hold stock in a warehouse. */
    public function batchOptions(Request $request)
    {
        $request->validate(['product_id' => 'required|integer', 'warehouse_id' => 'required|integer']);

        abort_unless(Warehouse::whereKey($request->warehouse_id)->exists(), 403);

        return StockBalance::with('batch')
            ->where('warehouse_id', $request->warehouse_id)->where('product_id', $request->product_id)
            ->where('quantity_on_hand', '>', 0)->get()
            ->map(fn ($b) => [
                'batch_id'  => $b->batch_id,
                'batch'     => $b->batch->batch_number,
                'status'    => $b->batch->quality_status,
                'available' => $b->quantity_available,
                'avg_cost'  => (float) $b->avg_cost,
            ]);
    }

    /** Backward trace: which lots/batches went into this one. */
    public function trace(InventoryBatch $batch)
    {
        $batch->load('product');

        return view('inventory.trace', [
            'batch'    => $batch,
            'ancestry' => $batch->ancestry(),
            'children' => $batch->children,
            'moves'    => StockMovement::with('warehouse')->where('batch_id', $batch->id)->orderBy('id')->get(),
        ]);
    }
}

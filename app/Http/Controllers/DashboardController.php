<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(ApprovalService $approvals)
    {
        $user = $this->user();
        $warehouses = Warehouse::get(['id', 'name']);          // tenant / factory scoped
        $warehouseIds = $warehouses->pluck('id');

        $stockValue = (float) StockBalance::whereIn('warehouse_id', $warehouseIds)
            ->sum(DB::raw('quantity_on_hand * avg_cost'));

        // value held per warehouse (bar chart)
        $perWarehouse = StockBalance::whereIn('warehouse_id', $warehouseIds)
            ->select('warehouse_id', DB::raw('SUM(quantity_on_hand * avg_cost) as value'))
            ->groupBy('warehouse_id')->pluck('value', 'warehouse_id');
        $warehouseChart = $warehouses->map(fn ($w) => ['name' => $w->name, 'value' => round((float) ($perWarehouse[$w->id] ?? 0), 2)])
            ->filter(fn ($r) => $r['value'] > 0)->sortByDesc('value')->values();

        // value moved in/out per day for 14 days, excluding transfers (they would inflate both sides)
        $from = Carbon::today()->subDays(13);
        $daily = StockMovement::whereIn('warehouse_id', $warehouseIds)
            ->whereDate('transaction_date', '>=', $from)
            ->whereNotIn('transaction_type', ['TRANSFER_IN', 'TRANSFER_OUT'])
            ->selectRaw('transaction_date as d, SUM(quantity_in * unit_cost) as vin, SUM(quantity_out * unit_cost) as vout')
            ->groupBy('transaction_date')->get()
            ->keyBy(fn ($r) => Carbon::parse($r->d)->toDateString());

        $trend = ['labels' => [], 'in' => [], 'out' => []];
        for ($i = 0; $i < 14; $i++) {
            $day = $from->copy()->addDays($i);
            $row = $daily[$day->toDateString()] ?? null;
            $trend['labels'][] = $day->format('d M');
            $trend['in'][] = round((float) ($row->vin ?? 0), 2);
            $trend['out'][] = round((float) ($row->vout ?? 0), 2);
        }

        $onHand = StockBalance::whereIn('warehouse_id', $warehouseIds)
            ->select('product_id', DB::raw('SUM(quantity_on_hand) as qty'))->groupBy('product_id')->pluck('qty', 'product_id');

        $lowStock = Product::where('reorder_level', '>', 0)->get()
            ->map(fn ($p) => ['product' => $p, 'qty' => (float) ($onHand[$p->id] ?? 0)])
            ->filter(fn ($r) => $r['qty'] <= (float) $r['product']->reorder_level)
            ->sortBy('qty')->take(6)->values();

        $committed = ['approved', 'partially_received', 'received', 'closed'];   // orders that are real commitments

        // purchase value per month, last 6 months (grouped in PHP so it is database-agnostic)
        $monthStart = Carbon::today()->startOfMonth()->subMonths(5);
        $byMonth = PurchaseOrder::whereIn('status', $committed)->whereDate('transaction_date', '>=', $monthStart)
            ->get(['transaction_date', 'total_amount'])
            ->groupBy(fn ($po) => $po->transaction_date->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('total_amount'));
        $monthly = ['labels' => [], 'values' => []];
        for ($i = 0; $i < 6; $i++) {
            $m = $monthStart->copy()->addMonths($i);
            $monthly['labels'][] = $m->format('M y');
            $monthly['values'][] = round((float) ($byMonth[$m->format('Y-m')] ?? 0), 2);
        }

        // top suppliers by committed purchase value
        $top = PurchaseOrder::whereIn('status', $committed)
            ->select('supplier_id', DB::raw('SUM(total_amount) as v'))
            ->groupBy('supplier_id')->orderByDesc('v')->limit(5)->get();
        $names = Supplier::whereIn('id', $top->pluck('supplier_id'))->pluck('supplier_name', 'id');
        $topSuppliers = $top->map(fn ($r) => ['name' => $names[$r->supplier_id] ?? '—', 'value' => round((float) $r->v, 2)])->values();

        // stock value by product type: top 4 + "Other"
        $types = DB::table('stock_balances')->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->whereIn('stock_balances.warehouse_id', $warehouseIds)
            ->select('products.product_type', DB::raw('SUM(stock_balances.quantity_on_hand * stock_balances.avg_cost) as v'))
            ->groupBy('products.product_type')->havingRaw('SUM(stock_balances.quantity_on_hand * stock_balances.avg_cost) > 0')
            ->orderByDesc('v')->get()
            ->map(fn ($r) => ['name' => Product::TYPES[$r->product_type] ?? ucfirst($r->product_type), 'value' => round((float) $r->v, 2)]);
        $typeChart = $types->take(4)->values();
        if ($types->count() > 4) {
            $typeChart->push(['name' => 'Other', 'value' => round((float) $types->slice(4)->sum('value'), 2)]);
        }

        // order-line fulfilment: share of lines on committed orders that are fully received (unit-free)
        $lineQuery = fn () => PurchaseOrderItem::whereIn('purchase_order_id', PurchaseOrder::whereIn('status', $committed)->select('id'));
        $lines = $lineQuery()->count();
        $fulfilment = [
            'lines' => $lines,
            'done'  => $lineQuery()->whereColumn('received_quantity', '>=', 'quantity')->count(),
        ];
        $fulfilment['pct'] = $lines > 0 ? (int) round($fulfilment['done'] / $lines * 100) : 0;

        $poStatus = PurchaseOrder::select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n', 'status');

        $hour = (int) now()->format('G');

        return view('dashboard', [
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'),
            'kpis' => [
                'products'          => Product::count(),
                'suppliers'         => Supplier::count(),
                'open_pos'          => PurchaseOrder::whereIn('status', ['submitted', 'approved', 'partially_received'])->count(),
                'pending_approvals' => $approvals->inbox($user)->count(),
                'stock_value'       => $stockValue,
            ],
            'trend'          => $trend,
            'warehouseChart' => $warehouseChart,
            'monthly'        => $monthly,
            'topSuppliers'   => $topSuppliers,
            'typeChart'      => $typeChart,
            'fulfilment'     => $fulfilment,
            'poStatus'       => $poStatus,
            'lowStock'       => $lowStock,
            'recentOrders'   => PurchaseOrder::with('supplier')->latest('id')->limit(5)->get(),
            'recent'         => StockMovement::with(['product', 'warehouse'])->whereIn('warehouse_id', $warehouseIds)
                ->latest('id')->limit(8)->get(),
        ]);
    }
}

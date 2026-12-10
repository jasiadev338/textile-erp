<?php

namespace App\Http\Controllers;

use App\Models\Factory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseService $purchases, private ApprovalService $approvals)
    {
    }

    public function index(Request $request)
    {
        $q = PurchaseOrder::with('supplier')->latest('id');
        if ($s = $request->get('status')) {
            $q->where('status', $s);
        }
        if ($term = trim((string) $request->get('q'))) {
            $q->where(fn ($w) => $w->where('document_number', 'like', "%{$term}%")
                ->orWhereHas('supplier', fn ($x) => $x->where('supplier_name', 'like', "%{$term}%")));
        }

        return view('purchase.orders.index', ['orders' => $q->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return view('purchase.orders.form', $this->formData(new PurchaseOrder([
            'transaction_date' => now()->toDateString(), 'over_receipt_tolerance_pct' => 0,
        ])));
    }

    public function store(Request $request)
    {
        [$data, $items] = $this->validated($request);

        try {
            $po = $this->purchases->createOrder($data, $items, $this->user());
        } catch (\App\Exceptions\ErpException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchase-orders.show', $po)->with('success', "{$po->document_number} created as draft.");
    }

    public function show(PurchaseOrder $purchase_order)
    {
        $po = $purchase_order->load(['items.product', 'items.unit', 'supplier', 'warehouse', 'receipts', 'workflowInstance.approvals.actor']);

        return view('purchase.orders.show', ['po' => $po, 'history' => $po->statusHistory()]);
    }

    public function edit(PurchaseOrder $purchase_order)
    {
        abort_unless($purchase_order->isStatus('draft', 'returned'), 403, 'Only draft or returned orders can be edited.');

        return view('purchase.orders.form', $this->formData($purchase_order->load('items')));
    }

    public function update(Request $request, PurchaseOrder $purchase_order)
    {
        [$data, $items] = $this->validated($request);

        return $this->attempt(
            fn () => $this->purchases->updateDraft($purchase_order, $data, $items),
            'Purchase order updated.', route('purchase-orders.show', $purchase_order)
        );
    }

    public function submit(PurchaseOrder $purchase_order)
    {
        return $this->attempt(fn () => $this->purchases->submit($purchase_order, $this->user()), 'Submitted for approval.');
    }

    public function cancel(Request $request, PurchaseOrder $purchase_order)
    {
        $request->validate(['reason' => 'required|string|max:255']);

        return $this->attempt(fn () => $this->purchases->cancel($purchase_order, $request->reason), 'Purchase order cancelled.');
    }

    // --- goods receiving ---------------------------------------------------------------

    public function receiveForm(PurchaseOrder $purchase_order)
    {
        abort_unless($purchase_order->canReceive(), 403, 'This order is not open for receiving.');

        return view('purchase.orders.receive', ['po' => $purchase_order->load(['items.product', 'items.unit', 'supplier', 'warehouse'])]);
    }

    public function receive(Request $request, PurchaseOrder $purchase_order)
    {
        $data = $request->validate([
            'transaction_date'              => 'required|date',
            'supplier_challan_no'           => 'nullable|string|max:60',
            'remarks'                       => 'nullable|string',
            'lines'                         => 'required|array',
            'lines.*.purchase_order_item_id' => 'required|integer',
            'lines.*.received_quantity'     => 'nullable|numeric|min:0',
            'lines.*.rejected_quantity'     => 'nullable|numeric|min:0',
            'lines.*.batch_number'          => 'nullable|string|max:60',
        ]);

        return $this->attempt(
            function () use ($purchase_order, $data) {
                $lines = $data['lines'];
                unset($data['lines']);

                return $this->purchases->receive($purchase_order, $data, $lines, $this->user());
            },
            'Goods receipt posted and stock updated.', route('purchase-orders.show', $purchase_order)
        );
    }

    // ------------------------------------------------------------------------------------

    protected function validated(Request $request): array
    {
        $v = $request->validate([
            'supplier_id'      => 'required|exists:suppliers,id',
            'factory_id'       => 'required|exists:factories,id',
            'warehouse_id'     => 'required|exists:warehouses,id',
            'transaction_date' => 'required|date',
            'expected_date'    => 'nullable|date|after_or_equal:transaction_date',
            'reference_number' => 'nullable|string|max:60',
            'over_receipt_tolerance_pct' => 'nullable|numeric|min:0|max:100',
            'remarks'          => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_id'  => 'required|exists:units,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $items = $v['items'];
        unset($v['items']);
        $v['over_receipt_tolerance_pct'] = $v['over_receipt_tolerance_pct'] ?? 0;

        return [$v, $items];
    }

    protected function formData(PurchaseOrder $po): array
    {
        return [
            'po'         => $po,
            'suppliers'  => Supplier::where('status', 'active')->orderBy('supplier_name')->get(['id', 'supplier_name']),
            'factories'  => Factory::orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name', 'factory_id']),
            'products'   => Product::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit_id', 'standard_cost']),
            'units'      => Unit::orderBy('name')->get(['id', 'abbreviation']),
        ];
    }
}

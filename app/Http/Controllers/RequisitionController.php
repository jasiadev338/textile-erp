<?php

namespace App\Http\Controllers;

use App\Exceptions\ErpException;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Product;
use App\Models\PurchaseRequisition;
use App\Models\Unit;
use App\Services\ApprovalService;
use App\Services\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequisitionController extends Controller
{
    public function index()
    {
        return view('purchase.requisitions.index', [
            'rows' => PurchaseRequisition::with('factory')->latest('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('purchase.requisitions.form', [
            'factories'   => Factory::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'products'    => Product::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit_id']),
            'units'       => Unit::orderBy('name')->get(['id', 'abbreviation']),
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers)
    {
        $v = $request->validate([
            'factory_id' => 'required|exists:factories,id', 'department_id' => 'nullable|exists:departments,id',
            'transaction_date' => 'required|date', 'required_date' => 'nullable|date', 'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id', 'items.*.unit_id' => 'required|exists:units,id',
            'items.*.quantity' => 'required|numeric|gt:0', 'items.*.remarks' => 'nullable|string|max:255',
        ]);

        $pr = DB::transaction(function () use ($v, $numbers) {
            $items = $v['items'];
            unset($v['items']);
            $pr = PurchaseRequisition::create($v + [
                'company_id' => $this->user()->company_id, 'created_by' => $this->user()->id,
                'document_number' => $numbers->next($this->user()->company_id, 'PR'), 'status' => 'draft',
            ]);
            foreach ($items as $i) {
                $pr->items()->create($i);
            }

            return $pr;
        });

        return redirect()->route('requisitions.show', $pr)->with('success', "{$pr->document_number} created.");
    }

    public function show(PurchaseRequisition $requisition)
    {
        return view('purchase.requisitions.show', ['pr' => $requisition->load(['items.product', 'items.unit', 'factory']), 'history' => $requisition->statusHistory()]);
    }

    public function submit(PurchaseRequisition $requisition, ApprovalService $approvals)
    {
        return $this->attempt(function () use ($requisition, $approvals) {
            if (! $requisition->isStatus('draft', 'returned')) {
                throw new ErpException('Only draft or returned requisitions can be submitted.');
            }
            $approvals->submit($requisition, 0, $this->user());
        }, 'Submitted for approval.');
    }
}

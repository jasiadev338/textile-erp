<?php

namespace App\Http\Controllers;

use App\Models\WorkflowInstance;
use App\Services\ApprovalService;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function __construct(private ApprovalService $approvals)
    {
    }

    public function inbox()
    {
        $items = $this->approvals->inbox($this->user())->map(fn ($i) => [
            'instance' => $i, 'document' => $i->document(), 'submitter' => $i->submitter,
        ]);

        return view('approvals.inbox', ['items' => $items]);
    }

    public function approve(Request $request, WorkflowInstance $instance)
    {
        return $this->attempt(fn () => $this->approvals->approve($instance, $this->user(), $request->input('remarks')), 'Approved.');
    }

    public function reject(Request $request, WorkflowInstance $instance)
    {
        $request->validate(['remarks' => 'required|string|max:500']);

        return $this->attempt(fn () => $this->approvals->reject($instance, $this->user(), $request->remarks), 'Rejected.');
    }

    public function returnBack(Request $request, WorkflowInstance $instance)
    {
        $request->validate(['remarks' => 'required|string|max:500']);

        return $this->attempt(fn () => $this->approvals->returnForCorrection($instance, $this->user(), $request->remarks), 'Returned for correction.');
    }
}

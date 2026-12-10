<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowInstance extends Model
{
    protected $guarded = [];

    public function approvals()
    {
        return $this->hasMany(WorkflowApproval::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function currentStep()
    {
        return WorkflowStep::where('workflow_definition_id', $this->workflow_definition_id)
            ->where('step_order', $this->current_step_order)->first();
    }

    public function document()
    {
        $class = config('erp.approvable.' . $this->document_type);

        return $class ? $class::withoutGlobalScopes()->find($this->document_id) : null;
    }
}

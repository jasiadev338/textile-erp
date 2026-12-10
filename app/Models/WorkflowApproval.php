<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowApproval extends Model
{
    protected $guarded = [];

    protected $casts = ['acted_at' => 'datetime'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function step()
    {
        return $this->belongsTo(WorkflowStep::class, 'workflow_step_id');
    }
}

<?php

namespace App\Services;

use App\Exceptions\ErpException;
use App\Models\User;
use App\Models\WorkflowApproval;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Data-driven approval engine. The route a document takes comes from workflow_definitions /
 * workflow_steps (with optional amount thresholds), never from controller code.
 * If no definition exists, the document needs one approval from any user holding the
 * document's approve permission.
 */
class ApprovalService
{
    public function __construct(private RealtimeNotifier $realtime)
    {
    }

    public function submit(Model $doc, float $amount, User $by): WorkflowInstance
    {
        return DB::transaction(function () use ($doc, $amount, $by) {
            $type = $doc->approvalDocumentType();

            $steps = collect();
            $def = WorkflowDefinition::where('company_id', $doc->company_id)
                ->where('document_type', $type)->where('is_active', true)->first();
            if ($def) {
                $steps = $def->steps()->orderBy('step_order')->get()
                    ->filter(fn ($s) => $s->min_amount === null || $amount >= (float) $s->min_amount)->values();
            }

            $instance = WorkflowInstance::create([
                'workflow_definition_id' => $def?->id,
                'document_type'          => $type,
                'document_id'            => $doc->getKey(),
                'amount'                 => $amount,
                'current_step_order'     => $steps->first()?->step_order,
                'status'                 => 'pending',
                'submitted_by'           => $by->id,
            ]);

            $doc->markSubmitted();
            $this->realtime->emit('approval.requested', ['type' => $type, 'document' => $doc->document_number ?? $doc->getKey()], $doc->company_id);

            return $instance;
        });
    }

    public function approve(WorkflowInstance $instance, User $by, ?string $remarks = null): WorkflowInstance
    {
        return DB::transaction(function () use ($instance, $by, $remarks) {
            $instance = WorkflowInstance::lockForUpdate()->findOrFail($instance->id);
            $doc = $this->document($instance);
            $step = $this->authorise($instance, $doc, $by);

            if ($step) {
                WorkflowApproval::create([
                    'workflow_instance_id' => $instance->id, 'workflow_step_id' => $step->id,
                    'status' => 'approved', 'acted_by' => $by->id, 'remarks' => $remarks, 'acted_at' => now(),
                ]);
                $next = $this->remainingSteps($instance)->first(fn ($s) => $s->step_order > $step->step_order);
            } else {
                $next = null;
            }

            if ($next) {
                $instance->current_step_order = $next->step_order;
                $instance->save();

                return $instance;
            }

            $instance->status = 'approved';
            $instance->current_step_order = null;
            $instance->save();
            $doc->markApproved($by);
            $this->realtime->emit('approval.completed', ['status' => 'approved', 'type' => $instance->document_type], $doc->company_id);

            return $instance;
        });
    }

    public function reject(WorkflowInstance $instance, User $by, string $reason): WorkflowInstance
    {
        return $this->closeWith($instance, $by, $reason, 'rejected');
    }

    public function returnForCorrection(WorkflowInstance $instance, User $by, string $reason): WorkflowInstance
    {
        return $this->closeWith($instance, $by, $reason, 'returned');
    }

    /** Pending instances this user is allowed to act on right now. */
    public function inbox(User $user)
    {
        return WorkflowInstance::where('status', 'pending')->get()
            ->filter(function ($i) use ($user) {
                try {
                    $this->authorise($i, $this->document($i), $user);

                    return true;
                } catch (ErpException) {
                    return false;
                }
            })->values();
    }

    // ---------------------------------------------------------------------------------------

    protected function closeWith(WorkflowInstance $instance, User $by, string $reason, string $status): WorkflowInstance
    {
        if (trim($reason) === '') {
            throw new ErpException('A reason is required.');
        }

        return DB::transaction(function () use ($instance, $by, $reason, $status) {
            $instance = WorkflowInstance::lockForUpdate()->findOrFail($instance->id);
            $doc = $this->document($instance);
            $step = $this->authorise($instance, $doc, $by);

            if ($step) {
                WorkflowApproval::create([
                    'workflow_instance_id' => $instance->id, 'workflow_step_id' => $step->id,
                    'status' => $status, 'acted_by' => $by->id, 'remarks' => $reason, 'acted_at' => now(),
                ]);
            }
            $instance->status = $status;
            $instance->current_step_order = null;
            $instance->save();

            $status === 'rejected' ? $doc->markRejected($by, $reason) : $doc->markReturned($by, $reason);

            return $instance;
        });
    }

    /** Returns the step being acted on (null in permission-only mode) or throws. */
    protected function authorise(WorkflowInstance $instance, Model $doc, User $by): ?WorkflowStep
    {
        if ($instance->status !== 'pending') {
            throw new ErpException('This approval is already ' . $instance->status . '.');
        }
        if (! config('erp.allow_self_approval') && (int) $instance->submitted_by === (int) $by->id) {
            throw new ErpException('You cannot approve a document you submitted.');
        }

        if ($instance->current_step_order === null) {
            if (! $by->hasPermission($doc->approvalPermission())) {
                throw new ErpException('You do not have permission to approve this document.');
            }

            return null;
        }

        $step = WorkflowStep::where('workflow_definition_id', $instance->workflow_definition_id)
            ->where('step_order', $instance->current_step_order)->firstOrFail();

        $allowed = $by->is_super_admin
            || ($step->user_id && (int) $step->user_id === (int) $by->id)
            || ($step->role_id && $by->roles()->whereKey($step->role_id)->exists())
            || ($step->user_id && DB::table('workflow_delegations')
                ->where('from_user_id', $step->user_id)->where('to_user_id', $by->id)
                ->whereDate('start_date', '<=', now())->whereDate('end_date', '>=', now())->exists());

        if (! $allowed) {
            throw new ErpException("Step \"{$step->name}\" must be approved by someone else.");
        }

        return $step;
    }

    protected function remainingSteps(WorkflowInstance $instance)
    {
        return WorkflowStep::where('workflow_definition_id', $instance->workflow_definition_id)
            ->orderBy('step_order')->get()
            ->filter(fn ($s) => $s->min_amount === null || (float) $instance->amount >= (float) $s->min_amount)->values();
    }

    protected function document(WorkflowInstance $instance): Model
    {
        $class = config('erp.approvable.' . $instance->document_type);
        if (! $class) {
            throw new ErpException("Unknown document type {$instance->document_type}.");
        }

        return $class::withoutGlobalScopes()->findOrFail($instance->document_id);
    }
}

<?php

namespace App\Traits;

use App\Models\User;
use App\Models\WorkflowInstance;

/**
 * Callbacks invoked by ApprovalService. A model using this trait must also use
 * HasDocumentStatus and define approvalDocumentType() and approvalPermission().
 */
trait ApprovableDocument
{
    abstract public function approvalDocumentType(): string;

    abstract public function approvalPermission(): string;

    public function workflowInstance()
    {
        return $this->hasOne(WorkflowInstance::class, 'document_id')
            ->where('document_type', $this->approvalDocumentType())
            ->latestOfMany();
    }

    public function markSubmitted(): void
    {
        $this->transitionTo('submitted');
    }

    public function markApproved(User $by): void
    {
        $this->approved_by = $by->id;
        $this->approved_at = now();
        $this->transitionTo('approved');
    }

    public function markRejected(User $by, string $reason): void
    {
        $this->transitionTo('rejected', $reason);
    }

    public function markReturned(User $by, string $reason): void
    {
        $this->transitionTo('returned', $reason);
    }
}

<?php

namespace App\Models;

use App\Traits\ApprovableDocument;
use App\Traits\Auditable;
use App\Traits\HasDocumentStatus;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseRequisition extends Model
{
    use Auditable, SoftDeletes, TenantScoped, HasDocumentStatus, ApprovableDocument;

    protected $guarded = [];

    protected bool $scopeByFactory = true;

    protected bool $stampCreator = true;

    protected $casts = ['transaction_date' => 'date', 'required_date' => 'date', 'approved_at' => 'datetime'];

    public function approvalDocumentType(): string
    {
        return 'purchase_requisition';
    }

    public function approvalPermission(): string
    {
        return 'purchase.approve';
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequisitionItem::class);
    }

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }
}

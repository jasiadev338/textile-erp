<?php

namespace App\Models;

use App\Traits\ApprovableDocument;
use App\Traits\Auditable;
use App\Traits\HasDocumentStatus;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use Auditable, SoftDeletes, TenantScoped, HasDocumentStatus, ApprovableDocument;

    protected $guarded = [];

    protected bool $scopeByFactory = true;

    protected bool $stampCreator = true;

    protected $casts = [
        'transaction_date' => 'date', 'expected_date' => 'date', 'approved_at' => 'datetime',
        'total_amount' => 'decimal:4', 'subtotal' => 'decimal:4', 'tax_amount' => 'decimal:4',
    ];

    public function approvalDocumentType(): string
    {
        return 'purchase_order';
    }

    public function approvalPermission(): string
    {
        return 'purchase.approve';
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withoutGlobalScopes();
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class)->withoutGlobalScopes();
    }

    public function receipts()
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function canReceive(): bool
    {
        return $this->isStatus('approved', 'partially_received');
    }
}

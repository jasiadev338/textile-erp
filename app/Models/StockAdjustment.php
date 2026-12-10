<?php

namespace App\Models;

use App\Traits\ApprovableDocument;
use App\Traits\Auditable;
use App\Traits\HasDocumentStatus;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use Auditable, TenantScoped, HasDocumentStatus, ApprovableDocument;

    protected $guarded = [];

    protected bool $stampCreator = true;

    protected $casts = ['transaction_date' => 'date', 'approved_at' => 'datetime', 'posted_at' => 'datetime'];

    public function approvalDocumentType(): string
    {
        return 'stock_adjustment';
    }

    public function approvalPermission(): string
    {
        return 'inventory.approve_adjustment';
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class)->withoutGlobalScopes();
    }
}

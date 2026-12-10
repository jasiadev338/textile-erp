<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasDocumentStatus;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoodsReceipt extends Model
{
    use Auditable, SoftDeletes, TenantScoped, HasDocumentStatus;

    protected $guarded = [];

    protected bool $scopeByFactory = true;

    protected bool $stampCreator = true;

    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class)->withoutGlobalScopes();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withoutGlobalScopes();
    }
}

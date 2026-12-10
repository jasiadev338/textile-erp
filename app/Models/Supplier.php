<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use Auditable, SoftDeletes, TenantScoped;

    protected $guarded = [];

    protected bool $stampCreator = true;

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}

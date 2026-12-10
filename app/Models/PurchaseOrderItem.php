<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class)->withoutGlobalScopes();
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function getRemainingAttribute(): float
    {
        return max(round((float) $this->quantity - (float) $this->received_quantity, 6), 0);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBalance extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['updated_at' => 'datetime'];

    public function product()
    {
        return $this->belongsTo(Product::class)->withoutGlobalScopes();
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class)->withoutGlobalScopes();
    }

    public function batch()
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function getQuantityAvailableAttribute(): float
    {
        return round((float) $this->quantity_on_hand - (float) $this->quantity_reserved, 6);
    }

    public function getValueAttribute(): float
    {
        return round((float) $this->quantity_on_hand * (float) $this->avg_cost, 4);
    }
}

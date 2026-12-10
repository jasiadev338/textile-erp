<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Append-only ledger. Updating or deleting a movement is refused at the model level. */
class StockMovement extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Stock movements are immutable; post a reversal instead.'));
        static::deleting(fn () => throw new \LogicException('Stock movements cannot be deleted; post a reversal instead.'));
    }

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
}

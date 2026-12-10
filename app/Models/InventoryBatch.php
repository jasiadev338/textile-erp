<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class InventoryBatch extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['is_default' => 'boolean'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** Batches this one was made from (e.g. a dye batch -> its greige rolls). */
    public function parents()
    {
        return $this->belongsToMany(self::class, 'batch_genealogy', 'child_batch_id', 'parent_batch_id')->withPivot('quantity_used');
    }

    public function children()
    {
        return $this->belongsToMany(self::class, 'batch_genealogy', 'parent_batch_id', 'child_batch_id')->withPivot('quantity_used');
    }

    /** Full ancestry back to the original raw materials (cycle-safe). */
    public function ancestry(array &$seen = []): array
    {
        $out = [];
        foreach ($this->parents as $p) {
            if (isset($seen[$p->id])) {
                continue;
            }
            $seen[$p->id] = true;
            $out[] = ['batch' => $p, 'parents' => $p->ancestry($seen)];
        }

        return $out;
    }
}

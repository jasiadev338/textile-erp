<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use Auditable, SoftDeletes, TenantScoped;

    protected $guarded = [];

    protected bool $stampCreator = true;

    protected $casts = ['is_batch_tracked' => 'boolean', 'is_active' => 'boolean'];

    public const TYPES = [
        'raw_cotton' => 'Raw cotton', 'yarn' => 'Yarn', 'greige_fabric' => 'Greige fabric',
        'dyed_fabric' => 'Dyed fabric', 'finished_fabric' => 'Finished fabric', 'chemical' => 'Chemical',
        'dye' => 'Dye', 'spare_part' => 'Spare part', 'garment' => 'Garment', 'other' => 'Other',
    ];

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function specifications()
    {
        return $this->hasMany(ProductSpecification::class);
    }

    public function balances()
    {
        return $this->hasMany(StockBalance::class);
    }
}

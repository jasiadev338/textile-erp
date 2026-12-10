<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use Auditable, SoftDeletes, TenantScoped;

    protected $guarded = [];

    protected $casts = ['allow_negative_stock' => 'boolean'];

    protected bool $scopeByFactory = true;

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }
}

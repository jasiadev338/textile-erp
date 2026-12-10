<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Factory extends Model
{
    use Auditable, SoftDeletes, TenantScoped;

    protected $guarded = [];

    public const TYPES = [
        'composite' => 'Composite mill', 'spinning' => 'Spinning', 'weaving' => 'Weaving',
        'dyeing' => 'Dyeing', 'finishing' => 'Finishing', 'garments' => 'Garments',
    ];
}

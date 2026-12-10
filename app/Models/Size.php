<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
    use Auditable;

    protected $guarded = [];
}

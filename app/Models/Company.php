<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use Auditable, SoftDeletes;

    protected $guarded = [];

    public function factories()
    {
        return $this->hasMany(Factory::class);
    }
}

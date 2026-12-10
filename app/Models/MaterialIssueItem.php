<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialIssueItem extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class)->withoutGlobalScopes();
    }
}

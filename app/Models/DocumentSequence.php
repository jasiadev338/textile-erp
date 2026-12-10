<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $guarded = [];

    protected $casts = ['reset_yearly' => 'boolean'];
}

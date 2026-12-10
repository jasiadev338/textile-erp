<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasDocumentStatus;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;

class MaterialIssue extends Model
{
    use Auditable, TenantScoped, HasDocumentStatus;

    protected $guarded = [];

    protected bool $stampCreator = true;

    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(MaterialIssueItem::class);
    }
}

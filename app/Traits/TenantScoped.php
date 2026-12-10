<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Restricts queries to the signed-in user's company and, when the user has been
 * limited to specific factories, to those factories only. Also stamps company_id
 * and created_by on new records.
 *
 * Models opt into factory filtering by setting `protected bool $scopeByFactory = true;`
 */
trait TenantScoped
{
    public static function bootTenantScoped(): void
    {
        static::addGlobalScope('tenant', function (Builder $q) {
            $user = Auth::user();
            if (! $user || $user->is_super_admin) {
                return;
            }
            $model = $q->getModel();
            if ($user->company_id) {
                $q->where($model->qualifyColumn('company_id'), $user->company_id);
            }
            if (($model->scopeByFactory ?? false) && ($ids = $user->restrictedFactoryIds())) {
                $q->whereIn($model->qualifyColumn('factory_id'), $ids);
            }
        });

        static::creating(function ($m) {
            $user = Auth::user();
            if (! $user) {
                return;
            }
            if (empty($m->company_id) && $user->company_id) {
                $m->company_id = $user->company_id;
            }
            // models with a created_by column opt in via `protected bool $stampCreator = true;`
            if (($m->stampCreator ?? false) && empty($m->created_by)) {
                $m->created_by = $user->id;
            }
        });
    }
}

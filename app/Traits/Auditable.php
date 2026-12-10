<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Writes an immutable row to audit_logs on create / update / delete.
 * Uses the query builder directly so auditing never triggers itself.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $m) => self::writeAudit('created', $m, null, $m->getAttributes()));

        static::updated(function (Model $m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            if ($changes === []) {
                return;
            }
            self::writeAudit('updated', $m, array_intersect_key($m->getOriginal(), $changes), $changes);
        });

        static::deleted(fn (Model $m) => self::writeAudit('deleted', $m, $m->getOriginal(), null));
    }

    private static function writeAudit(string $event, Model $m, ?array $old, ?array $new): void
    {
        if (! config('erp.audit')) {
            return;
        }

        $hidden = array_merge($m->getHidden(), ['password', 'remember_token']);
        $strip = fn (?array $v) => $v === null ? null : json_encode(array_diff_key($v, array_flip($hidden)));

        DB::table('audit_logs')->insert([
            'user_id'    => Auth::id(),
            'event'      => $event,
            'table_name' => $m->getTable(),
            'record_id'  => $m->getKey(),
            'old_values' => $strip($old),
            'new_values' => $strip($new),
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}

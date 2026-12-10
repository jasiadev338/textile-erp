<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes, Auditable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_super_admin'    => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /** @var array<string,bool>|null */
    private ?array $permissionCache = null;

    /** Effective permissions = role permissions + per-user grants - per-user denies. */
    public function permissionNames(): array
    {
        if ($this->permissionCache !== null) {
            return array_keys(array_filter($this->permissionCache));
        }

        $fromRoles = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->join('user_roles', 'user_roles.role_id', '=', 'role_permissions.role_id')
            ->where('user_roles.user_id', $this->id)->pluck('permissions.name');

        $map = $fromRoles->mapWithKeys(fn ($n) => [$n => true])->all();

        $overrides = DB::table('user_permissions')
            ->join('permissions', 'permissions.id', '=', 'user_permissions.permission_id')
            ->where('user_permissions.user_id', $this->id)
            ->get(['permissions.name', 'user_permissions.granted']);
        foreach ($overrides as $o) {
            $map[$o->name] = (bool) $o->granted;
        }

        $this->permissionCache = $map;

        return array_keys(array_filter($map));
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_super_admin || in_array($permission, $this->permissionNames(), true);
    }

    private ?array $factoryIdsCache = null;

    /** Empty array = not restricted (may use every factory in the company). Cached per instance, not globally. */
    public function restrictedFactoryIds(): array
    {
        return $this->factoryIdsCache ??= DB::table('user_factory_access')->where('user_id', $this->id)->pluck('factory_id')->all();
    }

    public function restrictedWarehouseIds(): array
    {
        return DB::table('user_warehouse_access')->where('user_id', $this->id)->pluck('warehouse_id')->all();
    }
}

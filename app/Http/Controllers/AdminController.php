<?php

namespace App\Http\Controllers;

use App\Models\Factory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Users, roles & permission matrix, audit trail. Routes are guarded by administration.* */
class AdminController extends Controller
{
    public function users()
    {
        $q = User::with('roles')->orderBy('name');
        if (! $this->user()->is_super_admin) {
            $q->where('company_id', $this->user()->company_id);
        }

        return view('admin.users.index', ['users' => $q->paginate(20)]);
    }

    /** $id is untyped on purpose: a nullable typed model parameter would be auto-injected as an empty model. */
    public function userForm($id = null)
    {
        $user = $id ? $this->findUser($id) : null;

        return view('admin.users.form', [
            'user' => $user ?? new User(['status' => 'active']),
            'roles' => Role::orderBy('name')->get(),
            'factories' => Factory::orderBy('name')->get(['id', 'name']),
            'userRoleIds' => $user ? $user->roles()->pluck('roles.id')->all() : [],
            'userFactoryIds' => $user ? $user->restrictedFactoryIds() : [],
        ]);
    }

    protected function findUser($id): User
    {
        $q = User::query();
        if (! $this->user()->is_super_admin) {
            $q->where('company_id', $this->user()->company_id);
        }

        return $q->findOrFail($id);
    }

    public function userSave(Request $request, $id = null)
    {
        $user = $id ? $this->findUser($id) : null;
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'status' => 'required|in:active,inactive',
            'roles' => 'array', 'roles.*' => 'exists:roles,id',
            'factories' => 'array', 'factories.*' => 'exists:factories,id',
        ]);

        // only a super admin may create / edit another super admin
        abort_if($user?->is_super_admin && ! $this->user()->is_super_admin, 403);

        DB::transaction(function () use ($v, $user) {
            $data = ['name' => $v['name'], 'email' => $v['email'], 'status' => $v['status'], 'company_id' => $this->user()->company_id];
            if (! empty($v['password'])) {
                $data['password'] = $v['password'];
            }
            $u = $user ? tap($user)->update($data) : User::create($data);

            $u->roles()->sync($v['roles'] ?? []);
            DB::table('user_factory_access')->where('user_id', $u->id)->delete();
            foreach ($v['factories'] ?? [] as $fid) {
                DB::table('user_factory_access')->insert(['user_id' => $u->id, 'factory_id' => $fid]);
            }
        });

        return redirect()->route('admin.users')->with('success', 'User saved.');
    }

    public function roles()
    {
        return view('admin.roles.index', ['roles' => Role::withCount(['users', 'permissions'])->orderBy('name')->get()]);
    }

    public function roleEdit(Role $role)
    {
        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => Permission::orderBy('module')->orderBy('action')->get()->groupBy('module'),
            'granted' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function roleUpdate(Request $request, Role $role)
    {
        $v = $request->validate(['permissions' => 'array', 'permissions.*' => 'exists:permissions,id']);
        $role->permissions()->sync($v['permissions'] ?? []);

        return redirect()->route('admin.roles')->with('success', "Permissions for {$role->name} updated.");
    }

    public function audit(Request $request)
    {
        $q = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select('audit_logs.*', 'users.name as user_name')->orderByDesc('audit_logs.id');
        if ($t = $request->get('table')) {
            $q->where('table_name', $t);
        }
        if ($u = $request->get('user_id')) {
            $q->where('audit_logs.user_id', $u);
        }

        return view('admin.audit', [
            'rows' => $q->paginate(30)->withQueryString(),
            'tables' => DB::table('audit_logs')->distinct()->orderBy('table_name')->pluck('table_name'),
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $company = Company::firstOrCreate(['code' => 'DTM'], [
                'name' => 'Demo Textile Mills Ltd', 'email' => 'info@example.com',
            ]);

            $factory = Factory::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'code' => 'MAIN'],
                ['name' => 'Main Mill', 'factory_type' => 'composite']
            );

            foreach ([
                ['RM', 'Raw Material Store', 'raw_material'], ['YRN', 'Yarn Store', 'yarn'],
                ['GRG', 'Greige Fabric Store', 'greige'], ['CHM', 'Chemical & Dye Store', 'chemical'],
                ['SPR', 'Spare Parts Store', 'spare_parts'], ['FG', 'Finished Goods', 'finished'],
                ['QRT', 'Quarantine', 'quarantine'],
            ] as [$code, $name, $type]) {
                Warehouse::withoutGlobalScopes()->firstOrCreate(
                    ['company_id' => $company->id, 'code' => $code],
                    ['factory_id' => $factory->id, 'name' => $name, 'warehouse_type' => $type]
                );
            }

            foreach (['Purchase', 'Store', 'Production', 'Quality Control', 'Finance', 'HR', 'Maintenance'] as $d) {
                Department::withoutGlobalScopes()->firstOrCreate(
                    ['company_id' => $company->id, 'code' => strtoupper(substr($d, 0, 4))], ['name' => $d]
                );
            }

            foreach ([
                ['kg', 'Kilogram'], ['g', 'Gram'], ['ton', 'Metric ton'], ['l', 'Litre'], ['m', 'Metre'],
                ['yd', 'Yard'], ['pcs', 'Piece'], ['roll', 'Roll'], ['cone', 'Cone'], ['bale', 'Bale'], ['lb', 'Pound'],
            ] as [$abbr, $name]) {
                Unit::firstOrCreate(['abbreviation' => $abbr], ['name' => $name]);
            }

            Currency::firstOrCreate(['code' => 'BDT'], ['name' => 'Bangladeshi Taka', 'symbol' => '৳', 'is_base' => true]);
            Currency::firstOrCreate(['code' => 'USD'], ['name' => 'US Dollar', 'symbol' => '$', 'exchange_rate' => 1]);

            DB::table('financial_years')->updateOrInsert(
                ['company_id' => $company->id, 'name' => 'FY' . date('Y')],
                ['start_date' => date('Y') . '-01-01', 'end_date' => date('Y') . '-12-31', 'created_at' => now(), 'updated_at' => now()]
            );

            $this->permissionsAndRoles();
            $this->workflows($company);

            $pw = env('ERP_ADMIN_PASSWORD', 'ChangeMe!2026');
            User::firstOrCreate(['email' => 'admin@erp.test'], [
                'name' => 'System Administrator', 'password' => $pw, 'company_id' => $company->id,
                'is_super_admin' => true, 'status' => 'active',
            ]);
        });
    }

    protected function permissionsAndRoles(): void
    {
        $all = [];
        foreach (config('erp.permissions') as $module => $actions) {
            foreach ($actions as $action) {
                $all["{$module}.{$action}"] = Permission::firstOrCreate(
                    ['name' => "{$module}.{$action}"], ['module' => $module, 'action' => $action]
                );
            }
        }

        foreach (config('erp.roles') as $roleName => $grants) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $ids = [];
            foreach ($grants as $g) {
                foreach ($all as $name => $perm) {
                    if ($g === $name || (str_ends_with($g, '.*') && str_starts_with($name, substr($g, 0, -1)))) {
                        $ids[] = $perm->id;
                    }
                }
            }
            $role->permissions()->syncWithoutDetaching(array_unique($ids));
        }
    }

    /** Default approval routes. Edit in the database / admin to change who approves what. */
    protected function workflows(Company $company): void
    {
        $role = fn (string $n) => Role::where('name', $n)->value('id');

        $make = function (string $type, string $name, array $steps) use ($company) {
            $def = DB::table('workflow_definitions')->where(['company_id' => $company->id, 'document_type' => $type])->first();
            if ($def) {
                return;
            }
            $id = DB::table('workflow_definitions')->insertGetId([
                'company_id' => $company->id, 'document_type' => $type, 'name' => $name,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($steps as $i => [$stepName, $roleId, $min]) {
                DB::table('workflow_steps')->insert([
                    'workflow_definition_id' => $id, 'step_order' => $i + 1, 'name' => $stepName,
                    'role_id' => $roleId, 'min_amount' => $min, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        };

        $make('purchase_requisition', 'Requisition approval', [['Purchase Manager review', $role('Purchase Manager'), null]]);
        $make('purchase_order', 'Purchase order approval', [
            ['Purchase Manager approval', $role('Purchase Manager'), null],
            ['Management approval (high value)', $role('Managing Director'), 500000],
        ]);
        $make('stock_adjustment', 'Stock adjustment approval', [['Store Manager approval', $role('Store Manager'), null]]);
    }
}

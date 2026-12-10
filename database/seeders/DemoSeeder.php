<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample users (one per role you will need to test the approval chain) and sample master data. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('code', 'DTM')->firstOrFail();

        foreach ([
            ['officer@erp.test', 'Purchase Officer', 'Purchase Officer'],
            ['pmanager@erp.test', 'Purchase Manager', 'Purchase Manager'],
            ['md@erp.test', 'Managing Director', 'Managing Director'],
            ['store@erp.test', 'Store Manager', 'Store Manager'],
        ] as [$email, $name, $role]) {
            $u = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'Password!2026', 'company_id' => $company->id, 'status' => 'active',
            ]);
            $u->roles()->syncWithoutDetaching([Role::where('name', $role)->value('id')]);
        }

        $unit = fn ($a) => Unit::where('abbreviation', $a)->value('id');

        foreach ([
            ['SUP-001', 'Cotton Traders Ltd', 'local'], ['SUP-002', 'Dye & Chem International', 'import'],
        ] as [$code, $name, $type]) {
            Supplier::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'supplier_code' => $code],
                ['supplier_name' => $name, 'supplier_type' => $type, 'status' => 'active', 'payment_term_days' => 30]
            );
        }

        foreach ([
            ['COT-RAW-01', 'Raw cotton (bale)', 'raw_cotton', 'kg', 280],
            ['YRN-C30', 'Cotton yarn Ne 30/1 carded', 'yarn', 'kg', 540],
            ['GRG-PD-120', 'Greige poplin 120 GSM', 'greige_fabric', 'm', 95],
            ['CHM-SODA', 'Soda ash', 'chemical', 'kg', 48],
            ['DYE-RX-RED', 'Reactive red dye', 'dye', 'kg', 1450],
        ] as [$sku, $name, $type, $u, $cost]) {
            Product::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'sku' => $sku],
                ['name' => $name, 'product_type' => $type, 'unit_id' => $unit($u), 'standard_cost' => $cost, 'reorder_level' => 500]
            );
        }
    }
}

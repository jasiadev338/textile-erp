<?php

namespace Tests;

use App\Models\Factory;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class ErpTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $officer;
    protected User $manager;
    protected User $director;
    protected User $store;
    protected Warehouse $rm;
    protected Warehouse $fg;
    protected Factory $factory;
    protected Supplier $supplier;
    protected Product $yarn;
    protected int $kg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoundationSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->officer  = User::where('email', 'officer@erp.test')->first();
        $this->manager  = User::where('email', 'pmanager@erp.test')->first();
        $this->director = User::where('email', 'md@erp.test')->first();
        $this->store    = User::where('email', 'store@erp.test')->first();

        $this->rm       = Warehouse::withoutGlobalScopes()->where('code', 'RM')->first();
        $this->fg       = Warehouse::withoutGlobalScopes()->where('code', 'FG')->first();
        $this->factory  = Factory::withoutGlobalScopes()->first();
        $this->supplier = Supplier::withoutGlobalScopes()->first();
        $this->yarn     = Product::withoutGlobalScopes()->where('sku', 'YRN-C30')->first();
        $this->kg       = Unit::where('abbreviation', 'kg')->value('id');
    }

    /** Stock-service argument array with sensible defaults. */
    protected function line(array $over = []): array
    {
        return $over + [
            'company_id'   => $this->rm->company_id,
            'warehouse_id' => $this->rm->id,
            'product_id'   => $this->yarn->id,
            'unit_id'      => $this->kg,
            'quantity'     => 100,
            'unit_cost'    => 10,
            'type'         => 'GRN',
            'number'       => 'T-' . uniqid(),
            'date'         => now()->toDateString(),
        ];
    }

    protected function poData(array $over = []): array
    {
        return $over + [
            'supplier_id' => $this->supplier->id, 'factory_id' => $this->factory->id, 'warehouse_id' => $this->rm->id,
            'transaction_date' => now()->toDateString(),
        ];
    }
}

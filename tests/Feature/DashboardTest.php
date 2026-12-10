<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkflowInstance;
use App\Services\ApprovalService;
use App\Services\PurchaseService;
use Tests\ErpTestCase;

class DashboardTest extends ErpTestCase
{
    public function test_dashboard_renders_on_an_empty_system(): void
    {
        $admin = User::where('email', 'admin@erp.test')->first();

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('Purchases per month')
            ->assertSee('No stock on hand yet.');
    }

    public function test_dashboard_shows_chart_data_after_a_full_purchase_cycle(): void
    {
        $purchases = app(PurchaseService::class);
        $po = $purchases->createOrder($this->poData(), [[
            'product_id' => $this->yarn->id, 'unit_id' => $this->kg, 'quantity' => 100, 'unit_price' => 50,
        ]], $this->officer);
        $purchases->submit($po, $this->officer);
        app(ApprovalService::class)->approve(WorkflowInstance::latest('id')->first(), $this->manager);
        $purchases->receive($po->fresh(), ['transaction_date' => now()->toDateString()], [
            ['purchase_order_item_id' => $po->items()->first()->id, 'received_quantity' => 100],
        ], $this->store);

        $this->actingAs($this->manager)->get('/')
            ->assertOk()
            ->assertSee('1 of 1 order lines fully received')   // gauge caption
            ->assertSee('typeChart')                            // doughnut rendered because stock exists
            ->assertSee('supplierChart')                        // top suppliers rendered
            ->assertSee('Cotton Traders Ltd');
    }

    public function test_dashboard_hides_quick_actions_the_user_cannot_use(): void
    {
        $this->actingAs($this->store)->get('/')
            ->assertOk()
            ->assertDontSee('New purchase order')
            ->assertSee('Issue material');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Tests\ErpTestCase;

class AccessControlTest extends ErpTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_user_can_sign_in_and_see_dashboard(): void
    {
        $this->post('/login', ['email' => 'officer@erp.test', 'password' => 'Password!2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->officer);
        $this->actingAs($this->officer)->get('/')->assertOk()->assertSee('Dashboard');
    }

    public function test_bad_password_is_rejected_and_logged(): void
    {
        $this->post('/login', ['email' => 'officer@erp.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('login_histories', ['email' => 'officer@erp.test', 'successful' => false]);
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        $this->officer->update(['status' => 'inactive']);
        $this->post('/login', ['email' => 'officer@erp.test', 'password' => 'Password!2026'])->assertSessionHasErrors('email');
    }

    public function test_permission_middleware_blocks_missing_permission(): void
    {
        // Store Manager has no purchase.create
        $this->actingAs($this->store)->get(route('purchase-orders.create'))->assertForbidden();
        $this->actingAs($this->officer)->get(route('purchase-orders.create'))->assertOk();
    }

    public function test_admin_screens_are_restricted(): void
    {
        $this->actingAs($this->officer)->get(route('admin.users'))->assertForbidden();
        $admin = User::where('email', 'admin@erp.test')->first();
        $this->actingAs($admin)->get(route('admin.users'))->assertOk();
    }

    public function test_per_user_deny_overrides_role_grant(): void
    {
        $perm = \App\Models\Permission::where('name', 'purchase.create')->first();
        \DB::table('user_permissions')->insert(['user_id' => $this->officer->id, 'permission_id' => $perm->id, 'granted' => false]);

        $this->actingAs($this->officer->fresh())->get(route('purchase-orders.create'))->assertForbidden();
    }

    public function test_factory_restriction_hides_other_factories_data(): void
    {
        $other = \App\Models\Factory::withoutGlobalScopes()->create(['company_id' => $this->factory->company_id, 'name' => 'Second Mill', 'code' => 'SEC']);
        $po = app(\App\Services\PurchaseService::class)->createOrder($this->poData(['factory_id' => $other->id]), [[
            'product_id' => $this->yarn->id, 'unit_id' => $this->kg, 'quantity' => 1, 'unit_price' => 1,
        ]], $this->officer);

        \DB::table('user_factory_access')->insert(['user_id' => $this->officer->id, 'factory_id' => $this->factory->id]);

        $this->actingAs($this->officer->fresh())->get(route('purchase-orders.show', $po->id))->assertNotFound();
    }

    public function test_changes_to_masters_are_audited(): void
    {
        $this->actingAs(User::where('email', 'admin@erp.test')->first());
        $this->yarn->refresh()->update(['standard_cost' => 999]);

        $this->assertDatabaseHas('audit_logs', ['table_name' => 'products', 'record_id' => $this->yarn->id, 'event' => 'updated']);
    }

    public function test_passwords_never_appear_in_audit_log(): void
    {
        User::create(['name' => 'T', 'email' => 't@example.com', 'password' => 'Secret-Value-1', 'status' => 'active']);

        $this->assertDatabaseHas('audit_logs', ['table_name' => 'users', 'event' => 'created']);
        $this->assertFalse(\DB::table('audit_logs')->where('new_values', 'like', '%Secret-Value-1%')->exists());
        $this->assertFalse(\DB::table('audit_logs')->where('new_values', 'like', '%"password"%')->exists());
    }
}

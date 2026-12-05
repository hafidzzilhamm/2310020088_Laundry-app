<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_is_forbidden_from_master_data(): void
    {
        $this->seed([RoleSeeder::class, BranchSeeder::class]);
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $role = Role::query()->where('name', 'kasir')->firstOrFail();
        $cashier = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        $cashier->branches()->attach($branch->id, ['is_default' => true]);

        $this->actingAs($cashier)->get('/service-categories')->assertForbidden();
    }

    public function test_cashier_can_add_customer(): void
    {
        $this->seed([RoleSeeder::class, BranchSeeder::class]);
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $role = Role::query()->where('name', 'kasir')->firstOrFail();
        $cashier = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        $cashier->branches()->attach($branch->id, ['is_default' => true]);

        $response = $this->actingAs($cashier)->post('/customers', [
            'name' => 'Pelanggan Baru',
            'phone' => '081299990000',
            'type' => 'umum',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', ['phone' => '081299990000', 'name' => 'Pelanggan Baru']);
    }

    public function test_admin_can_open_master_data(): void
    {
        $this->seed([RoleSeeder::class, BranchSeeder::class]);
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $role = Role::query()->where('name', 'admin_cabang')->firstOrFail();
        $admin = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        $admin->branches()->attach($branch->id, ['is_default' => true]);

        $this->actingAs($admin)->get('/service-categories')->assertOk();
    }
}

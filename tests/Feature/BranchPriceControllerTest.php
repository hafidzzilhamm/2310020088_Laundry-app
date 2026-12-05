<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchPriceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_overlapping_branch_price_range(): void
    {
        $this->travelTo('2026-12-05 12:00:00');
        $this->seed();

        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $admin = User::query()->where('email', 'admin.bjm@laundry.test')->firstOrFail();
        BranchServicePrice::create([
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 9000,
            'effective_from' => now()->subDay(),
            'effective_until' => now()->addDay(),
        ]);

        $response = $this->actingAs($admin)->postJson('/branch-prices', [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 9500,
            'effective_from' => now()->toDateTimeString(),
            'effective_until' => null,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('effective_from');
        $this->assertDatabaseCount('branch_service_prices', 3);
    }

    public function test_admin_cannot_create_price_for_unassigned_branch(): void
    {
        $this->seed();

        $branch = Branch::query()->where('code', 'SMD')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $admin = User::query()->where('email', 'admin.bjm@laundry.test')->firstOrFail();

        $this->actingAs($admin)->post('/branch-prices', [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 9500,
            'effective_from' => now()->toDateTimeString(),
            'effective_until' => null,
        ])->assertForbidden();
    }
}

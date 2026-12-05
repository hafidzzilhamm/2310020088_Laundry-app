<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_active_branch_price(): void
    {
        $this->travelTo('2026-12-05 12:00:00');
        $this->seed();

        $branch = Branch::query()->where('code', 'SMD')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->assertSame(8800, app(PricingService::class)->priceFor($branch->id, $service->id));
    }

    public function test_uses_base_price_when_branch_has_no_active_override(): void
    {
        $this->travelTo('2026-12-05 12:00:00');
        $this->seed();

        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->assertSame(8000, app(PricingService::class)->priceFor($branch->id, $service->id));
    }

    public function test_ignores_expired_branch_price(): void
    {
        $this->travelTo('2026-12-05 12:00:00');
        $this->seed();

        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        BranchServicePrice::create([
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 9900,
            'effective_from' => now()->subDays(30),
            'effective_until' => now()->subDays(10),
        ]);

        $this->assertSame(8000, app(PricingService::class)->priceFor($branch->id, $service->id));
    }

    public function test_ignores_future_branch_price(): void
    {
        $this->travelTo('2026-12-05 12:00:00');
        $this->seed();

        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        BranchServicePrice::create([
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 9900,
            'effective_from' => now()->addDays(10),
            'effective_until' => null,
        ]);

        $this->assertSame(8000, app(PricingService::class)->priceFor($branch->id, $service->id));
    }
}

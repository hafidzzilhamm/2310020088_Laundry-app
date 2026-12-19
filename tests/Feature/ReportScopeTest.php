<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_non_owner_report_ignores_requested_branch_and_uses_active_branch(): void
    {
        $user = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->actingAs($user);
        session(['active_branch_id' => Branch::query()->where('code', 'BJM')->value('id')]);

        $this->get(route('reports.sales', ['branch_id' => $samarinda->id]))
            ->assertOk()
            ->assertViewHas('branchId', fn (int $branchId): bool => $branchId !== (int) $samarinda->id);
    }

    public function test_owner_can_select_an_active_branch_for_scoped_report(): void
    {
        $owner = User::query()->where('email', 'owner@laundry.test')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->actingAs($owner);
        session(['active_branch_id' => Branch::query()->where('code', 'BJM')->value('id')]);

        $this->get(route('reports.sales', ['branch_id' => $samarinda->id]))
            ->assertOk()
            ->assertViewHas('branchId', (int) $samarinda->id);
    }

    public function test_consolidated_branch_report_is_owner_only(): void
    {
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $this->actingAs($cashier);
        session(['active_branch_id' => Branch::query()->where('code', 'BJM')->value('id')]);

        $this->get(route('reports.by-branch'))->assertForbidden();
    }

    public function test_owner_dashboard_and_branch_dashboard_render_separately(): void
    {
        $owner = User::query()->where('email', 'owner@laundry.test')->firstOrFail();
        $this->actingAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.owner');

        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $this->actingAs($cashier);
        session(['active_branch_id' => Branch::query()->where('code', 'BJM')->value('id')]);
        $this->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.branch');
    }

    public function test_report_date_range_is_swapped_when_from_is_after_to(): void
    {
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $this->actingAs($cashier);
        session(['active_branch_id' => Branch::query()->where('code', 'BJM')->value('id')]);

        $this->get(route('reports.sales', ['from' => '2026-12-15', 'to' => '2026-12-01']))
            ->assertOk()
            ->assertViewHas('from', fn ($from): bool => $from->format('Y-m-d') === '2026-12-01')
            ->assertViewHas('to', fn ($to): bool => $to->format('Y-m-d') === '2026-12-15');
    }

    public function test_reports_require_authentication(): void
    {
        auth()->logout();
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.sales'))->assertRedirect(route('login'));
    }
}

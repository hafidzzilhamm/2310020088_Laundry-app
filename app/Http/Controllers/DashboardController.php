<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isOwner()) {
            $filters = $request->validate([
                'from' => ['nullable', 'date_format:Y-m-d'],
                'to' => ['nullable', 'date_format:Y-m-d'],
            ]);
            [$from, $to] = $this->dateRange($filters);

            return view('dashboard.owner', $this->dashboardService->ownerSummary($from, $to) + compact('from', 'to'));
        }

        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        return view('dashboard.branch', $this->dashboardService->branchSummary((int) $branchId, (int) $user->id) + [
            'activeBranch' => $this->branchContext->branch(),
        ]);
    }

    /**
     * @param  array{from?: ?string, to?: ?string}  $filters
     * @return array{Carbon, Carbon}
     */
    private function dateRange(array $filters): array
    {
        $from = isset($filters['from'])
            ? Carbon::createFromFormat('Y-m-d', $filters['from'])->startOfDay()
            : now()->startOfMonth();
        $to = isset($filters['to'])
            ? Carbon::createFromFormat('Y-m-d', $filters['to'])->startOfDay()
            : now()->startOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        return [$from, $to->endOfDay()];
    }
}

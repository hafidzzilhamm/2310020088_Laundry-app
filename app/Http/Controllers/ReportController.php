<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ReportService $reportService,
    ) {}

    public function index(): View
    {
        return view('reports.index');
    }

    public function sales(Request $request): View
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->salesByPeriod($branchId, $from, $to);
        $summary = [
            'orders' => (int) $rows->sum('order_count'),
            'revenue' => (int) $rows->sum('revenue'),
            'paid' => (int) $rows->sum('paid_revenue'),
        ];

        return view('reports.sales', $this->baseViewData($from, $to, $branchId) + compact('rows', 'summary'));
    }

    public function byService(Request $request): View
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->byService($branchId, $from, $to);
        $summary = [
            'qty_per_unit' => $rows->groupBy('unit')->map(fn (Collection $group): float => (float) $group->sum('total_qty')),
            'revenue' => (int) $rows->sum('total_revenue'),
        ];

        return view('reports.by-service', $this->baseViewData($from, $to, $branchId) + compact('rows', 'summary'));
    }

    public function byPaymentMethod(Request $request): View
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->byPaymentMethod($branchId, $from, $to);
        $total = (int) $rows->sum('total');

        return view('reports.by-payment-method', $this->baseViewData($from, $to, $branchId) + compact('rows', 'total'));
    }

    public function byBranch(Request $request): View
    {
        $this->authorizeOwnerOnly($request);
        [$from, $to] = $this->parseRange($request);
        $rows = $this->reportService->byBranch($from, $to);
        $totalRevenue = (int) $rows->sum('revenue');
        $totalOrders = (int) $rows->sum('order_count');

        return view('reports.by-branch', compact('rows', 'from', 'to', 'totalRevenue', 'totalOrders'));
    }

    public function receivables(Request $request): View
    {
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->receivables($branchId);
        $totalRemaining = (int) $rows->sum('remaining');
        $branchData = $this->baseViewData(now()->startOfMonth(), now()->endOfDay(), $branchId);

        return view('reports.receivables', $branchData + compact('rows', 'totalRemaining'));
    }

    /**
     * @return array{Carbon, Carbon}
     */
    private function parseRange(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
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

    private function resolveBranchId(Request $request): int
    {
        $user = $request->user();

        if ($user->isOwner() && $request->filled('branch_id')) {
            $branch = Branch::query()
                ->where('is_active', true)
                ->find((int) $request->input('branch_id'));
            abort_unless($branch, 422, 'Cabang tidak valid.');

            return (int) $branch->id;
        }

        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');
        abort_unless($user->hasBranchAccess((int) $branchId), 403);

        return (int) $branchId;
    }

    /**
     * @return array{from: Carbon, to: Carbon, branchId: int, branchName: ?string, branches: Collection, isOwner: bool}
     */
    private function baseViewData(Carbon $from, Carbon $to, int $branchId): array
    {
        $isOwner = auth()->user()->isOwner();
        $branches = $isOwner
            ? Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
        $branchName = $branches->firstWhere('id', $branchId)?->name
            ?? $this->branchContext->branch()?->name;

        return compact('from', 'to', 'branchId', 'branchName', 'branches', 'isOwner');
    }

    private function authorizeOwnerOnly(Request $request): void
    {
        abort_unless($request->user()->isOwner(), 403, 'Hanya owner yang dapat membuka laporan ini.');
    }
}

<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * @return array{ordersToday: int, revenueToday: int, inProcess: int, ready: int, unpaidCount: int, recentOrders: Collection, productionQueue: Collection, cashSession: ?CashSession}
     */
    public function branchSummary(int $branchId, int $kasirId): array
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $ordersToday = Order::query()
            ->where('branch_id', $branchId)
            ->whereBetween('received_at', [$todayStart, $todayEnd])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->count();
        $revenueToday = (int) Order::query()
            ->where('branch_id', $branchId)
            ->whereBetween('received_at', [$todayStart, $todayEnd])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');
        $inProcess = Order::query()
            ->where('branch_id', $branchId)
            ->whereIn('status', [Order::STATUS_RECEIVED, Order::STATUS_IN_PROCESS])
            ->count();
        $ready = Order::query()
            ->where('branch_id', $branchId)
            ->where('status', Order::STATUS_READY)
            ->count();
        $unpaidCount = Order::query()
            ->where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->count();
        $recentOrders = Order::query()
            ->with('customer:id,name')
            ->where('branch_id', $branchId)
            ->orderByDesc('received_at')
            ->limit(5)
            ->get();
        $productionQueue = Order::query()
            ->with('customer:id,name')
            ->where('branch_id', $branchId)
            ->whereIn('status', [Order::STATUS_RECEIVED, Order::STATUS_IN_PROCESS])
            ->orderBy('estimated_completion_at')
            ->orderBy('received_at')
            ->limit(5)
            ->get();
        $cashSession = CashSession::query()
            ->where('branch_id', $branchId)
            ->where('kasir_id', $kasirId)
            ->where('status', CashSession::STATUS_OPEN)
            ->first();

        return compact(
            'ordersToday', 'revenueToday', 'inProcess', 'ready', 'unpaidCount',
            'recentOrders', 'productionQueue', 'cashSession',
        );
    }

    /**
     * @return array{totals: object, unpaidCount: int, byBranch: Collection, dailyTrend: Collection, byStatus: Collection, byPaymentMethod: Collection}
     */
    public function ownerSummary(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();
        $activeOrders = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->where('status', '!=', Order::STATUS_CANCELLED);
        $totals = (clone $activeOrders)
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue')
            ->selectRaw('COALESCE(AVG(total_amount), 0) as avg_order')
            ->first();
        $unpaidCount = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->count();
        $byBranch = Order::query()
            ->join('branches', 'branches.id', '=', 'orders.branch_id')
            ->whereBetween('orders.received_at', [$start, $end])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->select([
                'branches.id as branch_id',
                'branches.name as branch_name',
                'branches.code as branch_code',
            ])
            ->selectRaw('COUNT(orders.id) as order_count')
            ->selectRaw('COALESCE(SUM(orders.total_amount), 0) as revenue')
            ->selectRaw('COALESCE(AVG(orders.total_amount), 0) as avg_order')
            ->groupBy('branches.id', 'branches.name', 'branches.code')
            ->orderByDesc('revenue')
            ->get();
        $dailyTrend = (clone $activeOrders)
            ->select([])
            ->selectRaw('DATE(received_at) as date')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        $maxRevenue = (float) $dailyTrend->max('revenue');

        foreach ($dailyTrend as $row) {
            $row->percentage = $maxRevenue > 0 ? round((float) $row->revenue / $maxRevenue * 100, 1) : 0;
        }

        $byStatus = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $byPaymentMethod = Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [$start, $end])
            ->select([
                'payment_methods.name as method_name',
                'payment_methods.type as method_type',
            ])
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total')
            ->groupBy('payment_methods.name', 'payment_methods.type')
            ->orderByDesc('total')
            ->get();

        return compact('totals', 'unpaidCount', 'byBranch', 'dailyTrend', 'byStatus', 'byPaymentMethod');
    }
}

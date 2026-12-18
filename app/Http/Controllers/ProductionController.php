<?php

namespace App\Http\Controllers;

use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use App\Services\ItemStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ItemStatusService $statusService,
    ) {}

    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        $orders = Order::query()
            ->with(['customer', 'items.service.category'])
            ->where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q')->toString();
                $query->where(function ($query) use ($term): void {
                    $query->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', function ($query) use ($term): void {
                            $query->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%");
                        });
                });
            })
            ->orderBy('estimated_completion_at')
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        $board = array_fill_keys($this->statusService->stageOrder(), []);
        $stageLabels = ItemStatusService::LABELS;

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                if (! array_key_exists($item->status, $board)) {
                    $board[$item->status] = [];
                    $stageLabels[$item->status] = $this->statusService->stageLabel($item->status);
                }

                $board[$item->status][] = ['order' => $order, 'item' => $item];
            }
        }

        return view('production.index', [
            'board' => $board,
            'stageLabels' => $stageLabels,
            'activeBranch' => $this->branchContext->branch(),
        ]);
    }

    public function show(Order $order): View
    {
        $this->guardOrderAccess($order);
        $order->load(['customer', 'items.service.category']);

        $histories = ItemStatusHistory::query()
            ->whereIn('order_item_id', $order->items->modelKeys())
            ->with('changedBy')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('order_item_id');

        $itemStages = [];
        $itemNext = [];
        $itemPrevious = [];

        foreach ($order->items as $item) {
            $itemStages[$item->id] = $this->statusService->stagesFor($item);
            $itemNext[$item->id] = $this->statusService->nextStage($item);
            $itemPrevious[$item->id] = $this->statusService->previousStage($item);
        }

        return view('production.show', [
            'order' => $order,
            'histories' => $histories,
            'itemStages' => $itemStages,
            'itemNext' => $itemNext,
            'itemPrev' => $itemPrevious,
            'stageLabels' => ItemStatusService::LABELS,
        ]);
    }

    public function advance(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->guardOrderAccess($order);
        $this->authorizeProductionAction();
        $this->ensureItemBelongsToOrder($item, $order);
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        $item->refresh();
        $next = $this->statusService->nextStage($item);

        if (! $next) {
            return back()->with('error', 'Item sudah di tahap akhir.');
        }

        try {
            $this->statusService->transition($item, $next, $request->input('note'));
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Status item dipindah ke '.$this->statusService->stageLabel($next).'.');
    }

    public function regress(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->guardOrderAccess($order);
        $this->authorizeProductionAction();
        $this->ensureItemBelongsToOrder($item, $order);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Catatan wajib saat memundurkan status.',
        ]);

        $item->refresh();
        $previous = $this->statusService->previousStage($item);

        if (! $previous) {
            return back()->with('error', 'Item sudah di tahap awal.');
        }

        try {
            $this->statusService->transition($item, $previous, $data['note']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Status item dimundurkan ke '.$this->statusService->stageLabel($previous).'.');
    }

    public function handover(Order $order): RedirectResponse
    {
        $this->guardOrderAccess($order);
        $this->authorizeProductionAction();

        $handoverResult = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== Order::STATUS_READY
                || ! $lockedOrder->items()->exists()
                || $lockedOrder->items()->where('status', '!=', OrderItem::STATUS_READY)->exists()) {
                return 'not_ready';
            }

            if (! $lockedOrder->isFullyPaid()) {
                return 'unpaid';
            }

            $lockedOrder->update([
                'status' => Order::STATUS_COMPLETED,
                'completed_at' => now(),
                'picked_up_at' => now(),
            ]);

            return 'completed';
        }, attempts: 3);

        if ($handoverResult === 'unpaid') {
            return back()->with('error', 'Order belum lunas. Catat pelunasan terlebih dahulu.');
        }

        if ($handoverResult !== 'completed') {
            return back()->with('error', 'Semua item harus siap sebelum order diserahkan.');
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order telah diserahkan ke pelanggan.');
    }

    private function guardOrderAccess(Order $order): void
    {
        abort_unless($this->branchContext->userCanAccess($order->branch_id), 403, 'Anda tidak memiliki akses ke order ini.');
    }

    private function ensureItemBelongsToOrder(OrderItem $item, Order $order): void
    {
        abort_unless($item->order_id === $order->id, 404);
    }

    private function authorizeProductionAction(): void
    {
        $role = auth()->user()->role?->name;
        abort_unless(
            in_array($role, ['owner', 'admin_cabang', 'kasir', 'operator'], true),
            403,
            'Anda tidak berwenang mengubah status produksi.',
        );
    }
}

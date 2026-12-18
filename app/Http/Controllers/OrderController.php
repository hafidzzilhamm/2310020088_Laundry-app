<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Services\BranchContext;
use App\Services\ItemStatusService;
use App\Services\OrderNumberGenerator;
use App\Services\PricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ItemStatusService $itemStatusService,
        private PricingService $pricing,
        private OrderNumberGenerator $numberGenerator,
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Order::statusLabels()))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $query = Order::query()->with('customer');

        if (auth()->user()->isOwner()) {
            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->integer('branch_id'));
            }
        } else {
            $query->where('branch_id', $this->branchContext->id());
        }

        $query
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = $request->string('q')->toString();
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', function (Builder $query) use ($term): void {
                            $query->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%");
                        });
                });
            })
            ->when($request->filled('status'), fn (Builder $query): Builder => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('from'), fn (Builder $query): Builder => $query->whereDate('received_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn (Builder $query): Builder => $query->whereDate('received_at', '<=', $request->date('to')));

        return view('orders.index', [
            'orders' => $query->orderByDesc('received_at')->paginate(20)->withQueryString(),
            'statusLabels' => Order::statusLabels(),
            'branches' => auth()->user()->isOwner() ? Branch::query()->orderBy('name')->get() : collect(),
        ]);
    }

    public function create(): View
    {
        $branchId = $this->branchContext->id();
        abort_if(! $branchId, 400, 'Cabang aktif tidak ditemukan.');

        $services = Service::query()
            ->with('category')
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query): Builder => $query->where('is_active', true))
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'code' => $service->code,
                'name' => $service->name,
                'unit' => $service->unit,
                'category' => $service->category->name,
                'minimum_quantity' => (float) $service->minimum_quantity,
                'quantity_step' => (float) $service->quantity_step,
                'price' => $this->pricing->priceFor($branchId, $service->id),
            ]);

        return view('orders.create', [
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'services' => $services,
            'defaultEstimate' => now()->addHours(48)->format('Y-m-d\TH:i'),
            'activeBranch' => $this->branchContext->branch(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        abort_if(! $branchId, 400, 'Cabang aktif tidak ditemukan.');

        $validated = $request->validated();
        $customer = Customer::query()->where('is_active', true)->findOrFail($validated['customer_id']);

        $order = DB::transaction(function () use ($validated, $branchId, $customer): Order {
            $orderNumber = $this->numberGenerator->generate($branchId);
            $serviceIds = collect($validated['items'])->pluck('service_id')->unique()->values();
            $services = Service::query()->with('category')->whereIn('id', $serviceIds)->get()->keyBy('id');
            $subtotal = 0;
            $maxHours = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $index => $row) {
                $service = $services->get((int) $row['service_id']);

                if (! $service || ! $service->is_active || ! $service->category?->is_active) {
                    abort(422, 'Layanan pada item #'.($index + 1).' tidak tersedia.');
                }

                $quantityMilli = $this->toMilli($row['quantity']);
                $minimumMilli = $this->toMilli($service->minimum_quantity);
                $stepMilli = $this->toMilli($service->quantity_step);

                if ($quantityMilli < $minimumMilli) {
                    abort(422, sprintf(
                        'Minimum untuk "%s" adalah %s %s.',
                        $service->name,
                        $this->formatMilli($minimumMilli),
                        $service->unit,
                    ));
                }

                if ($stepMilli > 0 && $quantityMilli % $stepMilli !== 0) {
                    abort(422, sprintf(
                        'Jumlah "%s" harus kelipatan %s %s.',
                        $service->name,
                        $this->formatMilli($stepMilli),
                        $service->unit,
                    ));
                }

                $unitPrice = $this->pricing->priceFor($branchId, $service->id);
                $lineSubtotal = (int) round($unitPrice * $quantityMilli / 1000);
                $subtotal += $lineSubtotal;
                $maxHours = max($maxHours, (int) $service->estimated_hours);

                $preparedItems[] = [
                    'service_id' => $service->id,
                    'service_name_snapshot' => $service->name,
                    'unit_snapshot' => $service->unit,
                    'quantity' => $this->formatMilli($quantityMilli),
                    'unit_price' => $unitPrice,
                    'discount_amount' => 0,
                    'additional_fee' => 0,
                    'subtotal' => $lineSubtotal,
                    'status' => OrderItem::STATUS_RECEIVED,
                    'item_notes' => $row['item_notes'] ?? null,
                ];
            }

            $estimated = $validated['estimated_completion_at'] ?? now()->addHours($maxHours ?: 48);

            $order = Order::query()->create([
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'order_number' => $orderNumber,
                'received_at' => now(),
                'estimated_completion_at' => $estimated,
                'status' => Order::STATUS_RECEIVED,
                'payment_status' => Order::PAYMENT_UNPAID,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'additional_fee' => 0,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $order->items()->createMany($preparedItems);

            return $order;
        }, attempts: 3);

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order '.$order->order_number.' berhasil dibuat.');
    }

    public function show(Order $order): View
    {
        $this->guardOrderAccess($order);
        $order->load([
            'customer', 'items.service.category', 'createdBy', 'branch',
            'payments.paymentMethod', 'payments.receivedBy',
        ]);
        $itemProgress = [];

        foreach ($order->items as $item) {
            $stages = $this->itemStatusService->stagesFor($item);
            $itemProgress[$item->id] = [
                'stages' => $stages,
                'current_index' => array_search($item->status, $stages, true),
            ];
        }

        return view('orders.show', compact('order', 'itemProgress'));
    }

    public function print(Order $order): View
    {
        $this->guardOrderAccess($order);
        $order->load(['customer', 'items', 'createdBy', 'branch']);

        return view('orders.print', compact('order'));
    }

    private function guardOrderAccess(Order $order): void
    {
        abort_unless($this->branchContext->userCanAccess($order->branch_id), 403, 'Anda tidak memiliki akses ke order ini.');
    }

    private function toMilli(int|float|string $quantity): int
    {
        return (int) str_replace('.', '', number_format((float) $quantity, 3, '.', ''));
    }

    private function formatMilli(int $quantityMilli): string
    {
        return intdiv($quantityMilli, 1000).'.'.str_pad((string) ($quantityMilli % 1000), 3, '0', STR_PAD_LEFT);
    }
}

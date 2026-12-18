<?php

namespace App\Services;

use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItemStatusService
{
    public const LABELS = [
        OrderItem::STATUS_RECEIVED => 'Diterima',
        OrderItem::STATUS_ITEM_CHECK => 'Cek item',
        OrderItem::STATUS_WASHING => 'Dicuci',
        OrderItem::STATUS_DRYING => 'Dikeringkan',
        OrderItem::STATUS_IRONING => 'Disetrika',
        OrderItem::STATUS_FINISHING => 'Finishing',
        OrderItem::STATUS_PACKING => 'Packing',
        OrderItem::STATUS_QUALITY_CHECK => 'QC',
        OrderItem::STATUS_READY => 'Siap diambil',
    ];

    /**
     * @return array<int, string>
     */
    public function stagesFor(OrderItem $item): array
    {
        $item->loadMissing('service.category');
        $stages = $item->service?->category?->production_stages;

        if (is_array($stages) && $stages !== []) {
            return $stages;
        }

        return [OrderItem::STATUS_RECEIVED, OrderItem::STATUS_QUALITY_CHECK, OrderItem::STATUS_READY];
    }

    public function stageLabel(string $code): string
    {
        return self::LABELS[$code] ?? $code;
    }

    /**
     * @param  array<int, string>  $codes
     * @return array<int, string>
     */
    public function stageLabels(array $codes): array
    {
        return array_map(fn (string $code): string => $this->stageLabel($code), $codes);
    }

    public function nextStage(OrderItem $item): ?string
    {
        $stages = $this->stagesFor($item);
        $index = array_search($item->status, $stages, true);

        return $index !== false ? ($stages[$index + 1] ?? null) : null;
    }

    public function previousStage(OrderItem $item): ?string
    {
        $stages = $this->stagesFor($item);
        $index = array_search($item->status, $stages, true);

        return $index !== false && $index > 0 ? $stages[$index - 1] : null;
    }

    public function canTransition(OrderItem $item, string $to): bool
    {
        $stages = $this->stagesFor($item);
        $fromIndex = array_search($item->status, $stages, true);
        $toIndex = array_search($to, $stages, true);

        if ($toIndex === false) {
            return false;
        }

        if ($fromIndex === false) {
            return $toIndex === 0;
        }

        return abs($toIndex - $fromIndex) === 1;
    }

    public function transition(OrderItem $item, string $to, ?string $note = null, ?int $userId = null): void
    {
        DB::transaction(function () use ($item, $to, $note, $userId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($item->order_id);
            $lockedItem = OrderItem::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->findOrFail($item->id);

            if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status item tidak dapat diubah setelah order ditutup.',
                ]);
            }

            if (! $this->canTransition($lockedItem, $to)) {
                throw ValidationException::withMessages([
                    'status' => 'Transisi status tidak valid: '.$this->stageLabel($lockedItem->status).' → '.$this->stageLabel($to),
                ]);
            }

            $stages = $this->stagesFor($lockedItem);
            $fromIndex = array_search($lockedItem->status, $stages, true);
            $toIndex = array_search($to, $stages, true);

            if ($fromIndex !== false && $toIndex < $fromIndex && blank($note)) {
                throw ValidationException::withMessages([
                    'note' => 'Catatan wajib saat memundurkan status.',
                ]);
            }

            $changedBy = $userId ?? Auth::id();
            if (! $changedBy) {
                throw ValidationException::withMessages([
                    'status' => 'Pengguna yang mengubah status tidak ditemukan.',
                ]);
            }

            $from = $lockedItem->status;
            $lockedItem->update(['status' => $to]);

            ItemStatusHistory::query()->create([
                'order_item_id' => $lockedItem->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $changedBy,
            ]);

            $this->refreshOrderStatus($order);
        }, attempts: 3);
    }

    public function refreshOrderStatus(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($lockedOrder->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
                return;
            }

            $statuses = $lockedOrder->items()->pluck('status');
            if ($statuses->isEmpty()) {
                return;
            }

            $allReady = $statuses->every(fn (string $status): bool => $status === OrderItem::STATUS_READY);
            $newStatus = $allReady ? Order::STATUS_READY : Order::STATUS_IN_PROCESS;

            if ($lockedOrder->status !== $newStatus) {
                $lockedOrder->update(['status' => $newStatus]);
            }
        }, attempts: 3);
    }

    /**
     * @return array<int, string>
     */
    public function stageOrder(): array
    {
        return array_keys(self::LABELS);
    }
}

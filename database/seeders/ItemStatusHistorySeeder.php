<?php

namespace Database\Seeders;

use App\Models\ItemStatusHistory;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class ItemStatusHistorySeeder extends Seeder
{
    public function run(): void
    {
        OrderItem::query()
            ->with('order')
            ->where('status', OrderItem::STATUS_RECEIVED)
            ->whereDoesntHave('statusHistories')
            ->chunkById(100, function (Collection $items): void {
                foreach ($items as $item) {
                    ItemStatusHistory::query()->create([
                        'order_item_id' => $item->id,
                        'from_status' => null,
                        'to_status' => $item->status,
                        'note' => 'Status saat awal alur produksi.',
                        'changed_by' => $item->order->created_by,
                        'created_at' => $item->order->received_at,
                    ]);
                }
            });
    }
}

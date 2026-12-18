<?php

namespace App\Models;

use Database\Factories\ItemStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemStatusHistory extends Model
{
    /** @use HasFactory<ItemStatusHistoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'order_item_id', 'from_status', 'to_status', 'note', 'changed_by', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

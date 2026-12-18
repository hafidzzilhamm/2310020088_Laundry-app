<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_RECEIVED = 'received';

    public const STATUS_IN_PROCESS = 'in_process';

    public const STATUS_READY = 'ready';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PARTIAL = 'partial';

    public const PAYMENT_PAID = 'paid';

    protected $fillable = [
        'branch_id', 'customer_id', 'order_number', 'received_at',
        'estimated_completion_at', 'completed_at', 'picked_up_at', 'status',
        'payment_status', 'subtotal', 'discount_amount', 'additional_fee',
        'tax_amount', 'total_amount', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'estimated_completion_at' => 'datetime',
            'completed_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'additional_fee' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paidAmount(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments
                ->where('status', Payment::STATUS_SUCCESS)
                ->sum('amount');
        }

        return (int) $this->payments()
            ->where('status', Payment::STATUS_SUCCESS)
            ->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, (int) $this->total_amount - $this->paidAmount());
    }

    public function isFullyPaid(): bool
    {
        return $this->paidAmount() >= (int) $this->total_amount;
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_RECEIVED => 'Diterima',
            self::STATUS_IN_PROCESS => 'Diproses',
            self::STATUS_READY => 'Siap Diambil',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }
}

<?php

namespace App\Models;

use Database\Factories\PaymentSequenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSequence extends Model
{
    /** @use HasFactory<PaymentSequenceFactory> */
    use HasFactory;

    protected $fillable = ['branch_id', 'period', 'last_number'];

    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}

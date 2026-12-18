<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PaymentSequence;

class PaymentNumberGenerator
{
    public function generate(int $branchId): string
    {
        $branch = Branch::query()->lockForUpdate()->findOrFail($branchId);
        $period = now()->format('Ymd');
        $timestamp = now();

        PaymentSequence::query()->insertOrIgnore([
            'branch_id' => $branchId,
            'period' => $period,
            'last_number' => 0,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $sequence = PaymentSequence::query()
            ->where('branch_id', $branchId)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->increment('last_number');

        return sprintf('PAY-%s-%s-%06d', $branch->code, $period, $sequence->fresh()->last_number);
    }
}

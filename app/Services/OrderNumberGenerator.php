<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\OrderSequence;

class OrderNumberGenerator
{
    public function generate(int $branchId): string
    {
        $branch = Branch::query()->findOrFail($branchId);
        $period = now()->format('Ymd');

        OrderSequence::query()->firstOrCreate(
            ['branch_id' => $branchId, 'period' => $period],
            ['last_number' => 0],
        );

        $sequence = OrderSequence::query()
            ->where('branch_id', $branchId)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->increment('last_number');

        return sprintf('LDR-%s-%s-%06d', $branch->code, $period, $sequence->last_number);
    }
}

<?php

namespace App\Services;

use App\Models\BranchServicePrice;
use App\Models\Service;
use Carbon\CarbonInterface;

class PricingService
{
    public function priceFor(int $branchId, int $serviceId, ?CarbonInterface $at = null): int
    {
        $at ??= now();

        $branchPrice = BranchServicePrice::query()
            ->where('branch_id', $branchId)
            ->where('service_id', $serviceId)
            ->where('effective_from', '<=', $at)
            ->where(function ($query) use ($at): void {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $at);
            })
            ->latest('effective_from')
            ->value('price');

        return $branchPrice === null
            ? (int) Service::query()->whereKey($serviceId)->value('base_price')
            : (int) $branchPrice;
    }
}

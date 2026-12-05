<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BranchServicePriceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = Branch::query()->where('code', 'SMD')->first();
        if ($branch === null) {
            return;
        }

        $effectiveFrom = now()->startOfYear();
        foreach ([['KIL-CS', 8800], ['SPT-DC', 40000]] as [$code, $price]) {
            $serviceId = Service::query()->where('code', $code)->value('id');
            if ($serviceId === null) {
                continue;
            }

            BranchServicePrice::updateOrCreate(
                ['branch_id' => $branch->id, 'service_id' => $serviceId, 'effective_from' => $effectiveFrom],
                ['price' => $price, 'effective_until' => null],
            );
        }
    }
}

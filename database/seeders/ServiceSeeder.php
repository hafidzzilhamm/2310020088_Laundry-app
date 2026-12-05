<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryIds = ServiceCategory::query()->pluck('id', 'name');
        $rows = [
            ['category' => 'Kiloan', 'code' => 'KIL-CS', 'name' => 'Cuci Setrika Kiloan', 'unit' => 'kg', 'base_price' => 8000, 'minimum_quantity' => 2, 'quantity_step' => 0.1, 'estimated_hours' => 48],
            ['category' => 'Kiloan', 'code' => 'KIL-CK', 'name' => 'Cuci Kering Kiloan', 'unit' => 'kg', 'base_price' => 6000, 'minimum_quantity' => 2, 'quantity_step' => 0.1, 'estimated_hours' => 48],
            ['category' => 'Kiloan', 'code' => 'KIL-SJ', 'name' => 'Setrika Saja', 'unit' => 'kg', 'base_price' => 5000, 'minimum_quantity' => 1, 'quantity_step' => 0.1, 'estimated_hours' => 24],
            ['category' => 'Satuan', 'code' => 'STN-KMJ', 'name' => 'Kemeja', 'unit' => 'pcs', 'base_price' => 15000, 'minimum_quantity' => 1, 'quantity_step' => 1, 'estimated_hours' => 48],
            ['category' => 'Satuan', 'code' => 'STN-JAS', 'name' => 'Jas', 'unit' => 'pcs', 'base_price' => 35000, 'minimum_quantity' => 1, 'quantity_step' => 1, 'estimated_hours' => 72],
            ['category' => 'Satuan', 'code' => 'STN-BDC', 'name' => 'Bed Cover', 'unit' => 'pcs', 'base_price' => 25000, 'minimum_quantity' => 1, 'quantity_step' => 1, 'estimated_hours' => 48],
            ['category' => 'Sepatu', 'code' => 'SPT-DC', 'name' => 'Deep Clean Sepatu', 'unit' => 'pasang', 'base_price' => 35000, 'minimum_quantity' => 1, 'quantity_step' => 1, 'estimated_hours' => 72],
            ['category' => 'Sepatu', 'code' => 'SPT-RP', 'name' => 'Repaint Sepatu', 'unit' => 'pasang', 'base_price' => 75000, 'minimum_quantity' => 1, 'quantity_step' => 1, 'estimated_hours' => 96],
            ['category' => 'Karpet', 'code' => 'KRP-CU', 'name' => 'Cuci Karpet', 'unit' => 'm2', 'base_price' => 15000, 'minimum_quantity' => 1, 'quantity_step' => 0.5, 'estimated_hours' => 96],
        ];

        foreach ($rows as $row) {
            $categoryId = $categoryIds->get($row['category']);
            if ($categoryId === null) {
                continue;
            }

            unset($row['category']);
            $row['category_id'] = $categoryId;
            Service::updateOrCreate(['code' => $row['code']], $row + ['is_active' => true]);
        }
    }
}

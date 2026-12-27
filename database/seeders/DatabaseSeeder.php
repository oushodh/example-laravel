<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        foreach ([
            ['1001', 'Napa tablets', '01a1ba6f-f4d6-7143-ac84-9376f520eef8', 1.20, 400],
            ['1007', 'Seclo capsules', '01a1ba6f-f71d-74e9-9b5d-7078fe508a55', 7, 120],
            ['1008', 'Ace tablets', '01a1ba6f-f258-7524-8967-572db5b736fc', 1, 0],
            ['1011', 'Maxpro tablets', '01a1ba6f-f482-76e9-9ee6-8d884e8d77a5', 7, 90],
        ] as [$sku, $label, $uuid, $price, $stock]) {
            Product::create(['sku' => $sku, 'label' => $label, 'oushodh_uuid' => $uuid, 'price' => $price, 'stock' => $stock]);
        }
    }
}

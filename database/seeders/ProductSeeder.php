<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::create(['name' => 'Produto A', 'amount' => 10000]); // R$ 100,00
        Product::create(['name' => 'Produto B', 'amount' => 2500]);  // R$ 25,00
        Product::create(['name' => 'Produto C', 'amount' => 5000]);  // R$ 50,00
    }
}

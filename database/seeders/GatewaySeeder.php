<?php

namespace Database\Seeders;

use App\Models\Gateway;
use Illuminate\Database\Seeder;

class GatewaySeeder extends Seeder
{
    public function run(): void
    {
        Gateway::create([
            'name' => 'Gateway 1',
            'is_active' => true,
            'priority' => 1,
        ]);
        Gateway::create([
            'name' => 'Gateway 2',
            'is_active' => true,
            'priority' => 2,
        ]);
    }
}

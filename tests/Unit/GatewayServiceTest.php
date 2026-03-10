<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Gateway;
use App\Models\Product;
use App\Services\GatewayAdapterFactory;
use App\Services\GatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GatewayServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\GatewaySeeder::class);
        $this->seed(\Database\Seeders\ProductSeeder::class);
    }

    public function test_charge_uses_gateways_in_priority_order(): void
    {
        Http::fake([
            '*' => Http::response(['id' => 'external-1'], 201),
        ]);

        $factory = app(GatewayAdapterFactory::class);
        $service = new GatewayService($factory);

        $client = Client::create(['name' => 'Test', 'email' => 'test@test.com']);
        $result = $service->charge($client, [
            'amount' => 1000,
            'name' => 'Test',
            'email' => 'test@test.com',
            'cardNumber' => '5569000000006063',
            'cvv' => '010',
        ], []);

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['transaction']);
        $this->assertSame(1, $result['transaction']->gateway_id);
    }

    public function test_charge_calculates_amount_from_products(): void
    {
        Http::fake(['*' => Http::response(['id' => 'ext-2'], 201)]);

        $factory = app(GatewayAdapterFactory::class);
        $service = new GatewayService($factory);
        $client = Client::create(['name' => 'Test', 'email' => 'test2@test.com']);
        $product = Product::first();

        $items = [['product_id' => $product->id, 'quantity' => 3]];
        $amount = $product->amount * 3;
        $result = $service->charge($client, [
            'amount' => $amount,
            'name' => 'Test',
            'email' => 'test2@test.com',
            'cardNumber' => '5569000000006063',
            'cvv' => '010',
        ], $items);

        $this->assertTrue($result['success']);
        $this->assertSame($amount, $result['transaction']->amount);
        $this->assertSame(1, $result['transaction']->products->count());
        $this->assertSame(3, (int) $result['transaction']->products->first()->pivot->quantity);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Gateway;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\GatewaySeeder::class);
        $this->seed(\Database\Seeders\ProductSeeder::class);
    }

    public function test_purchase_level1_with_amount_succeeds_when_gateway_responds_ok(): void
    {
        Http::fake([
            '*' => Http::response(['id' => 'ext-gateway-1'], 201),
        ]);

        $response = $this->postJson('/api/purchase', [
            'amount' => 10000,
            'name' => 'Cliente Teste',
            'email' => 'cliente@test.com',
            'card_number' => '5569000000006063',
            'cvv' => '010',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Pagamento realizado com sucesso.')
            ->assertJsonStructure(['transaction' => ['id', 'client_id', 'amount', 'status', 'external_id']]);

        $this->assertDatabaseHas('clients', ['email' => 'cliente@test.com']);
        $this->assertDatabaseHas('transactions', [
            'amount' => 10000,
            'status' => Transaction::STATUS_PAID,
            'external_id' => 'ext-gateway-1',
        ]);
    }

    public function test_purchase_level2_with_products_calculates_amount_and_succeeds(): void
    {
        Http::fake([
            '*' => Http::response(['id' => 'ext-gw2'], 201),
        ]);

        $product = Product::first();

        $response = $this->postJson('/api/purchase', [
            'name' => 'Comprador',
            'email' => 'comprador@test.com',
            'card_number' => '5569000000006063',
            'cvv' => '010',
            'products' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $expectedAmount = $product->amount * 2;
        $response->assertStatus(201)
            ->assertJsonPath('transaction.amount', $expectedAmount);

        $transaction = Transaction::latest()->first();
        $this->assertNotNull($transaction);
        $this->assertSame($expectedAmount, (int) $transaction->amount);
        $this->assertSame(1, $transaction->products->count());
        $this->assertSame(2, (int) $transaction->products->first()->pivot->quantity);
    }

    public function test_purchase_fails_when_all_gateways_fail(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'Card declined'], 400),
        ]);

        $response = $this->postJson('/api/purchase', [
            'amount' => 10000,
            'name' => 'Cliente',
            'email' => 'cliente@test.com',
            'card_number' => '5569000000006063',
            'cvv' => '010',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Não foi possível processar o pagamento. Tente novamente.');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_purchase_validation_requires_amount_or_products(): void
    {
        $response = $this->postJson('/api/purchase', [
            'name' => 'Cliente',
            'email' => 'cliente@test.com',
            'card_number' => '5569000000006063',
            'cvv' => '010',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_purchase_validation_rejects_both_amount_and_products(): void
    {
        $product = Product::first();
        $response = $this->postJson('/api/purchase', [
            'amount' => 1000,
            'name' => 'Cliente',
            'email' => 'cliente@test.com',
            'card_number' => '5569000000006063',
            'cvv' => '010',
            'products' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }
}

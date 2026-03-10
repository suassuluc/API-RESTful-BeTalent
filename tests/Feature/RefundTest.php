<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Gateway;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\GatewaySeeder::class);
        $this->seed(\Database\Seeders\ProductSeeder::class);
    }

    public function test_refund_success_updates_status(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        $client = Client::factory()->create();
        $gateway = Gateway::first();
        $transaction = Transaction::create([
            'client_id' => $client->id,
            'gateway_id' => $gateway->id,
            'external_id' => 'ext-123',
            'status' => Transaction::STATUS_PAID,
            'amount' => 5000,
            'card_last_numbers' => '6063',
        ]);

        $user = User::factory()->create(['role' => User::ROLE_FINANCE]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/transactions/{$transaction->id}/refund");

        $response->assertOk()
            ->assertJsonPath('message', 'Reembolso realizado com sucesso.');

        $transaction->refresh();
        $this->assertSame(Transaction::STATUS_REFUNDED, $transaction->status);
    }

    public function test_refund_requires_finance_or_admin_role(): void
    {
        $client = Client::factory()->create();
        $gateway = Gateway::first();
        $transaction = Transaction::create([
            'client_id' => $client->id,
            'gateway_id' => $gateway->id,
            'external_id' => 'ext-123',
            'status' => Transaction::STATUS_PAID,
            'amount' => 5000,
            'card_last_numbers' => '6063',
        ]);

        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/transactions/{$transaction->id}/refund");

        $response->assertStatus(403);
    }
}

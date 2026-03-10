<?php

namespace Tests\Feature;

use App\Models\Gateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GatewayRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\GatewaySeeder::class);
        $this->seed(\Database\Seeders\ProductSeeder::class);
    }

    public function test_only_admin_can_activate_gateway(): void
    {
        $gateway = Gateway::first();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $token = $admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/gateways/{$gateway->id}/activate");

        $response->assertOk();
        $gateway->refresh();
        $this->assertTrue($gateway->is_active);
    }

    public function test_non_admin_cannot_activate_gateway(): void
    {
        $gateway = Gateway::first();
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/gateways/{$gateway->id}/activate");

        $response->assertStatus(403);
    }

    public function test_admin_can_update_gateway_priority(): void
    {
        $gateway = Gateway::first();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $token = $admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson("/api/gateways/{$gateway->id}/priority", ['priority' => 10]);

        $response->assertOk();
        $gateway->refresh();
        $this->assertSame(10, $gateway->priority);
    }
}

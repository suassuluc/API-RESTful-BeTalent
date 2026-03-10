<?php

namespace App\Adapters;

use App\Contracts\GatewayAdapterInterface;
use App\DTOs\GatewayChargeResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway1Adapter implements GatewayAdapterInterface
{
    public function __construct(
        private string $baseUrl,
        private ?string $authEmail = null,
        private ?string $authToken = null,
    ) {}

    public function charge(array $data): GatewayChargeResult
    {
        $headers = [];
        if ($this->authEmail && $this->authToken) {
            $bearer = $this->login();
            if ($bearer === null) {
                return GatewayChargeResult::failure('Falha na autenticação do gateway');
            }
            $headers['Authorization'] = 'Bearer ' . $bearer;
        }

        $response = Http::timeout(10)
            ->withHeaders($headers)
            ->post(rtrim($this->baseUrl, '/') . '/transactions', [
                'amount' => $data['amount'],
                'name' => $data['name'],
                'email' => $data['email'],
                'cardNumber' => $data['cardNumber'],
                'cvv' => $data['cvv'],
            ]);

        if ($response->successful()) {
            $body = $response->json();
            $externalId = $body['id'] ?? $body['transactionId'] ?? (string) $body['data']['id'] ?? null;
            if ($externalId !== null) {
                return GatewayChargeResult::success((string) $externalId);
            }
            return GatewayChargeResult::failure('Resposta do gateway sem identificador');
        }

        $message = $response->json('message') ?? $response->json('error') ?? $response->body();
        Log::debug('Gateway1 charge failed', ['status' => $response->status(), 'body' => $response->body()]);

        return GatewayChargeResult::failure(is_string($message) ? $message : 'Erro no gateway');
    }

    public function refund(string $externalId): GatewayChargeResult
    {
        $headers = [];
        if ($this->authEmail && $this->authToken) {
            $bearer = $this->login();
            if ($bearer === null) {
                return GatewayChargeResult::failure('Falha na autenticação do gateway');
            }
            $headers['Authorization'] = 'Bearer ' . $bearer;
        }

        $response = Http::timeout(10)
            ->withHeaders($headers)
            ->post(rtrim($this->baseUrl, '/') . '/transactions/' . $externalId . '/charge_back');

        if ($response->successful()) {
            return GatewayChargeResult::success($externalId);
        }

        $message = $response->json('message') ?? $response->json('error') ?? $response->body();

        return GatewayChargeResult::failure(is_string($message) ? $message : 'Erro no reembolso');
    }

    private function login(): ?string
    {
        $response = Http::timeout(5)->post(rtrim($this->baseUrl, '/') . '/login', [
            'email' => $this->authEmail,
            'token' => $this->authToken,
        ]);

        if ($response->successful()) {
            return $response->json('token') ?? $response->json('access_token');
        }

        return null;
    }
}

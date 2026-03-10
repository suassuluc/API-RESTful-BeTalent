<?php

namespace App\Adapters;

use App\Contracts\GatewayAdapterInterface;
use App\DTOs\GatewayChargeResult;
use Illuminate\Support\Facades\Http;

class Gateway2Adapter implements GatewayAdapterInterface
{
    public function __construct(
        private string $baseUrl,
        private ?string $authToken = null,
        private ?string $authSecret = null,
    ) {}

    public function charge(array $data): GatewayChargeResult
    {
        $headers = $this->authHeaders();

        $response = Http::timeout(10)
            ->withHeaders($headers)
            ->post(rtrim($this->baseUrl, '/') . '/transacoes', [
                'valor' => $data['amount'],
                'nome' => $data['name'],
                'email' => $data['email'],
                'numeroCartao' => $data['cardNumber'],
                'cvv' => $data['cvv'],
            ]);

        if ($response->successful()) {
            $body = $response->json();
            $externalId = $body['id'] ?? $body['transacaoId'] ?? (string) ($body['data']['id'] ?? null) ?? null;
            if ($externalId !== null) {
                return GatewayChargeResult::success((string) $externalId);
            }
            return GatewayChargeResult::failure('Resposta do gateway sem identificador');
        }

        $message = $response->json('message') ?? $response->json('mensagem') ?? $response->json('error') ?? $response->body();

        return GatewayChargeResult::failure(is_string($message) ? $message : 'Erro no gateway');
    }

    public function refund(string $externalId): GatewayChargeResult
    {
        $headers = $this->authHeaders();

        $response = Http::timeout(10)
            ->withHeaders($headers)
            ->post(rtrim($this->baseUrl, '/') . '/transacoes/reembolso', [
                'id' => $externalId,
            ]);

        if ($response->successful()) {
            return GatewayChargeResult::success($externalId);
        }

        $message = $response->json('message') ?? $response->json('mensagem') ?? $response->json('error') ?? $response->body();

        return GatewayChargeResult::failure(is_string($message) ? $message : 'Erro no reembolso');
    }

    private function authHeaders(): array
    {
        $headers = [];
        if ($this->authToken && $this->authSecret) {
            $headers['Gateway-Auth-Token'] = $this->authToken;
            $headers['Gateway-Auth-Secret'] = $this->authSecret;
        }

        return $headers;
    }
}

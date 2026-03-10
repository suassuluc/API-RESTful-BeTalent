<?php

namespace App\Contracts;

use App\DTOs\GatewayChargeResult;

interface GatewayAdapterInterface
{
    /**
     * Realiza a cobrança no gateway.
     *
     * @param  array{amount: int, name: string, email: string, cardNumber: string, cvv: string}  $data
     */
    public function charge(array $data): GatewayChargeResult;

    /**
     * Realiza o reembolso de uma transação no gateway.
     */
    public function refund(string $externalId): GatewayChargeResult;
}

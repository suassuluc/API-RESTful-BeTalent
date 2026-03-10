<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Gateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class GatewayService
{
    public function __construct(
        private GatewayAdapterFactory $adapterFactory
    ) {}

    /**
     * Tenta cobrar nos gateways por ordem de prioridade. Persiste a transação no primeiro sucesso.
     *
     * @param  array{amount: int, name: string, email: string, cardNumber: string, cvv: string}  $chargeData
     * @param  array<int, array{product_id: int, quantity: int}>  $items  Para nível 2 (opcional)
     * @return array{success: bool, transaction: ?Transaction, error: ?string}
     */
    public function charge(Client $client, array $chargeData, array $items = []): array
    {
        $gateways = Gateway::active()->orderBy('priority')->get();
        $cardLastNumbers = substr($chargeData['cardNumber'], -4);

        foreach ($gateways as $gateway) {
            $adapter = $this->adapterFactory->forGateway($gateway);
            if ($adapter === null) {
                continue;
            }

            $result = $adapter->charge($chargeData);

            if ($result->success) {
                $transaction = DB::transaction(function () use ($client, $gateway, $result, $chargeData, $cardLastNumbers, $items) {
                    $transaction = Transaction::create([
                        'client_id' => $client->id,
                        'gateway_id' => $gateway->id,
                        'external_id' => $result->externalId,
                        'status' => Transaction::STATUS_PAID,
                        'amount' => $chargeData['amount'],
                        'card_last_numbers' => $cardLastNumbers,
                    ]);

                    foreach ($items as $item) {
                        $transaction->products()->attach($item['product_id'], ['quantity' => $item['quantity']]);
                    }

                    return $transaction;
                });

                return ['success' => true, 'transaction' => $transaction->load(['client', 'gateway', 'products']), 'error' => null];
            }
        }

        return ['success' => false, 'transaction' => null, 'error' => 'Não foi possível processar o pagamento. Tente novamente.'];
    }

    /**
     * Realiza reembolso no gateway da transação e atualiza o status.
     */
    public function refund(Transaction $transaction): array
    {
        if ($transaction->status === Transaction::STATUS_REFUNDED) {
            return ['success' => false, 'error' => 'Transação já foi reembolsada.'];
        }

        if ($transaction->external_id === null) {
            return ['success' => false, 'error' => 'Transação sem identificador externo.'];
        }

        $gateway = $transaction->gateway;
        if ($gateway === null) {
            return ['success' => false, 'error' => 'Gateway não encontrado para esta transação.'];
        }

        $adapter = $this->adapterFactory->forGateway($gateway);
        if ($adapter === null) {
            return ['success' => false, 'error' => 'Gateway não disponível para reembolso.'];
        }

        $result = $adapter->refund($transaction->external_id);

        if ($result->success) {
            $transaction->update(['status' => Transaction::STATUS_REFUNDED]);

            return ['success' => true, 'error' => null];
        }

        return ['success' => false, 'error' => $result->errorMessage ?? 'Falha no reembolso.'];
    }
}

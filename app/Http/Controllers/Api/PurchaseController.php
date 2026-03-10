<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseRequest;
use App\Models\Client;
use App\Models\Product;
use App\Services\GatewayService;
use Illuminate\Http\JsonResponse;

class PurchaseController extends Controller
{
    public function __construct(
        private GatewayService $gatewayService
    ) {}

    public function store(PurchaseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $client = Client::firstOrCreate(
            ['email' => $validated['email']],
            ['name' => $validated['name']]
        );
        if ($client->name !== $validated['name']) {
            $client->update(['name' => $validated['name']]);
        }

        $amount = null;
        $items = [];

        if (isset($validated['amount']) && $validated['amount'] > 0) {
            $amount = (int) $validated['amount'];
        } else {
            foreach ($validated['products'] ?? [] as $row) {
                $product = Product::find($row['product_id']);
                if ($product) {
                    $items[] = ['product_id' => $product->id, 'quantity' => (int) $row['quantity']];
                    $amount = ($amount ?? 0) + $product->amount * (int) $row['quantity'];
                }
            }
            if ($amount === null || $amount < 1) {
                return response()->json(['message' => 'Lista de produtos inválida ou valor zero.'], 422);
            }
        }

        $chargeData = [
            'amount' => $amount,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'cardNumber' => $validated['card_number'],
            'cvv' => $validated['cvv'],
        ];

        $result = $this->gatewayService->charge($client, $chargeData, $items);

        if ($result['success']) {
            return response()->json([
                'message' => 'Pagamento realizado com sucesso.',
                'transaction' => $result['transaction'],
            ], 201);
        }

        return response()->json(['message' => $result['error']], 422);
    }
}

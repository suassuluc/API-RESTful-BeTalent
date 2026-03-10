<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\GatewayService;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function __construct(
        private GatewayService $gatewayService
    ) {}

    public function index(): JsonResponse
    {
        $transactions = Transaction::with(['client', 'gateway', 'products'])->orderByDesc('created_at')->get();

        return response()->json(['data' => $transactions]);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $transaction->load(['client', 'gateway', 'products']);

        return response()->json(['data' => $transaction]);
    }

    public function refund(Transaction $transaction): JsonResponse
    {
        $result = $this->gatewayService->refund($transaction);

        if ($result['success']) {
            return response()->json(['message' => 'Reembolso realizado com sucesso.']);
        }

        return response()->json(['message' => $result['error']], 422);
    }
}

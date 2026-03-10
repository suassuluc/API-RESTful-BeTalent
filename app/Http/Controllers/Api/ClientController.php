<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function index(): JsonResponse
    {
        $clients = Client::withCount('transactions')->get();

        return response()->json(['data' => $clients]);
    }

    public function show(Client $client): JsonResponse
    {
        $client->load('transactions.gateway', 'transactions.products');

        return response()->json(['data' => $client]);
    }
}

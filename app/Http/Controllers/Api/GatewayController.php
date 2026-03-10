<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGatewayPriorityRequest;
use App\Models\Gateway;
use Illuminate\Http\JsonResponse;

class GatewayController extends Controller
{
    public function index(): JsonResponse
    {
        $gateways = Gateway::orderBy('priority')->get();

        return response()->json(['data' => $gateways]);
    }

    public function show(Gateway $gateway): JsonResponse
    {
        return response()->json(['data' => $gateway]);
    }

    public function activate(Gateway $gateway): JsonResponse
    {
        $gateway->update(['is_active' => true]);

        return response()->json(['message' => 'Gateway ativado.', 'data' => $gateway]);
    }

    public function deactivate(Gateway $gateway): JsonResponse
    {
        $gateway->update(['is_active' => false]);

        return response()->json(['message' => 'Gateway desativado.', 'data' => $gateway]);
    }

    public function updatePriority(UpdateGatewayPriorityRequest $request, Gateway $gateway): JsonResponse
    {
        $gateway->update(['priority' => $request->validated('priority')]);

        return response()->json(['message' => 'Prioridade atualizada.', 'data' => $gateway]);
    }
}

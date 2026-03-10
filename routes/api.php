<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\GatewayController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Rotas públicas
Route::post('/login', [AuthController::class, 'login']);
Route::post('/purchase', [PurchaseController::class, 'store']);

// Rotas privadas (auth:sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (\Illuminate\Http\Request $request) {
        return $request->user();
    });

    // Gateways: apenas admin
    Route::get('/gateways', [GatewayController::class, 'index'])->middleware('role:admin');
    Route::get('/gateways/{gateway}', [GatewayController::class, 'show'])->middleware('role:admin');
    Route::post('/gateways/{gateway}/activate', [GatewayController::class, 'activate'])->middleware('role:admin');
    Route::post('/gateways/{gateway}/deactivate', [GatewayController::class, 'deactivate'])->middleware('role:admin');
    Route::put('/gateways/{gateway}/priority', [GatewayController::class, 'updatePriority'])->middleware('role:admin');

    // Usuários: admin e manager
    Route::apiResource('users', UserController::class)->middleware('role:admin,manager');

    // Produtos: admin, manager e finance
    Route::apiResource('products', ProductController::class)->middleware('role:admin,manager,finance');

    // Clientes: todos autenticados
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{client}', [ClientController::class, 'show']);

    // Transações: listar e detalhe - todos autenticados
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);

    // Reembolso: admin e finance
    Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund'])->middleware('role:admin,finance');
});

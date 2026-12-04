<?php

use App\Http\Controllers\Api\AgendamentoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarbeiroController;
use App\Http\Controllers\Api\ServicoController;
use Illuminate\Support\Facades\Route;

// Rotas públicas de autenticação
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Rotas protegidas por token Bearer (Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/password', [AuthController::class, 'changePassword']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::apiResource('barbeiros', BarbeiroController::class);
    Route::apiResource('servicos', ServicoController::class);
    Route::apiResource('agendamentos', AgendamentoController::class);
});

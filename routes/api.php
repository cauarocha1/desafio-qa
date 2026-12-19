<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicaoController;
use App\Http\Controllers\ObraController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/obras', [ObraController::class, 'index']);
    Route::get('/obras/{id}/resumo', [ObraController::class, 'resumo']);

    Route::get('/medicoes', [MedicaoController::class, 'index']);
    Route::post('/medicoes', [MedicaoController::class, 'store']);
    Route::get('/medicoes/{id}', [MedicaoController::class, 'show']);
    Route::put('/medicoes/{id}', [MedicaoController::class, 'update']);
    Route::delete('/medicoes/{id}', [MedicaoController::class, 'destroy']);
});

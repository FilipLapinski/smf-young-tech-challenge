<?php

use App\Http\Controllers\Api\ContractorController;
use App\Http\Controllers\Api\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('faktury')->group(function () {
    Route::post('/upload', [InvoiceController::class, 'store']);
    Route::get('/', [InvoiceController::class, 'index']);
    Route::get('/{invoice}', [InvoiceController::class, 'show']);
    Route::put('/{invoice}', [InvoiceController::class, 'update']);
    Route::delete('/{invoice}', [InvoiceController::class, 'destroy']);
});

Route::prefix('kontrahenci')->group(function () {
    Route::get('/', [ContractorController::class, 'index']);
    Route::post('/', [ContractorController::class, 'store']);
    Route::get('/{contractor}', [ContractorController::class, 'show']);
    Route::put('/{contractor}', [ContractorController::class, 'update']);
    Route::delete('/{contractor}', [ContractorController::class, 'destroy']);
});

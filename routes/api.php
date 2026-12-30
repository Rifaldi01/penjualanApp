<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\manager\AccessoriesBalanceController;
use App\Http\Controllers\Api\RentalIntegrationApiController;
use App\Http\Controllers\Api\CentralIntegrationConfigurationController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum'])->post(
    '/accessories-balance/generate-missing',
    [AccessoriesBalanceController::class, 'calculateAndSaveBalance']
);

Route::prefix('integration/v1')->middleware(['rental.integration', 'throttle:60,1'])->group(function () {
    Route::get('/catalog', [RentalIntegrationApiController::class, 'catalog']);
    Route::post('/mappings', [RentalIntegrationApiController::class, 'storeMapping']);
    Route::post('/mappings', [RentalIntegrationApiController::class, 'storeMapping']);
    Route::post('/transfers', [RentalIntegrationApiController::class, 'storeTransfer']);
    Route::patch('/transfers/{uuid}/status', [RentalIntegrationApiController::class, 'updateStatus']);

    // Central Integration Hub: authenticated partner configuration and health reporting.
    Route::get('/hub/configuration', [CentralIntegrationConfigurationController::class, 'show']);
    Route::post('/hub/heartbeat', [CentralIntegrationConfigurationController::class, 'heartbeat']);
    Route::post('/hub/acknowledge', [CentralIntegrationConfigurationController::class, 'acknowledge']);
});

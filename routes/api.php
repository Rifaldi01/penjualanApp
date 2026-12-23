<?php

use App\Http\Controllers\Api\IntegrationApiController;
use App\Http\Controllers\manager\AccessoriesBalanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->post(
    '/accessories-balance/generate-missing',
    [AccessoriesBalanceController::class, 'calculateAndSaveBalance']
);

Route::prefix('integration/v1')->middleware('integration.token')->group(function () {
    Route::get('/catalog', [IntegrationApiController::class, 'catalog']);
    Route::post('/transfers', [IntegrationApiController::class, 'storeTransfer']);
    Route::get('/transfers/{uuid}', [IntegrationApiController::class, 'transferStatus']);
    Route::patch('/transfers/{uuid}/status', [IntegrationApiController::class, 'updateRemoteStatus']);
});

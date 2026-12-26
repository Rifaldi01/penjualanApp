<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\manager\AccessoriesBalanceController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::middleware(['auth:sanctum'])->post(
    '/accessories-balance/generate-missing',
    [AccessoriesBalanceController::class, 'calculateAndSaveBalance']
);
\n\nRoute::prefix('integration/v1')->middleware(['rental.integration', 'throttle:60,1'])->group(function () {\n    Route::get('/catalog', [RentalIntegrationApiController::class, 'catalog']);\n    Route::post('/transfers', [RentalIntegrationApiController::class, 'storeTransfer']);\n    Route::patch('/transfers/{uuid}/status', [RentalIntegrationApiController::class, 'updateStatus']);\n});\n

Route::prefix('integration/v1')->middleware(['rental.integration', 'throttle:60,1'])->group(function () {
    Route::get('/catalog', [RentalIntegrationApiController::class, 'catalog']);
    Route::post('/transfers', [RentalIntegrationApiController::class, 'storeTransfer']);
    Route::patch('/transfers/{uuid}/status', [RentalIntegrationApiController::class, 'updateStatus']);
});

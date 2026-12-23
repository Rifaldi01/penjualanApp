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


Route::prefix('integration/v1')->middleware('integration.token')->group(function () {
    Route::get('/catalog', [\\App\\Http\\Controllers\\Api\\IntegrationApiController::class, 'catalog']);
    Route::post('/transfers', [\\App\\Http\\Controllers\\Api\\IntegrationApiController::class, 'storeTransfer']);
    Route::get('/transfers/{uuid}', [\\App\\Http\\Controllers\\Api\\IntegrationApiController::class, 'transferStatus']);
    Route::patch('/transfers/{uuid}/status', [\\App\\Http\\Controllers\\Api\\IntegrationApiController::class, 'updateRemoteStatus']);
});

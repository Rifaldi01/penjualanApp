<?php

use App\Http\Controllers\SuperAdmin\AccountController;
use Illuminate\Support\Facades\Route;
use RealRashid\SweetAlert\Facades\Alert;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\DivisiController;
use App\Http\Controllers\SuperAdmin\IntegrationPartnerController;
use App\Http\Controllers\SuperAdmin\IntegrationHubConnectionController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => ['auth:web', 'role:superAdmin'], 'prefix' => 'superadmin'], function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Integrasi antar aplikasi
    Route::get('/integrations', [IntegrationPartnerController::class, 'index'])->name('superadmin.integrations.index');
    Route::post('/integrations', [IntegrationPartnerController::class, 'store'])->name('superadmin.integrations.store');
    Route::put('/integrations/{integration}', [IntegrationPartnerController::class, 'update'])->name('superadmin.integrations.update');
    Route::post('/integrations/{integration}/regenerate-key', [IntegrationPartnerController::class, 'regenerateKey'])->name('superadmin.integrations.key');
    Route::post('/integrations/{integration}/test', [IntegrationPartnerController::class, 'testConnection'])->name('superadmin.integrations.test');

    // Central Integration Hub connection matrix
    Route::post('/integrations/connections', [IntegrationHubConnectionController::class, 'store'])->name('superadmin.integrations.connections.store');
    Route::put('/integrations/connections/{connection}', [IntegrationHubConnectionController::class, 'update'])->name('superadmin.integrations.connections.update');
    Route::delete('/integrations/connections/{connection}', [IntegrationHubConnectionController::class, 'destroy'])->name('superadmin.integrations.connections.destroy');
    Route::resource('/account', AccountController::class)->names('superadmin.account');

    //account
    Route::resource('/account', AccountController::class)->names('superadmin.account');
    //account end

    //divisi
    Route::resource('/divisi', DivisiController::class)->names('superadmin.divisi');
    Route::put('/non-active-divisi/{id}', [DivisiController::class, 'bolck'])->name('superadmin.divisi.block');
    Route::put('/active-divisi/{id}', [DivisiController::class, 'activ'])->name('superadmin.divisi.activ');
    //end divisi

    //fix error
    Route::put('fix-error/{id}', [DashboardController::class, 'updateError'])->name('superadmin.error.update');
    //end

    //status online
    Route::get('/user-status', [DashboardController::class, 'userStatus'])
        ->name('superadmin.user.status');
});

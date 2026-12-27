<?php

use Illuminate\Support\Facades\Route;
use RealRashid\SweetAlert\Facades\Alert;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Gudang\DashboardController;
use App\Http\Controllers\Gudang\ItemCategoryController;
use App\Http\Controllers\Gudang\ItemController;
use App\Http\Controllers\Gudang\AccessoriesController;
use App\Http\Controllers\EditController;
use App\Http\Controllers\Gudang\PermintaanController;
use App\Http\Controllers\Gudang\PermintaanItemController;
use App\Http\Controllers\Gudang\AccessoriesBalanceController;
use App\Http\Controllers\Gudang\ReturnController;
use App\Http\Controllers\Gudang\RentalIntegrationController;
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
Route::get('/', function () {
    return view('welcome');
});
//Route::get('/AnaxIdwdnox', [DashboardController::class, 'error'])->name('error');
Route::get('/', function () {
    return redirect()->route('login');
});
//Route::get('/login', function () {
//    return redirect()->route('error');
//});
Route::group(['middleware' => ['auth:web']], function () {

});
Auth::routes([
    'register' => false,
]);

Route::group(['middleware' => ['auth:web']], function () {
    Route::resource('/profile/edit', EditController::class)->names('profile.edit');
});
Route::group(['middleware' => ['auth:web', 'role:gudang'], 'prefix' => 'gudang'], function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    //Item
    Route::resource('/item', ItemController::class)->names('gudang.item');
    Route::get('/items/{item}/download', [ItemController::class, 'download'])->name('items.download');
    Route::get('item-report', [ItemController::class, 'report'])->name('gudang.item.report');
    Route::get('/itmein', [ItemController::class, 'itemin'])->name('gudang.item.itemin');
    Route::get('/itmeout', [ItemController::class, 'itemout'])->name('gudang.item.itemout');
    Route::post('/item/print', [ItemController::class, 'print'])->name('gudang.item.print');
    Route::post('reject/item/{id}', [ItemController::class, 'reject'])->name('gudang.item.reject');
    Route::post('redy/item/{id}', [ItemController::class, 'redy'])->name('gudang.item.redy');
    Route::post('khusus/item/{id}', [ItemController::class, 'khusus'])->name('gudang.item.khusus');
    Route::post('setting/item/', [ItemController::class, 'setting'])->name('gudang.item.setting');
    Route::post('setting/item/{id}', [ItemController::class, 'settingUpd'])->name('gudang.item.settingupd');
    Route::post('/gudang/item/bulk-delete', [ItemController::class, 'bulkDelete'])
        ->name('gudang.item.bulkDelete');
    //Item end

    //Item Category
    Route::resource('/category', ItemCategoryController::class)->names('gudang.cat');
    //Item Category end

    //accessories
    Route::resource('/access', AccessoriesController::class)->names('gudang.acces');
    Route::get('/accessories', [AccessoriesController::class, 'accesKosong'])->name('gudang.accesKosong');
    Route::get('edit/access', [AccessoriesController::class, 'editMultiple'])->name('gudang.acces.editmultiple');
    Route::post('update/access', [AccessoriesController::class, 'updateMultiple'])->name('gudang.acces.updatemultiple');
    Route::post('check/access', [AccessoriesController::class, 'checkCode'])->name('gudang.acces.checkcode');
    Route::get('/acces/{acces}/download', [AccessoriesController::class, 'download'])->name('acces.download');
    Route::get('acces-report', [AccessoriesController::class, 'report'])->name('gudang.acces.report');
    Route::get('/accesin', [AccessoriesController::class, 'accesin'])->name('gudang.acces.accesin');
    Route::get('/accesout', [AccessoriesController::class, 'accesout'])->name('gudang.acces.accesout');
    Route::post('/acces/print', [AccessoriesController::class, 'print'])->name('gudang.acces.print');
    Route::get('reject/acces/', [AccessoriesController::class, 'kembali'])->name('gudang.acces.kembali');
    Route::post('reject/acces/', [AccessoriesController::class, 'reject'])->name('gudang.acces.reject');
    Route::get('reject/', [AccessoriesController::class, 'listReject'])->name('gudang.acces.listreject');
    Route::get('reject/{id}', [AccessoriesController::class, 'deleteReject'])->name('gudang.acces.deletReject');
    Route::put('update/accesin/{id}', [AccessoriesController::class, 'updatein'])->name('gudang.acces.updatein');
    Route::post('/gudang/accessories/bulk-delete', [AccessoriesController::class, 'bulkDeleteAcces'])->name('gudang.acces.bulkDeleteAcces');
    //accessories end

    //permintaan accessories
    Route::resource('permintaan', PermintaanController::class)->names('gudang.permintaan');
    Route::put('/permintaan/{id}/approve', [PermintaanController::class, 'approve'])->name('gudang.permintaan.approve');
    Route::put('/permintaan/{id}/receive', [PermintaanController::class, 'receive'])->name('gudang.permintaan.receive');
    Route::get('/konfirmasi', [PermintaanController::class, 'konfirmasi'])->name('gudang.permintaan.konfirmasi');
    Route::get('/minta/accessories/{divisi_id}', [PermintaanController::class, 'fetchAccessories'])->name('gudang.permintaan.fetchAccessories');
    Route::GET('retur-request-accessories', [PermintaanController::class,'retur'])->name('gudang.permintaan.retur');
    Route::put('/permintaan/{id}/retur-request', [PermintaanController::class,'returRequest'])->name('gudang.permintaan.retur.request');
    Route::put('/permintaan/{id}/retur-approve', [PermintaanController::class,'returApprove'])->name('gudang.permintaan.retur.approve');
    // end

    //permintaan Item
    Route::resource('permintaan-item', PermintaanItemController::class)->names('gudang.permintaanitem');
    Route::put('/permintaan-item/{id}/approve', [PermintaanItemController::class, 'approve'])->name('gudang.permintaanitem.approve');
    Route::put('/permintaan-item/{id}/receive', [PermintaanItemController::class, 'receive'])->name('gudang.permintaanitem.receive');
    Route::get('/konfirmasi-item', [PermintaanItemController::class, 'konfirmasi'])->name('gudang.permintaanitem.konfirmasi');
    Route::get('/minta/item/{divisi_id}', [PermintaanItemController::class, 'fetchAccessories'])->name('gudang.permintaan.fetchItems');
    Route::GET('retur-request-item', [PermintaanItemController::class,'retur'])->name('gudang.permintaanitem.retur');
    Route::put('/permintaan-item/{id}/retur-request', [PermintaanItemController::class,'returRequest'])->name('gudang.permintaanitem.retur.request');
    Route::put('/permintaan-item/{id}/retur-approve', [PermintaanItemController::class,'returApprove'])->name('gudang.permintaanitem.retur.approve');

    //Balance Accessories
    Route::get('/accessories-balance', [AccessoriesBalanceController::class, 'index'])->name('gudang.balance.index');
    Route::post('/accessories-balance/generate', [AccessoriesBalanceController::class, 'generateMissingYearlyBalances'])->name('accessories.balance.generate-missing');
    Route::get('/accessories-balance/data', [AccessoriesBalanceController::class, 'data'])->name('gudang.accessories.balance.data');
    Route::get('balance/{id}/detail', [AccessoriesBalanceController::class, 'show'])->name('gudang.balance.show');

    // Integrasi stok RentalAdhijasa
    Route::get('/integrasi-rental', [RentalIntegrationController::class, 'index'])->name('gudang.rental-integration.index');
    Route::get('/integrasi-rental/permintaan-masuk', [RentalIntegrationController::class, 'incoming'])->name('gudang.rental-integration.incoming');
    Route::get('/integrasi-rental/permintaan-keluar', [RentalIntegrationController::class, 'outgoing'])->name('gudang.rental-integration.outgoing');
    Route::post('/integrasi-rental/notifikasi/read', [RentalIntegrationController::class, 'markNotificationsRead'])->name('gudang.rental-integration.notifications.read');
    Route::get('/integrasi-rental/mapping', [RentalIntegrationController::class, 'mappings'])->name('gudang.rental-integration.mappings');
    Route::post('/integrasi-rental/mapping/accessory', [RentalIntegrationController::class, 'storeAccessoryMapping'])->name('gudang.rental-integration.mapping.accessory');
    Route::post('/integrasi-rental/mapping/item', [RentalIntegrationController::class, 'storeItemMapping'])->name('gudang.rental-integration.mapping.item');
    Route::delete('/integrasi-rental/mapping/accessory/{mapping}', [RentalIntegrationController::class, 'destroyAccessoryMapping'])->name('gudang.rental-integration.mapping.accessory.destroy');
    Route::delete('/integrasi-rental/mapping/item/{mapping}', [RentalIntegrationController::class, 'destroyItemMapping'])->name('gudang.rental-integration.mapping.item.destroy');
    Route::get('/integrasi-rental/create', [RentalIntegrationController::class, 'create'])->name('gudang.rental-integration.create');
    Route::post('/integrasi-rental', [RentalIntegrationController::class, 'store'])->name('gudang.rental-integration.store');
    Route::post('/integrasi-rental/{transfer}/retry', [RentalIntegrationController::class, 'retrySync'])->name('gudang.rental-integration.retry');
    Route::patch('/integrasi-rental/{transfer}/approve', [RentalIntegrationController::class, 'approve'])->name('gudang.rental-integration.approve');
    Route::patch('/integrasi-rental/{transfer}/reject', [RentalIntegrationController::class, 'reject'])->name('gudang.rental-integration.reject');
    Route::patch('/integrasi-rental/{transfer}/receive', [RentalIntegrationController::class, 'receive'])->name('gudang.rental-integration.receive');
    Route::patch('/integrasi-rental/{transfer}/return', [RentalIntegrationController::class, 'returnTransfer'])->name('gudang.rental-integration.return');
    Route::patch('/integrasi-rental/{transfer}/confirm-return', [RentalIntegrationController::class, 'confirmReturn'])->name('gudang.rental-integration.confirm-return');

    //Retur Sales
    Route::get('/return-sales', [ReturnController::class, 'salesReturn'])->name('gudang.return.index');

});


Route::middleware('auth')->prefix('push')->name('push.')->group(function () {
    Route::post('/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])->name('subscribe');
    Route::delete('/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])->name('unsubscribe');
});

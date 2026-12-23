<?php

use Illuminate\Support\Facades\Route;
use RealRashid\SweetAlert\Facades\Alert;
use App\Http\Controllers\manager\DashboardController;
use App\Http\Controllers\manager\SaleController;
use App\Http\Controllers\manager\ItemController;
use App\Http\Controllers\manager\ItemCategoryController;
use App\Http\Controllers\manager\CustomerController;
use App\Http\Controllers\manager\AccesoriesController;
use App\Http\Controllers\manager\ReportController;
use App\Http\Controllers\manager\PembelianController;
use App\Http\Controllers\manager\SupllierController;
use App\Http\Controllers\manager\PermintaanController;
use App\Http\Controllers\manager\ReturController;
use App\Http\Controllers\manager\AccessoriesBalanceController;
use App\Http\Controllers\manager\CicilanController;
use App\Http\Controllers\manager\IntegrationTransferController;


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

Route::group(['middleware' => ['auth:web', 'role:manager'], 'prefix' => 'manager'], function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('manager.index');
    Route::get('/dashboard/chart', [DashboardController::class, 'chart'])
        ->name('manager.dashboard.chart');

    //sale
    Route::resource('/sale', SaleController::class)->names('manager.sale');
    Route::put('/bayar/{id}', [SaleController::class, 'bayar'])->name('manager.sale.bayar');
    Route::post('/fetch-data', [SaleController::class, 'fetchData'])->name('manager.sale.checkcode');
    Route::put('/sale/{id}/update-fee', [SaleController::class, 'updateFee'])->name('manager.sale.update.fee');

    //end sale

    //item
    Route::resource('/item', ItemController::class)->names('manager.item');
    Route::get('/items/{item}/download', [ItemController::class, 'download'])->name('manager.items.download');
    Route::get('item-report', [ItemController::class, 'report'])->name('manager.item.report');
    Route::post('/item/print', [ItemController::class, 'print'])->name('manager.item.print');
    Route::get('/itmein', [ItemController::class, 'itemin'])->name('manager.item.itemin');
    Route::get('/itmeout', [ItemController::class, 'itemout'])->name('manager.item.itemout');
    Route::get('/item/edit-price/{no_seri}', [ItemController::class, 'editPrice'])->name('manager.item.editPrice');
    Route::put('/item/update-price/{no_seri}', [ItemController::class, 'updatePrice'])->name('manager.item.updatePrice');

    //item end

    //Item Category
    Route::resource('/category', ItemCategoryController::class)->names('manager.cat');
    //Item Category end

    //customer
    Route::resource('/customer', CustomerController::class)->names('manager.customer');
    Route::post('/importexcel', [CustomerController::class, 'import'])->name('manager.importexcel');
    //customer end
    //accessories
    Route::resource('/access', AccesoriesController::class)->names('manager.acces');
    Route::get('/accessories', [AccesoriesController::class, 'accesKosong'])->name('manager.accesKosong');
    Route::get('edit/access', [AccesoriesController::class, 'editMultiple'])->name('manager.acces.editmultiple');
    Route::post('update/access', [AccesoriesController::class, 'updateMultiple'])->name('manager.acces.updatemultiple');
    Route::post('check/access', [AccesoriesController::class, 'checkCode'])->name('manager.acces.checkcode');
    Route::get('/acces/{acces}/download', [AccesoriesController::class, 'download'])->name('acces.download');
    Route::get('acces-report', [AccesoriesController::class, 'report'])->name('manager.acces.report');
    Route::get('/accesin', [AccesoriesController::class, 'accesin'])->name('manager.acces.accesin');
    Route::get('/accesout', [AccesoriesController::class, 'accesout'])->name('manager.acces.accesout');
    Route::post('/acces/print', [AccesoriesController::class, 'print'])->name('manager.acces.print');
    //accessories end

    //report
    Route::get('report', [ReportController::class, 'index'])->name('manager.report.index');
    Route::get('/report/filter', [ReportController::class, 'filter'])->name('manager.report.filter');
    //report end

    //supplier
    Route::resource('supplier', SupllierController::class)->names('manager.supplier');
    //end supplier

    //pembelian
    Route::resource('pembelian', PembelianController::class)->names('manager.pembelian');
    Route::get('/pembelian/filter/{divisiId?}', [PembelianController::class, 'filterByDivisi']);
    //end pembelian

    //permintaan
    Route::resource('permintaan', PermintaanController::class)->names('manager.permintaan');
    Route::put('/permintaan/{id}/approve', [PermintaanController::class, 'approve'])->name('manager.permintaan.approve');
    Route::put('/permintaan/{id}/receive', [PermintaanController::class, 'receive'])->name('manager.permintaan.receive');
    Route::get('/konfirmasi', [PermintaanController::class, 'konfirmasi'])->name('manager.permintaan.konfirmasi');
    Route::get('/minta/accessories/{divisi_id}', [PermintaanController::class, 'fetchAccessories'])->name('manager.permintaan.fetchAccessories');

    Route::post(
        '/sale/accessory-return/{id}',
        [SaleController::class, 'returnAccessory']
    )->name('sale.accessory.return');

    Route::post(
        '/sale/item-return/{id}',
        [SaleController::class, 'returnItem']
    )->name('sale.item.return');

    Route::post('/sale/return-full/{id}', [SaleController::class, 'returnFull'])
        ->name('manager.sale.return.full');

    Route::get('/sales-return', [SaleController::class, 'salesReturn'])
        ->name('manager.sale.return.index');
    //Retur Sale
    Route::get('/retur-sales', [ReturController::class, 'index'])->name('manager.retur-sales.index');
    Route::get('/retur-sales/{id}', [ReturController::class, 'show'])->name('retur-sales.show');
    Route::get('/retur/{id}/print', [ReturController::class, 'print'])->name('retur.print');
    Route::get('/retur/{id}/pdf', [ReturController::class, 'exportPdf'])->name('retur.pdf');
    Route::get('/retur/{id}/excel', [ReturController::class, 'exportExcel'])->name('retur.excel');

    //Balance Accessories
    Route::get('/accessories-balance', [AccessoriesBalanceController::class, 'index'])->name('manager.balance.index');
    Route::post('/accessories-balance/generate', [AccessoriesBalanceController::class, 'generateMissingYearlyBalances'])->name('accessories.balance.generate-missing');
    Route::get('/accessories-balance/data', [AccessoriesBalanceController::class, 'data'])->name('accessories.balance.data');
    Route::get('balance/{id}/detail', [AccessoriesBalanceController::class, 'show'])->name('manager.balance.show');

    //status online
    Route::get('/user-status', [DashboardController::class, 'userStatus'])
        ->name('manager.user.status');
    //end

    // Integrasi AdhijasaRental
    Route::get('/integration-transfers', [IntegrationTransferController::class, 'index'])->name('manager.integration-transfers.index');
    Route::get('/integration-transfers/create', [IntegrationTransferController::class, 'create'])->name('manager.integration-transfers.create');
    Route::post('/integration-transfers', [IntegrationTransferController::class, 'store'])->name('manager.integration-transfers.store');
    Route::get('/integration-transfers/{transfer}', [IntegrationTransferController::class, 'show'])->name('manager.integration-transfers.show');
    Route::patch('/integration-transfers/{transfer}/approve', [IntegrationTransferController::class, 'approve'])->name('manager.integration-transfers.approve');
    Route::patch('/integration-transfers/{transfer}/ship', [IntegrationTransferController::class, 'ship'])->name('manager.integration-transfers.ship');
    Route::patch('/integration-transfers/{transfer}/receive', [IntegrationTransferController::class, 'receive'])->name('manager.integration-transfers.receive');
    Route::patch('/integration-transfers/{transfer}/reject', [IntegrationTransferController::class, 'reject'])->name('manager.integration-transfers.reject');

    //cicilan
    // cicilan manager
    Route::get('/cicilan', [CicilanController::class, 'index'])
        ->name('manager.cicilan.index');

    Route::get('/cicilan/{id}', [CicilanController::class, 'show'])
        ->name('manager.cicilan.show');

    Route::post('/cicilan/{id}/payment', [CicilanController::class, 'payment'])
        ->name('manager.cicilan.payment');

    Route::delete('/cicilan/payment/{id}', [CicilanController::class, 'destroyPayment'])
        ->name('manager.cicilan.payment.destroy');
    Route::put(
        '/cicilan/{id}/update-sales',
        [CicilanController::class, 'updateSales']
    )->name('manager.cicilan.updateSales');
    //end cicilan

});

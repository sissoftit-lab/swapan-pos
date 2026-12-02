<?php

use Modules\Woocommerce\Http\Controllers\WoocommerceController;
Route::group(['middleware' => ['web', 'SetSessionData', 'auth', 'language', 'timezone'], 'prefix' => 'woocommerce'], function()
{
    
    Route::get('/', [WoocommerceController::class, 'index']);
    Route::get('/api-settings', [WoocommerceController::class, 'apiSettings']);
    Route::post('/update-api-settings', [WoocommerceController::class, 'updateSettings']);
    Route::get('/sync-categories', [WoocommerceController::class, 'syncCategories']);
    Route::get('/sync-products', [WoocommerceController::class, 'syncProducts']);
    Route::get('/sync-log', [WoocommerceController::class, 'getSyncLog']);
    Route::get('/sync-orders', [WoocommerceController::class, 'syncOrders']);
    Route::post('/map-taxrates', [WoocommerceController::class, 'mapTaxRates']);
    Route::get('/view-sync-log', [WoocommerceController::class, 'viewSyncLog']);
    Route::get('/get-log-details/{id}', [WoocommerceController::class, 'getLogDetails']);
});

<?php

use Modules\Superadmin\Http\Controllers\BusinessController;
use Modules\Superadmin\Http\Controllers\CommunicatorController;
use Modules\Superadmin\Http\Controllers\PackagesController;
use Modules\Superadmin\Http\Controllers\PricingController;
use Modules\Superadmin\Http\Controllers\SubscriptionController;
use Modules\Superadmin\Http\Controllers\SuperadminController;
use Modules\Superadmin\Http\Controllers\SuperadminSettingsController;
use Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController;
Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');

Route::group(['middleware' => ['web', 'auth', 'language'], 'prefix' => 'superadmin'], function()
{

    Route::get('/', [SuperadminController::class, 'index']);
    Route::get('/stats', [SuperadminController::class, 'stats']);
    
    Route::get('/{business_id}/toggle-active/{is_active}', [BusinessController::class, 'toggleActive']);
    Route::resource('/business', BusinessController::class);
    Route::get('/business/{id}/destroy', [BusinessController::class, 'destroy']);

    Route::resource('/packages', PackagesController::class);
    Route::get('/packages/{id}/destroy', [PackagesController::class, 'destroy']);

    Route::get('/settings', [SuperadminSettingsController::class, 'edit']);
    Route::put('/settings', [SuperadminSettingsController::class, 'update']);
    Route::get('/edit-subscription/{id}', [SuperadminSubscriptionsController::class, 'editSubscription']);
    Route::post('/update-subscription', [SuperadminSubscriptionsController::class, 'updateSubscription']);
    Route::resource('/superadmin-subscription', SuperadminSubscriptionsController::class);

    Route::get('/communicator', [CommunicatorController::class, 'index']);
    Route::post('/communicator/send', [CommunicatorController::class, 'send']);
    Route::get('/communicator/get-history', [CommunicatorController::class, 'getHistory']);
});

Route::group(['middleware' => ['web', 'SetSessionData', 'auth', 'language', 'timezone']], function()
{
	//Routes related to paypal checkout
	Route::get('/subscription/{package_id}/paypal-express-checkout', 
		[SubscriptionController::class, 'paypalExpressCheckout']);

    //Routes related to pesapal checkout
    Route::get('/subscription/{package_id}/pesapal-callback', ['as' => 'pesapalCallback', 'uses'=>[SubscriptionController::class, 'pesapalCallback']]);

	Route::get('/subscription/{package_id}/pay', [SubscriptionController::class, 'pay']);
	Route::any('/subscription/{package_id}/confirm', [SubscriptionController::class, 'confirm'])->name('subscription-confirm');
    Route::get('/all-subscriptions', [SubscriptionController::class, 'allSubscriptions']);

    Route::get('/subscription/{package_id}/register-pay', [SubscriptionController::class, 'registerPay'])->name('register-pay');

    Route::resource('/subscription', SubscriptionController::class);    
});
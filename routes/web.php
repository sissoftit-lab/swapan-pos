<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackUpController;
use App\Http\Controllers\BankTransactionController;
use App\Http\Controllers\BankingCategoryController;
use App\Http\Controllers\BankingController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessLocationController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\CustomOrderController;
use App\Http\Controllers\CustomerGroupController;
use App\Http\Controllers\CustomerWarrantyController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GroupTaxController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HrmAttendenceController;
use App\Http\Controllers\HrmController;
use App\Http\Controllers\HrmTransactionController;
use App\Http\Controllers\ImportOpeningStockController;
use App\Http\Controllers\ImportProductsController;
use App\Http\Controllers\InvoiceLayoutController;
use App\Http\Controllers\InvoiceSchemeController;
use App\Http\Controllers\LabelsController;
use App\Http\Controllers\LocationSettingsController;
use App\Http\Controllers\ManageUserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationTemplateController;
use App\Http\Controllers\OpeningStockController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ReceiveBalanceBankController;
use App\Http\Controllers\ReceiveBalancePersonalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Restaurant\BookingController;
use App\Http\Controllers\Restaurant\DataController;
use App\Http\Controllers\Restaurant\DishCategoryController;
use App\Http\Controllers\Restaurant\DishListController;
use App\Http\Controllers\Restaurant\InternalKitchenController;
use App\Http\Controllers\Restaurant\KitchenController;
use App\Http\Controllers\Restaurant\ModifierSetsController;
use App\Http\Controllers\Restaurant\OrderController;
use App\Http\Controllers\Restaurant\ProductModifierSetController;
use App\Http\Controllers\Restaurant\TableController;
use App\Http\Controllers\RewardPercentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesCommissionAgentController;
use App\Http\Controllers\SellController;
use App\Http\Controllers\SellPosController;
use App\Http\Controllers\SellReturnController;
use App\Http\Controllers\SellingPriceGroupController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockReturnController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierWarrantyController;
use App\Http\Controllers\TaxRateController;
use App\Http\Controllers\TransactionPaymentController;
use App\Http\Controllers\TransferBalanceBankController;
use App\Http\Controllers\TransferBalancePersonalController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VariationTemplateController;
use App\Http\Controllers\WarrantyCheckController;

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

Route::group([], function () {

    Route::get('/', function () {
        
        return view('welcome');
    });

    Auth::routes();

    Route::get('/business/register', [BusinessController::class, 'getRegister'])->name('business.getRegister');
    Route::post('/business/register', [BusinessController::class, 'postRegister'])->name('business.postRegister');
    Route::post('/business/register/check-username', [BusinessController::class, 'postCheckUsername'])->name('business.postCheckUsername');
});
Route::get('/show', function () {
    return view('profile_show');
});

Route::get('/print_header_footer', [HomeController::class, 'printHeaderFooter'])->name('print_header_footer');

Route::group(['middleware' => ['auth']], function() {

Route::get('/get-customer-reward',[RewardPercentController::class, 'getCustomerReward']);
//Transaction
// Route::get('/banking/transaction', [BankingController::class, 'transaction'])->name('banking.transaction');
// Route::get('/banking/transaction/edit/{id}', [BankingController::class, 'editTransaction'])->name('banking.transaction.edit');
// Route::put('/banking/transaction/update/{id}', [BankingController::class, 'updateTransaction'])->name('banking.transaction.update');
Route::get('/banking_transaction/user/{id}', [BankTransactionController::class, 'transactionByUser'])->name('banking.transaction.user');
Route::get('/banking_transaction/type/{type}/user/{id}', [BankTransactionController::class, 'transactionByTypeUser'])->name('banking.transaction.type.user');
// Route::delete('/banking/transaction/delete/{id}', [BankingController::class, 'destroyTransaction'])->name('banking.destroyTransaction');
// Route::get('/banking/transaction/create', [BankingController::class, 'createTransaction'])->name('banking.createTransaction');
// Route::post('/banking/transaction/create/store', [BankingController::class, 'storeTransaction'])->name('banking.storeTransaction');

Route::resource('/courier', CourierController::class);
Route::resource('/custom-orders', CustomOrderController::class);
Route::post('/status-update/{id}', [CustomOrderController::class, 'statusUpdate']);
Route::post('/custom-order/get_product_row', [CustomOrderController::class, 'getProductRow']);

Route::resource('/customer-warranty', CustomerWarrantyController::class);
Route::resource('/warranty-check', WarrantyCheckController::class);
Route::get('/edit_warranty/{id}', [WarrantyCheckController::class, 'edit']);
Route::post('/search', [WarrantyCheckController::class, 'search']);
Route::post('/update_warranty/{id}', [WarrantyCheckController::class, 'update']);
Route::get('/delete_warranty/{id}', [WarrantyCheckController::class, 'delete']);
Route::resource('/supplier-warranty', SupplierWarrantyController::class);
Route::resource('/banking-categories', BankingCategoryController::class);
Route::resource('/banking_users', BankingController::class);
Route::resource('/banking_transaction', BankTransactionController::class);
Route::resource('/transfer_balance_bank', TransferBalanceBankController::class);
Route::resource('/receive_balance_bank', ReceiveBalanceBankController::class);
Route::resource('/transfer_balance_personal', TransferBalancePersonalController::class);
Route::resource('/receive_balance_personal', ReceiveBalancePersonalController::class);
Route::resource('/reward_percents', RewardPercentController::class);

Route::get('/transfer_balance_bank/transaction/bank/{id}/{id2}/{id3}', [TransferBalanceBankController::class, 'transactionByBank'])->name('transfer_balance_bank.transaction.bank');
Route::get('/transfer_balance_personal/transaction/personal/{id}', [ReceiveBalancePersonalController::class, 'transactionByUser'])->name('transfer_balance_personal.transaction.personal');
});

//Routes for authenticated users only
Route::middleware(['auth', 'SetSessionData', 'language', 'timezone'])->group(function () {

    Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/home/get-purchase-details', [HomeController::class, 'getPurchaseDetails']);
    Route::post('/home/get-sell-details', [HomeController::class, 'getSellDetails']);
    Route::post('/home/get-net-proft-loss', [HomeController::class, 'getNetProfitLoss']);
    Route::post('/home/get-opening-closing-stock', [HomeController::class, 'getOpeningClosingStock']);
    Route::post('/home/get-statistics', [HomeController::class, 'getStatistics']);
    
    Route::get('/home/product-stock-alert', [HomeController::class, 'getProductStockAlert']);
    Route::get('/home/purchase-payment-dues', [HomeController::class, 'getPurchasePaymentDues']);
    Route::get('/home/sales-payment-dues', [HomeController::class, 'getSalesPaymentDues']);
    Route::get('/home/sells-chart-data', [HomeController::class, 'getSellsChartData']);
    
    Route::get('/business/settings', [BusinessController::class, 'getBusinessSettings'])->name('business.getBusinessSettings');
    Route::post('/business/update', [BusinessController::class, 'postBusinessSettings'])->name('business.postBusinessSettings');
    Route::get('/user/profile', [UserController::class, 'getProfile'])->name('user.getProfile');
    Route::post('/user/update', [UserController::class, 'updateProfile'])->name('user.updateProfile');
    Route::post('/user/update-password', [UserController::class, 'updatePassword'])->name('user.updatePassword');

    Route::resource('brands', BrandController::class);
    
    // TODO: App\Http\Controllers\PaymentAccountController does not exist yet; route disabled.
    // Route::resource('payment-account', PaymentAccountController::class);

    Route::resource('tax-rates', TaxRateController::class);

    Route::resource('units', UnitController::class);

    Route::get('/contacts/import', [ContactController::class, 'getImportContacts'])->name('contacts.import');
    Route::post('/contacts/import', [ContactController::class, 'postImportContacts']);
    Route::post('/contacts/check-contact-id', [ContactController::class, 'checkContactId']);
    Route::get('/contacts/customers', [ContactController::class, 'getCustomers']);
    Route::get('/contacts/payment-invoice/{id}', [ContactController::class, 'paymentInvoiceDownload']);
    Route::resource('contacts', ContactController::class);

    Route::resource('categories', CategoryController::class);
    Route::get('sub_categories/{id}', [CategoryController::class, 'sub_categories']);
    Route::get('sub_categories_update', [CategoryController::class, 'sub_categories_update'])->name('sub_categories_update');
    Route::resource('variation-templates', VariationTemplateController::class);

    Route::get('/products/view-product-group-price/{id}', [ProductController::class, 'viewGroupPrice']);
    Route::get('/products/add-selling-prices/{id}', [ProductController::class, 'addSellingPrices']);
    Route::post('/products/save-selling-prices', [ProductController::class, 'saveSellingPrices']);
    Route::post('/products/mass-delete', [ProductController::class, 'massDestroy']);
    Route::get('/products/view/{id}', [ProductController::class, 'view']);
    Route::get('/products/list', [ProductController::class, 'getProducts']);
    Route::get('/products/list-no-variation', [ProductController::class, 'getProductsWithoutVariations']);
    
    Route::post('/products/get_sub_categories', [ProductController::class, 'getSubCategories']);
    Route::post('/products/product_form_part', [ProductController::class, 'getProductVariationFormPart']);
    Route::post('/products/get_product_variation_row', [ProductController::class, 'getProductVariationRow']);
    Route::post('/products/get_variation_template', [ProductController::class, 'getVariationTemplate']);
    Route::get('/products/get_variation_value_row', [ProductController::class, 'getVariationValueRow']);
    Route::post('/products/check_product_sku', [ProductController::class, 'checkProductSku']);
    Route::get('/products/quick_add', [ProductController::class, 'quickAdd']);
    
    Route::post('/products/save_quick_product', [ProductController::class, 'saveQuickProduct']);
    Route::get('/products/variable-product', [ProductController::class, 'variableProduct']);
    
    Route::resource('products', ProductController::class);

    Route::get('/purchases/get_products', [PurchaseController::class, 'getProducts']);
    Route::get('/purchases/get_suppliers', [PurchaseController::class, 'getSuppliers']);
    Route::post('/purchases/get_purchase_entry_row', [PurchaseController::class, 'getPurchaseEntryRow']);
    Route::post('/purchases/check_ref_number', [PurchaseController::class, 'checkRefNumber']);
    Route::get('/purchases/print/{id}', [PurchaseController::class, 'printInvoice']);
    Route::resource('purchases', PurchaseController::class);

    Route::get('/sells/duplicate/{id}', [SellController::class, 'duplicateSell']);
    Route::get('/sells/discount-sell', [SellController::class, 'getDiscountSell']);
    Route::get('/sells/drafts', [SellController::class, 'getDrafts']);
    Route::get('/sells/quotations', [SellController::class, 'getQuotations']);
    Route::get('/sells/draft-dt', [SellController::class, 'getDraftDatables']);
    Route::resource('sells', SellController::class);

    Route::get('/sells/pos/get_product_row/{variation_id}/{location_id}', [SellPosController::class, 'getProductRow']);
    Route::post('/sells/pos/get_payment_row', [SellPosController::class, 'getPaymentRow']);
    Route::get('/sells/pos/get-recent-transactions', [SellPosController::class, 'getRecentTransactions']);
    Route::get('/sells/{transaction_id}/print', [SellPosController::class, 'printInvoice'])->name('sell.printInvoice');
    Route::get('/sells/pos/get-product-suggestion', [SellPosController::class, 'getProductSuggestion']);
    Route::resource('pos', SellPosController::class);
     Route::get('/sell/get-sell', [SellController::class, 'getSell']);
    Route::resource('roles', RoleController::class);

    Route::resource('users', ManageUserController::class);
    Route::resource('hrm_employee', HrmController::class);
    Route::resource('hrm_transactions', HrmTransactionController::class);
    Route::resource('hrm_attendence', HrmAttendenceController::class);

    Route::resource('group-taxes', GroupTaxController::class);

    Route::get('/barcodes/set_default/{id}', [BarcodeController::class, 'setDefault']);
    Route::resource('barcodes', BarcodeController::class);

    //Invoice schemes..
    Route::get('/invoice-schemes/set_default/{id}', [InvoiceSchemeController::class, 'setDefault']);
    Route::resource('invoice-schemes', InvoiceSchemeController::class);

    //Print Labels
    Route::get('/labels/show', [LabelsController::class, 'show']);
    Route::get('/labels/add-product-row', [LabelsController::class, 'addProductRow']);
    Route::post('/labels/preview', [LabelsController::class, 'preview']);

    //Reports...
    
    Route::get('/reports/due-payment-report', [ReportController::class, 'duePaymentReport']);
    
    Route::get('/reports/supplier-product-stock', [ReportController::class, 'supplierProductStock']);
    Route::get('/reports/variation-wise-stock', [ReportController::class, 'variationWiseStock']);
    Route::get('/reports/payment-method-wise', [ReportController::class, 'getPaymentMethodReport'])->name('getPaymentMethodReport');
    
    
    
    Route::get('/reports/service-staff-report', [ReportController::class, 'getServiceStaffReport']);
    Route::get('/reports/table-report', [ReportController::class, 'getTableReport']);
    Route::get('/reports/profit-loss', [ReportController::class, 'getProfitLoss']);
    Route::get('/reports/new-profit-loss', [ReportController::class, 'newProfitLoss']);
    Route::get('/reports/income-expenditure', [ReportController::class, 'incomeExpenditure']);
    Route::get('/reports/income-expenditure-date', [ReportController::class, 'incomeExpenditureByDate']);
    Route::get('/reports/get-opening-stock', [ReportController::class, 'getOpeningStock']);
    Route::get('/reports/purchase-sell', [ReportController::class, 'getPurchaseSell']);
    
    Route::get('/reports/purchase-daily-sell', [ReportController::class, 'getPurchaseSellOnly']);
    //moinul
    Route::get('/reports/sale-update-tracking', [ReportController::class, 'sellUpdateTracking']);
    Route::get('/reports/sale-delete-tracking', [ReportController::class, 'sellDeleteTracking']);
    Route::get('/reports/sale-update-tracking-products-details/{id}', [ReportController::class, 'sellUpdateTrackingProduct'])->name('sellUpdateTrackingProduct');

    Route::get('/reports/customer-supplier', [ReportController::class, 'getCustomerSuppliers']);
    Route::get('/reports/report-supplier', [ReportController::class, 'getSuppliers']);
    Route::get('/reports/stock-report', [ReportController::class, 'getStockReport']);
    Route::get('/reports/daily-stock-report', [ReportController::class, 'getDailyStockReport']);
    
    //moinul
    Route::get('/reports/physical-stock-report', [ReportController::class, 'getPhysicalStockReport']);
    Route::get('/reports/physical-report-details/{id}', [ReportController::class, 'StockReportdetails']);
    
    Route::get('/reports/physical-stock-report-print/{from}/{to}/{name?}', [ReportController::class, 'getPhysicalStockReportPrint']);
    
    Route::get('/reports/physical-stock-report-ajax', [ReportController::class, 'getPhysicalStockReportAajax']);
    Route::get('/reports/stock-alert-report', [ReportController::class, 'getStockAlertReport']);
    Route::get('/reports/stock-details', [ReportController::class, 'getStockDetails']);
    Route::get('/reports/tax-report', [ReportController::class, 'getTaxReport']);
    Route::get('/reports/trending-products', [ReportController::class, 'getTrendingProducts']);
    Route::get('/reports/expense-report', [ReportController::class, 'getExpenseReport']);
    Route::get('/reports/stock-adjustment-report', [ReportController::class, 'getStockAdjustmentReport']);
    Route::get('/reports/register-report', [ReportController::class, 'getRegisterReport']);
    Route::get('/reports/sales-representative-report', [ReportController::class, 'getSalesRepresentativeReport']);
    Route::get('/reports/sales-representative-total-expense', [ReportController::class, 'getSalesRepresentativeTotalExpense']);
    Route::get('/reports/sales-representative-total-sell', [ReportController::class, 'getSalesRepresentativeTotalSell']);
    Route::get('/reports/sales-representative-total-commission', [ReportController::class, 'getSalesRepresentativeTotalCommission']);
    Route::get('/reports/stock-expiry', [ReportController::class, 'getStockExpiryReport']);
    Route::get('/reports/stock-expiry-edit-modal/{purchase_line_id}', [ReportController::class, 'getStockExpiryReportEditModal']);
    Route::post('/reports/stock-expiry-update', [ReportController::class, 'updateStockExpiryReport'])->name('updateStockExpiryReport');
    Route::get('/reports/customer-group', [ReportController::class, 'getCustomerGroup']);
    Route::get('/reports/product-purchase-report', [ReportController::class, 'getproductPurchaseReport']);
    Route::get('/reports/product-sell-report', [ReportController::class, 'getproductSellReport']);
    Route::get('/reports/lot-report', [ReportController::class, 'getLotReport']);
    Route::get('/reports/purchase-payment-report', [ReportController::class, 'purchasePaymentReport']);
    Route::get('/reports/sell-payment-report', [ReportController::class, 'sellPaymentReport']);
    
    Route::get('/reports/product-download', [ReportController::class, 'productDownload']);
    Route::get('/reports/product-review', [ReportController::class, 'productReview']);
    
    //Business Location Settings...
    Route::prefix('business-location/{location_id}')->name('location.')->group(function () {
        Route::get('settings', [LocationSettingsController::class, 'index'])->name('settings');
        Route::post('settings', [LocationSettingsController::class, 'updateSettings'])->name('settings_update');
    });

    //Business Locations...
    Route::post('business-location/check-location-id', [BusinessLocationController::class, 'checkLocationId']);
    Route::resource('business-location', BusinessLocationController::class);

    //Invoice layouts..
    Route::resource('invoice-layouts', InvoiceLayoutController::class);

    //Expense Categories...
    Route::resource('expense-categories', ExpenseCategoryController::class);

    //Expenses...
    Route::resource('expenses', ExpenseController::class);

    //Transaction payments...
    Route::get('/payments/show-child-payments/{payment_id}', [TransactionPaymentController::class, 'showChildPayments']);
    Route::get('/payments/view-payment/{payment_id}', [TransactionPaymentController::class, 'viewPayment']);
    Route::get('/payments/add_payment/{transaction_id}', [TransactionPaymentController::class, 'addPayment']);
    Route::get('/payments/pay-contact-due/{contact_id}', [TransactionPaymentController::class, 'getPayContactDue']);
    Route::get('/contact/add_advance/{contact_id}', [TransactionPaymentController::class, 'getAddAdvance']);
    Route::match(['put', 'patch'],'/contact/add_advance/{id}', [TransactionPaymentController::class, 'storeAdvance']);
    Route::post('/payments/pay-contact-due', [TransactionPaymentController::class, 'postPayContactDue']);
    Route::resource('payments', TransactionPaymentController::class);
    
    Route::get('/payments/all-invoice-print/{payment_id}', [TransactionPaymentController::class, 'allInvoicePrint']);
    Route::get('/payments/advance-invoice/{id}', [TransactionPaymentController::class, 'advanceInvoice']);

    //Printers...
    Route::resource('printers', PrinterController::class);

    Route::get('/stock-adjustments/remove-expired-stock/{purchase_line_id}', [StockAdjustmentController::class, 'removeExpiredStock']);
    Route::post('/stock-adjustments/get_product_row', [StockAdjustmentController::class, 'getProductRow']);
    Route::resource('stock-adjustments', StockAdjustmentController::class);
    
      //22.07.2020
    Route::post('physical-stock-update/{id}', [StockAdjustmentController::class, 'PhysicalStockupdate']);
    Route::get('physical-stock-edit/{id}', [StockAdjustmentController::class, 'PhysicalStockEdit']);
    Route::get('physical-stock-delete/{id}', [StockAdjustmentController::class, 'PhysicalStockDelete']);
    Route::get('physical-stock', [StockAdjustmentController::class, 'PhysicalStock']);
    Route::get('multiple-product-physical-stock', [StockAdjustmentController::class, 'multiProductPhysicalStock']);
    Route::post('multiple-product-physical-stock', [StockAdjustmentController::class, 'multiProductPhysicalStockPost']);

    Route::get('multiple-product-physical-stock-ajax-session-default', [StockAdjustmentController::class, 'multiProductPhysicalStockAjaxSessionDefault']);
    Route::get('multiple-product-physical-stock-ajax-session', [StockAdjustmentController::class, 'multiProductPhysicalStockAjaxSession']);
    Route::get('multiple-product-physical-stock-ajax-session-single', [StockAdjustmentController::class, 'multiProductPhysicalStockAjaxSessionSingel']);
    Route::get('multiple-product-physical-stock-ajax-session-single-remove', [StockAdjustmentController::class, 'multiProductPhysicalStockAjaxSessionSingelRemove']);
    

    
    Route::resource('stock-return', StockReturnController::class);
    Route::get('stock-return/print/{id}', [StockReturnController::class, 'printInvoice']);
    
    #---------------------------
    Route::get('stock-return/print/new/{id}', [StockReturnController::class, 'printInvoiceNew']);
    #---------------------------

    Route::get('/cash-register/register-details', [CashRegisterController::class, 'getRegisterDetails']);
    Route::get('/cash-register/close-register', [CashRegisterController::class, 'getCloseRegister']);
    Route::post('/cash-register/close-register', [CashRegisterController::class, 'postCloseRegister']);
    Route::resource('cash-register', CashRegisterController::class);

    //Import products
    Route::get('/import-products', [ImportProductsController::class, 'index']);
    Route::post('/import-products/store', [ImportProductsController::class, 'store']);

    //Sales Commission Agent
    Route::resource('sales-commission-agents', SalesCommissionAgentController::class);
    Route::get('sales-commission-agents/product/add/{id}', [SalesCommissionAgentController::class, 'addProduct']);
    Route::get('sales-commission-agents/product/view/{id}', [SalesCommissionAgentController::class, 'showProduct']);
    Route::post('/sales-commission-agents/product/store',[
        'uses' => [SalesCommissionAgentController::class, 'storeProduct'],
        'as' => 'storeProduct'
    ]);
    Route::delete('/sales-commission-agents/product/delete/{id}',[
        'uses' => [SalesCommissionAgentController::class, 'destroyProduct'],
        'as' => 'destroyProduct'
    ]);
    Route::get('sales-commission-agents/product/edit/{id}', [SalesCommissionAgentController::class, 'editProduct']);
    Route::put('/sales-commission-agents/product/store/{id}',[
        'uses' => [SalesCommissionAgentController::class, 'updateProduct'],
        'as' => 'updateProduct'
    ]);

    //Stock Transfer
    Route::get('stock-transfers/print/{id}', [StockTransferController::class, 'printInvoice']);
    Route::resource('stock-transfers', StockTransferController::class);
    
    Route::get('/opening-stock/add/{product_id}', [OpeningStockController::class, 'add']);
    Route::post('/opening-stock/save', [OpeningStockController::class, 'save']);

    //Customer Groups
    Route::resource('customer-group', CustomerGroupController::class);

    //Import opening stock
    Route::get('/import-opening-stock', [ImportOpeningStockController::class, 'index']);
    Route::post('/import-opening-stock/store', [ImportOpeningStockController::class, 'store']);

    //Sell return
    Route::resource('sell-return', SellReturnController::class);
    Route::get('sell-return/get-product-row', [SellReturnController::class, 'getProductRow']);
    Route::get('/sell-return/print/{id}', [SellReturnController::class, 'printInvoice']);
    Route::get('/sell-return/add/{id}', [SellReturnController::class, 'add']);
    
    //Backup
    Route::get('backup/download/{file_name}', [BackUpController::class, 'download']);
    Route::get('backup/delete/{file_name}', [BackUpController::class, 'delete']);
    Route::resource('backup', BackUpController::class, ['only' => [
        'index', 'create', 'store'
    ]]);

    Route::resource('selling-price-group', SellingPriceGroupController::class);

    Route::resource('notification-templates', NotificationTemplateController::class)->only(['index', 'store']);
    Route::get('notification/get-template/{transaction_id}/{template_for}', [NotificationController::class, 'getTemplate']);
    Route::post('notification/send', [NotificationController::class, 'send']);

    Route::get('/purchase-return/add/{id}', [PurchaseReturnController::class, 'add']);
    Route::resource('/purchase-return', PurchaseReturnController::class);

    //Restaurant module
    Route::group(['prefix' => 'modules'], function () {

        Route::resource('tables', TableController::class);
        Route::resource('modifiers', ModifierSetsController::class);

        //Map modifier to products
        Route::get('/product-modifiers/{id}/edit', [ProductModifierSetController::class, 'edit']);
        Route::post('/product-modifiers/{id}/update', [ProductModifierSetController::class, 'update']);
        Route::get('/product-modifiers/product-row/{product_id}', [ProductModifierSetController::class, 'product_row']);

        Route::get('/add-selected-modifiers', [ProductModifierSetController::class, 'add_selected_modifiers']);

        Route::get('/kitchen', [KitchenController::class, 'index']);
        Route::get('/kitchen/mark-as-cooked/{id}', [KitchenController::class, 'markAsCooked']);
        Route::post('/refresh-orders-list', [KitchenController::class, 'refreshOrdersList']);

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/mark-as-served/{id}', [OrderController::class, 'markAsServed']);
        Route::get('/data/get-pos-details', [DataController::class, 'getPosDetails']);
    });

    Route::get('bookings/get-todays-bookings', [BookingController::class, 'getTodaysBookings']);
    Route::resource('bookings', BookingController::class);
    Route::resource('raw_items', InternalKitchenController::class);
    Route::resource('dish_category', DishCategoryController::class);
    Route::resource('dish_list', DishListController::class);
    Route::get('raw_items/add/{id}', [DishListController::class, 'createUsedRaw']);
    Route::get('raw_items/view/{id}', [DishListController::class, 'showRawItems']);
    // Route::post('used_raw_items/store',[DishListController::class, 'storeRaw'])->name('storeusedRaw');
    Route::post('/used_raw_items/store',[
        'uses' => [DishListController::class, 'storeRaw'],
        'as' => 'storeusedRaws'
    ]);
});

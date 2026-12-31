<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExchangeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ImeiController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OnlineOrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RepairJobController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WarrantyController;
use Illuminate\Support\Facades\Route;

// Public Root & Storefront
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/privacy-policy', [SeoController::class, 'privacy'])->name('privacy.policy');
Route::get('/terms', [SeoController::class, 'terms'])->name('terms.show');

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('shop.index');
});

Route::get('/shop', [StorefrontController::class, 'index'])->name('shop.index');
Route::get('/shop/product-image/{id}', [StorefrontController::class, 'productImage'])
    ->whereNumber('id')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\TenantMiddleware::class,
        \App\Http\Middleware\TrackTrafficMiddleware::class,
    ])
    ->name('shop.image');
Route::get('/shop/search-suggestions', [StorefrontController::class, 'searchSuggestions'])->name('shop.suggestions');
Route::get('/shop/cart', [StorefrontController::class, 'cart'])->name('shop.cart');
Route::post('/shop/cart/add', [StorefrontController::class, 'addToCart'])->name('shop.cart.add');
Route::post('/shop/cart/add-bundle', [StorefrontController::class, 'addBundleToCart'])->name('shop.cart.add-bundle');
Route::post('/shop/cart/update', [StorefrontController::class, 'updateCart'])->name('shop.cart.update');
Route::post('/shop/cart/remove', [StorefrontController::class, 'removeFromCart'])->name('shop.cart.remove');
Route::get('/shop/wishlist', [StorefrontController::class, 'wishlist'])->name('shop.wishlist');
Route::post('/shop/wishlist/toggle', [StorefrontController::class, 'toggleWishlist'])->name('shop.wishlist.toggle');
Route::get('/shop/checkout', [StorefrontController::class, 'checkout'])->name('shop.checkout');
Route::post('/shop/checkout', [StorefrontController::class, 'placeOrder'])->middleware(['antispam', 'throttle:20,1'])->name('shop.checkout.store');
Route::get('/shop/orders', [StorefrontController::class, 'orders'])->name('shop.orders');
Route::get('/shop/used-phones', [StorefrontController::class, 'usedPhones'])->name('shop.used');
Route::get('/shop/sell', [StorefrontController::class, 'showSellForm'])->name('shop.sell');
Route::post('/shop/sell', [StorefrontController::class, 'submitSellRequest'])->middleware(['antispam', 'throttle:20,1'])->name('shop.sell.store');
Route::get('/shop/repair', [StorefrontController::class, 'showRepairForm'])->name('shop.repair');
Route::post('/shop/repair', [StorefrontController::class, 'submitRepairRequest'])->middleware(['antispam', 'throttle:20,1'])->name('shop.repair.store');
Route::get('/shop/repair/track', [StorefrontController::class, 'trackRepair'])->name('shop.repair.track');
Route::post('/shop/{id}/reviews', [StorefrontController::class, 'storeReview'])->whereNumber('id')->middleware(['antispam', 'throttle:15,1'])->name('shop.reviews.store');
Route::get('/shop/login', [CustomerAuthController::class, 'showLogin'])->name('shop.login');
Route::post('/shop/login', [CustomerAuthController::class, 'login'])->middleware(['antispam', 'throttle:15,1'])->name('shop.login.post');
Route::get('/shop/register', [CustomerAuthController::class, 'showRegister'])->name('shop.register');
Route::post('/shop/register', [CustomerAuthController::class, 'register'])->middleware(['antispam', 'throttle:15,1'])->name('shop.register.post');
Route::post('/shop/logout', [CustomerAuthController::class, 'logout'])->name('shop.logout');
Route::get('/shop/account', [CustomerAuthController::class, 'account'])->name('shop.account');
Route::post('/shop/account', [CustomerAuthController::class, 'updateProfile'])->name('shop.account.update');
Route::get('/shop/{id}', [StorefrontController::class, 'show'])->whereNumber('id')->name('shop.show');
Route::get('/store', [StorefrontController::class, 'index'])->name('storefront.index');
Route::get('/store/{id}', [StorefrontController::class, 'show'])->whereNumber('id')->name('storefront.show');

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware(['antispam', 'throttle:15,1'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated ERP App
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/switch-branch', [AuthController::class, 'switchBranch'])->name('branch.switch');

    // POS & Sales
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/search-products', [PosController::class, 'searchProducts'])->name('pos.search');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{id}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{id}/thermal', [SaleController::class, 'thermal'])->name('sales.thermal');
    Route::get('/sales/{id}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    Route::get('/sales/{id}/return', [SaleController::class, 'createReturn'])->name('sales.return');
    Route::post('/sales/{id}/return', [SaleController::class, 'processReturn'])->name('sales.return.post');

    // Online Store Orders (Admin Approval)
    Route::get('/orders', [OnlineOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/{id}/approve', [OnlineOrderController::class, 'approve'])->name('orders.approve');
    Route::post('/orders/{id}/reject', [OnlineOrderController::class, 'reject'])->name('orders.reject');

    // Products & Catalog
    Route::resource('products', ProductController::class);

    // Legacy IMEI URLs redirect directly to Stock Overview (direct quantity selling)
    Route::redirect('/imei', '/inventory')->name('imei.index');
    Route::redirect('/imei/{id}', '/inventory')->name('imei.show');

    // Purchases & Suppliers
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{id}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::post('/purchases/{id}/payment', [PurchaseController::class, 'recordPayment'])->name('purchases.payment');
    Route::resource('suppliers', SupplierController::class);

    // Inventory & Stock
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    Route::get('/inventory/transfers', [InventoryController::class, 'transfers'])->name('inventory.transfers');
    Route::post('/inventory/transfers', [InventoryController::class, 'storeTransfer'])->name('inventory.transfers.store');
    Route::get('/inventory/adjustments', [InventoryController::class, 'adjustments'])->name('inventory.adjustments');
    Route::post('/inventory/adjustments', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjustments.store');

    // Mobile Exchange & Used Phones
    Route::get('/exchange', [ExchangeController::class, 'index'])->name('exchange.index');
    Route::get('/exchange/create', [ExchangeController::class, 'create'])->name('exchange.create');
    Route::post('/exchange', [ExchangeController::class, 'store'])->name('exchange.store');
    Route::post('/exchange/{id}/approve', [ExchangeController::class, 'approve'])->name('exchange.approve');
    Route::post('/exchange/{id}/reject', [ExchangeController::class, 'reject'])->name('exchange.reject');
    Route::post('/exchange/used-device/{id}', [ExchangeController::class, 'updateUsedDevice'])->name('exchange.used-device.update');

    // Repairs & Service Center
    Route::get('/repairs', [RepairJobController::class, 'index'])->name('repairs.index');
    Route::get('/repairs/create', [RepairJobController::class, 'create'])->name('repairs.create');
    Route::post('/repairs', [RepairJobController::class, 'store'])->name('repairs.store');
    Route::post('/repairs/technicians', [RepairJobController::class, 'storeTechnician'])->name('repairs.technicians.store');
    Route::get('/repairs/{id}', [RepairJobController::class, 'show'])->name('repairs.show');
    Route::post('/repairs/{id}/status', [RepairJobController::class, 'updateStatus'])->name('repairs.status');
    Route::post('/repairs/{id}/add-item', [RepairJobController::class, 'addItem'])->name('repairs.add-item');
    Route::delete('/repairs/{id}/items/{itemId}', [RepairJobController::class, 'removeItem'])->name('repairs.remove-item');
    Route::get('/repairs/{id}/print', [RepairJobController::class, 'print'])->name('repairs.print');

    // Legacy Warranty Tracking URL redirects to storefront
    Route::redirect('/warranty', '/shop')->name('warranty.index');

    // Expenses & Accounting
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
    Route::get('/accounting/journal', [AccountingController::class, 'journalEntries'])->name('accounting.journal');
    Route::get('/accounting/cash-register', [AccountingController::class, 'cashRegister'])->name('accounting.cash-register');
    Route::post('/accounting/cash-register/open', [AccountingController::class, 'openRegister'])->name('accounting.cash-register.open');
    Route::post('/accounting/cash-register/{id}/close', [AccountingController::class, 'closeRegister'])->name('accounting.cash-register.close');

    // Customers CRM
    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::resource('customers', CustomerController::class);

    // Reports & Analytics
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('/reports/profitability', [ReportController::class, 'profitability'])->name('reports.profitability');
    Route::get('/reports/gst', [ReportController::class, 'gst'])->name('reports.gst');

    // Tenant & Branch Settings
    Route::get('/settings/company', [SettingController::class, 'company'])->name('settings.company');
    Route::post('/settings/company', [SettingController::class, 'updateCompany'])->name('settings.company.update');
    Route::get('/settings/branches', [SettingController::class, 'branches'])->name('settings.branches');
    Route::post('/settings/branches', [SettingController::class, 'storeBranch'])->name('settings.branches.store');
    Route::post('/settings/branches/{id}/main', [SettingController::class, 'setMainBranch'])->name('settings.branches.main');
    Route::delete('/settings/branches/{id}', [SettingController::class, 'destroyBranch'])->name('settings.branches.destroy');
    Route::get('/settings/users', [SettingController::class, 'users'])->name('settings.users');
    Route::post('/settings/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
});

// SaaS Super Admin
Route::middleware(['auth'])->prefix('superadmin')->group(function () {
    Route::get('/', [SuperAdminController::class, 'dashboard'])->name('superadmin.dashboard');
    Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('superadmin.tenants');
    Route::post('/tenants/{id}', [SuperAdminController::class, 'updateTenantStatus'])->name('superadmin.tenants.update');
    Route::get('/plans', [SuperAdminController::class, 'plans'])->name('superadmin.plans');
    Route::post('/plans', [SuperAdminController::class, 'storePlan'])->name('superadmin.plans.store');
});

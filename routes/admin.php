<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourierController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DeliverySlotController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\HomepageSectionController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PostalCodeRuleController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\ShippingZoneController;
use App\Http\Controllers\Admin\SupplierController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth:admin', 'admin.active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)
        ->middleware('permission:dashboard.view,admin')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('permission:admins.view,admin')->group(function (): void {
        Route::get('/admins', [AdminUserController::class, 'index'])->name('admins.index');
    });
    Route::middleware('permission:admins.create,admin')->group(function (): void {
        Route::get('/admins/create', [AdminUserController::class, 'create'])->name('admins.create');
        Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');
    });
    Route::middleware('permission:admins.update,admin')->group(function (): void {
        Route::get('/admins/{admin}/edit', [AdminUserController::class, 'edit'])->name('admins.edit');
        Route::put('/admins/{admin}', [AdminUserController::class, 'update'])->name('admins.update');
    });
    Route::middleware('permission:admins.delete,admin')->group(function (): void {
        Route::delete('/admins/{admin}', [AdminUserController::class, 'destroy'])->name('admins.destroy');
    });

    Route::get('/activity', [ActivityLogController::class, 'index'])
        ->middleware('permission:activity.view,admin')
        ->name('activity.index');

    Route::middleware('permission:roles.view,admin')->group(function (): void {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    });
    Route::middleware('permission:roles.create,admin')->group(function (): void {
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    });
    Route::middleware('permission:roles.update,admin')->group(function (): void {
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:customers.view,admin')->group(function (): void {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    });
    Route::middleware('permission:customers.update,admin')->group(function (): void {
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    });

    Route::get('/settings', [SettingController::class, 'index'])
        ->middleware('permission:settings.view,admin')
        ->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])
        ->middleware('permission:settings.update,admin')
        ->name('settings.update');

    Route::middleware('permission:categories.view,admin')->group(function (): void {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    });
    Route::middleware('permission:categories.create,admin')->group(function (): void {
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    });
    Route::middleware('permission:categories.update,admin')->group(function (): void {
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    });
    Route::middleware('permission:categories.delete,admin')->group(function (): void {
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('permission:products.view,admin')->group(function (): void {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/attributes', [AttributeController::class, 'index'])->name('attributes.index');
    });
    Route::middleware('permission:products.create,admin')->group(function (): void {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/variants/create', [ProductVariantController::class, 'create'])->name('products.variants.create');
        Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::get('/attributes/create', [AttributeController::class, 'create'])->name('attributes.create');
        Route::post('/attributes', [AttributeController::class, 'store'])->name('attributes.store');
    });
    Route::middleware('permission:products.update,admin')->group(function (): void {
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::get('/products/{product}/variants/{variant}/edit', [ProductVariantController::class, 'edit'])->name('products.variants.edit');
        Route::put('/products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])->name('products.variants.update');
        Route::post('/products/suggest-price', [ProductController::class, 'suggestPrice'])->name('products.suggest-price');
        Route::get('/attributes/{attribute}/edit', [AttributeController::class, 'edit'])->name('attributes.edit');
        Route::put('/attributes/{attribute}', [AttributeController::class, 'update'])->name('attributes.update');
    });
    Route::middleware('permission:products.delete,admin')->group(function (): void {
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::delete('/products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])->name('products.variants.destroy');
        Route::delete('/attributes/{attribute}', [AttributeController::class, 'destroy'])->name('attributes.destroy');
    });

    Route::middleware('permission:countries.view,admin')->group(function (): void {
        Route::get('/countries', [CountryController::class, 'index'])->name('countries.index');
    });
    Route::middleware('permission:countries.create,admin')->group(function (): void {
        Route::get('/countries/create', [CountryController::class, 'create'])->name('countries.create');
        Route::post('/countries', [CountryController::class, 'store'])->name('countries.store');
    });
    Route::middleware('permission:countries.update,admin')->group(function (): void {
        Route::get('/countries/{country}/edit', [CountryController::class, 'edit'])->name('countries.edit');
        Route::put('/countries/{country}', [CountryController::class, 'update'])->name('countries.update');
    });
    Route::middleware('permission:countries.delete,admin')->group(function (): void {
        Route::delete('/countries/{country}', [CountryController::class, 'destroy'])->name('countries.destroy');
    });

    Route::middleware('permission:currencies.view,admin')->group(function (): void {
        Route::get('/currencies', [CurrencyController::class, 'index'])->name('currencies.index');
    });
    Route::middleware('permission:currencies.create,admin')->group(function (): void {
        Route::get('/currencies/create', [CurrencyController::class, 'create'])->name('currencies.create');
        Route::post('/currencies', [CurrencyController::class, 'store'])->name('currencies.store');
    });
    Route::middleware('permission:currencies.update,admin')->group(function (): void {
        Route::get('/currencies/{currency}/edit', [CurrencyController::class, 'edit'])->name('currencies.edit');
        Route::put('/currencies/{currency}', [CurrencyController::class, 'update'])->name('currencies.update');
        Route::post('/currencies/{currency}/rates', [CurrencyController::class, 'storeRate'])->name('currencies.rates.store');
    });
    Route::middleware('permission:currencies.delete,admin')->group(function (): void {
        Route::delete('/currencies/{currency}', [CurrencyController::class, 'destroy'])->name('currencies.destroy');
    });

    Route::middleware('permission:inventory.view,admin')->group(function (): void {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock'])->name('inventory.low-stock');
        Route::get('/inventory/ledger', [InventoryController::class, 'ledger'])->name('inventory.ledger');
        Route::get('/inventory/movement', [InventoryController::class, 'createMovement'])->name('inventory.movement.create');
    });
    Route::middleware('permission:inventory.create,admin')->group(function (): void {
        Route::post('/inventory/stock-in', [InventoryController::class, 'storeIn'])->name('inventory.stock-in');
        Route::post('/inventory/stock-out', [InventoryController::class, 'storeOut'])->name('inventory.stock-out');
    });
    Route::middleware('permission:inventory.adjust,admin')->group(function (): void {
        Route::post('/inventory/adjust', [InventoryController::class, 'storeAdjust'])->name('inventory.adjust');
    });
    Route::middleware('permission:inventory.update,admin')->group(function (): void {
        Route::post('/inventory/transfer', [InventoryController::class, 'storeTransfer'])->name('inventory.transfer');
        Route::patch('/inventory/balances/{balance}/threshold', [InventoryController::class, 'updateThreshold'])->name('inventory.threshold');
    });

    Route::middleware('permission:suppliers.create,admin')->group(function (): void {
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    });
    Route::middleware('permission:suppliers.view,admin')->group(function (): void {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    });
    Route::middleware('permission:suppliers.update,admin')->group(function (): void {
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    });
    Route::middleware('permission:suppliers.delete,admin')->group(function (): void {
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
    });
    Route::middleware('permission:suppliers.view,admin')->group(function (): void {
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    });

    Route::middleware('permission:purchases.create,admin')->group(function (): void {
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    });
    Route::middleware('permission:purchases.view,admin')->group(function (): void {
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/reports', [PurchaseController::class, 'reports'])->name('purchases.reports');
    });
    Route::middleware('permission:purchases.update,admin')->group(function (): void {
        Route::get('/purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('/purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
        Route::post('/purchases/{purchase}/mark-ordered', [PurchaseController::class, 'markOrdered'])->name('purchases.mark-ordered');
        Route::get('/purchases/{purchase}/receive', [PurchaseController::class, 'receiveForm'])->name('purchases.receive.create');
        Route::post('/purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive.store');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    });
    Route::middleware('permission:purchases.view,admin')->group(function (): void {
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    });

    Route::middleware('permission:orders.view,admin')->group(function (): void {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    });
    Route::middleware('permission:orders.update,admin')->group(function (): void {
        Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/payment-status', [OrderController::class, 'updatePaymentStatus'])->name('orders.payment-status');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/notes', [OrderController::class, 'storeNote'])->name('orders.notes.store');
        Route::post('/orders/{order}/tracking', [OrderController::class, 'updateTracking'])->name('orders.tracking');
    });
    Route::middleware('permission:orders.refund,admin')->group(function (): void {
        Route::post('/orders/{order}/refunds', [OrderController::class, 'storeRefund'])->name('orders.refunds.store');
    });

    Route::middleware('permission:orders.view,admin')->group(function (): void {
        Route::get('/orders/{order}/shipments', [ShipmentController::class, 'index'])->name('orders.shipments.index');
    });
    Route::middleware('permission:orders.dispatch,admin')->group(function (): void {
        Route::post('/orders/{order}/shipments', [ShipmentController::class, 'store'])->name('orders.shipments.store');
        Route::post('/orders/{order}/shipments/{shipment}/tracking', [ShipmentController::class, 'attachTracking'])->name('orders.shipments.tracking');
        Route::post('/orders/{order}/shipments/{shipment}/book', [ShipmentController::class, 'book'])->name('orders.shipments.book');
        Route::post('/orders/{order}/shipments/{shipment}/events', [ShipmentController::class, 'storeEvent'])->name('orders.shipments.events.store');
    });

    Route::middleware('permission:shipping.view,admin')->group(function (): void {
        Route::get('/shipping', [ShippingMethodController::class, 'index'])->name('shipping.methods.index');
        Route::get('/shipping/methods/{method}', [ShippingMethodController::class, 'show'])->name('shipping.methods.show');
        Route::get('/shipping/postal-codes', [PostalCodeRuleController::class, 'index'])->name('shipping.postal-codes.index');
        Route::get('/shipping/couriers', [CourierController::class, 'index'])->name('shipping.couriers.index');
        Route::get('/shipping/delivery-slots', [DeliverySlotController::class, 'index'])->name('shipping.delivery-slots.index');
        Route::get('/shipping/zones/{zone}/edit', [ShippingZoneController::class, 'edit'])->name('shipping.zones.edit');
    });
    Route::middleware('permission:shipping.create,admin')->group(function (): void {
        Route::post('/shipping/methods', [ShippingMethodController::class, 'store'])->name('shipping.methods.store');
        Route::post('/shipping/methods/{method}/rates', [ShippingMethodController::class, 'storeRate'])->name('shipping.methods.rates.store');
        Route::post('/shipping/zones', [ShippingZoneController::class, 'store'])->name('shipping.zones.store');
        Route::post('/shipping/postal-codes', [PostalCodeRuleController::class, 'store'])->name('shipping.postal-codes.store');
        Route::post('/shipping/postal-codes/import', [PostalCodeRuleController::class, 'import'])->name('shipping.postal-codes.import');
        Route::post('/shipping/couriers', [CourierController::class, 'store'])->name('shipping.couriers.store');
        Route::post('/shipping/delivery-slots', [DeliverySlotController::class, 'store'])->name('shipping.delivery-slots.store');
    });
    Route::middleware('permission:shipping.update,admin')->group(function (): void {
        Route::put('/shipping/methods/{method}', [ShippingMethodController::class, 'update'])->name('shipping.methods.update');
        Route::put('/shipping/zones/{zone}', [ShippingZoneController::class, 'update'])->name('shipping.zones.update');
        Route::put('/shipping/couriers/{courier}', [CourierController::class, 'update'])->name('shipping.couriers.update');
        Route::put('/shipping/delivery-slots/{deliverySlot}', [DeliverySlotController::class, 'update'])->name('shipping.delivery-slots.update');
    });
    Route::middleware('permission:shipping.delete,admin')->group(function (): void {
        Route::delete('/shipping/methods/{method}/rates/{rate}', [ShippingMethodController::class, 'destroyRate'])->name('shipping.methods.rates.destroy');
        Route::delete('/shipping/postal-codes/{postalCode}', [PostalCodeRuleController::class, 'destroy'])->name('shipping.postal-codes.destroy');
        Route::delete('/shipping/delivery-slots/{deliverySlot}', [DeliverySlotController::class, 'destroy'])->name('shipping.delivery-slots.destroy');
    });

    Route::middleware('permission:cms.view,admin')->group(function (): void {
        Route::get('/cms/banners', [BannerController::class, 'index'])->name('cms.banners.index');
        Route::get('/cms/pages', [CmsPageController::class, 'index'])->name('cms.pages.index');
        Route::get('/cms/menus', [MenuController::class, 'index'])->name('cms.menus.index');
        Route::get('/cms/homepage', [HomepageSectionController::class, 'index'])->name('cms.homepage.index');
    });
    Route::middleware('permission:cms.create,admin')->group(function (): void {
        Route::get('/cms/banners/create', [BannerController::class, 'create'])->name('cms.banners.create');
        Route::post('/cms/banners', [BannerController::class, 'store'])->name('cms.banners.store');
        Route::get('/cms/pages/create', [CmsPageController::class, 'create'])->name('cms.pages.create');
        Route::post('/cms/pages', [CmsPageController::class, 'store'])->name('cms.pages.store');
        Route::post('/cms/menus', [MenuController::class, 'store'])->name('cms.menus.store');
        Route::post('/cms/menus/{menu}/items', [MenuController::class, 'storeItem'])->name('cms.menus.items.store');
        Route::post('/cms/homepage', [HomepageSectionController::class, 'store'])->name('cms.homepage.store');
    });
    Route::middleware('permission:cms.update,admin')->group(function (): void {
        Route::get('/cms/banners/{banner}/edit', [BannerController::class, 'edit'])->name('cms.banners.edit');
        Route::put('/cms/banners/{banner}', [BannerController::class, 'update'])->name('cms.banners.update');
        Route::get('/cms/pages/{page}/edit', [CmsPageController::class, 'edit'])->name('cms.pages.edit');
        Route::put('/cms/pages/{page}', [CmsPageController::class, 'update'])->name('cms.pages.update');
        Route::put('/cms/menus/{menu}', [MenuController::class, 'update'])->name('cms.menus.update');
        Route::put('/cms/menus/{menu}/items/{item}', [MenuController::class, 'updateItem'])->name('cms.menus.items.update');
        Route::put('/cms/homepage/{section}', [HomepageSectionController::class, 'update'])->name('cms.homepage.update');
    });
    Route::middleware('permission:cms.delete,admin')->group(function (): void {
        Route::delete('/cms/banners/{banner}', [BannerController::class, 'destroy'])->name('cms.banners.destroy');
        Route::delete('/cms/pages/{page}', [CmsPageController::class, 'destroy'])->name('cms.pages.destroy');
        Route::delete('/cms/menus/{menu}/items/{item}', [MenuController::class, 'destroyItem'])->name('cms.menus.items.destroy');
        Route::delete('/cms/homepage/{section}', [HomepageSectionController::class, 'destroy'])->name('cms.homepage.destroy');
    });

    Route::middleware('permission:blogs.view,admin')->group(function (): void {
        Route::get('/cms/blog', [BlogPostController::class, 'index'])->name('cms.blog.index');
    });
    Route::middleware('permission:blogs.create,admin')->group(function (): void {
        Route::get('/cms/blog/create', [BlogPostController::class, 'create'])->name('cms.blog.create');
        Route::post('/cms/blog', [BlogPostController::class, 'store'])->name('cms.blog.store');
        Route::post('/cms/blog/categories', [BlogPostController::class, 'storeCategory'])->name('cms.blog.categories.store');
    });
    Route::middleware('permission:blogs.update,admin')->group(function (): void {
        Route::get('/cms/blog/{post}/edit', [BlogPostController::class, 'edit'])->name('cms.blog.edit');
        Route::put('/cms/blog/categories/{category}', [BlogPostController::class, 'updateCategory'])->name('cms.blog.categories.update');
        Route::put('/cms/blog/{post}', [BlogPostController::class, 'update'])->name('cms.blog.update');
    });
    Route::middleware('permission:blogs.delete,admin')->group(function (): void {
        Route::delete('/cms/blog/categories/{category}', [BlogPostController::class, 'destroyCategory'])->name('cms.blog.categories.destroy');
        Route::delete('/cms/blog/{post}', [BlogPostController::class, 'destroy'])->name('cms.blog.destroy');
    });

    Route::middleware('permission:coupons.view,admin')->group(function (): void {
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
    });
    Route::middleware('permission:coupons.create,admin')->group(function (): void {
        Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
    });
    Route::middleware('permission:coupons.update,admin')->group(function (): void {
        Route::get('/coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
        Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
    });
    Route::middleware('permission:coupons.delete,admin')->group(function (): void {
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });

    Route::middleware('permission:reviews.view,admin')->group(function (): void {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    });
    Route::middleware('permission:reviews.update,admin')->group(function (): void {
        Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('reviews.reject');
    });
    Route::middleware('permission:reviews.delete,admin')->group(function (): void {
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    Route::middleware('permission:enquiries.view,admin')->group(function (): void {
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
    });
    Route::middleware('permission:enquiries.update,admin')->group(function (): void {
        Route::put('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
    });

    Route::middleware('permission:reports.view,admin')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });
    Route::middleware('permission:reports.export,admin')->group(function (): void {
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});

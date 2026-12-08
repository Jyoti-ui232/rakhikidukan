<?php

use App\Http\Controllers\Storefront\Account\AddressController as AccountAddressController;
use App\Http\Controllers\Storefront\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Storefront\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Storefront\Account\ProfileController as AccountProfileController;
use App\Http\Controllers\Storefront\Auth\EmailVerificationController;
use App\Http\Controllers\Storefront\Auth\ForgotPasswordController;
use App\Http\Controllers\Storefront\Auth\LoginController;
use App\Http\Controllers\Storefront\Auth\RegisterController;
use App\Http\Controllers\Storefront\Auth\ResetPasswordController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogueController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\CountryLandingController;
use App\Http\Controllers\Storefront\BlogController;
use App\Http\Controllers\Storefront\CmsPageController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Storefront\PaymentController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ReviewController;
use App\Http\Controllers\Storefront\RobotsController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\ShoppingContextController;
use App\Http\Controllers\Storefront\SitemapController;
use App\Http\Controllers\Storefront\WishlistController;
use App\Http\Controllers\Webhooks\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/pages/{page:slug}', [CmsPageController::class, 'show'])->name('pages.show');

Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('products.reviews.store');
Route::get('/send-rakhi-to-{country:slug}', [CountryLandingController::class, 'show'])
    ->name('countries.landing');

Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:8,1')
    ->name('contact.store');

Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])
    ->middleware('throttle:60,1')
    ->name('search.suggestions');
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.store');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])
    ->middleware('throttle:20,1')
    ->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])
    ->middleware('throttle:20,1')
    ->name('cart.coupon.destroy');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])
    ->middleware('throttle:60,1')
    ->name('cart.items.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])
    ->middleware('throttle:60,1')
    ->name('cart.items.destroy');
Route::post('/cart/{product:slug}', [CartController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('cart.store');

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');
Route::get('/checkout/pay/{order:order_number}', [PaymentController::class, 'show'])
    ->name('checkout.pay');
Route::post('/checkout/pay/{order:order_number}/verify', [PaymentController::class, 'verify'])
    ->middleware('throttle:20,1')
    ->name('checkout.pay.verify');
Route::get('/checkout/confirmation/{order:order_number}', [CheckoutController::class, 'confirmation'])
    ->name('checkout.confirmation');

Route::post('/webhooks/razorpay', RazorpayWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.razorpay');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/wishlist/{product:slug}', [WishlistController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('wishlist.store');
Route::post('/wishlist/{product:slug}/toggle', [WishlistController::class, 'toggle'])
    ->middleware('throttle:60,1')
    ->name('wishlist.toggle');
Route::delete('/wishlist/{product:slug}', [WishlistController::class, 'destroy'])
    ->middleware('throttle:60,1')
    ->name('wishlist.destroy');
Route::post('/shopping-context', [ShoppingContextController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('storefront.context.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified', 'user.active'])->prefix('account')->name('account.')->group(function (): void {
    Route::get('/', AccountDashboardController::class)->name('dashboard');
    Route::get('/profile', [AccountProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [AccountProfileController::class, 'update'])->name('profile.update');
    Route::get('/addresses', [AccountAddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [AccountAddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{address}', [AccountAddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AccountAddressController::class, 'destroy'])->name('addresses.destroy');
    Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_number}', [AccountOrderController::class, 'show'])->name('orders.show');
});

<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\CustomOrderController;
use App\Controllers\HomeController;
use App\Controllers\NewsletterController;
use App\Controllers\PageController;
use App\Controllers\PaymentProofController;
use App\Controllers\ReviewController;
use App\Controllers\SeoController;
use App\Controllers\TrackingController;
use App\Middleware\CsrfMiddleware;
use App\Middleware\CustomerAuthMiddleware;

/** @var \App\Core\Router $router */

// Storefront & Marketing Tracking Links
$router->get('/', [HomeController::class, 'index']);
$router->get('/r/{slug}', [HomeController::class, 'trackLink']);

// Catalog & Product Pages
$router->get('/shop', [CatalogController::class, 'shop']);
$router->get('/category/{slug}', [CatalogController::class, 'category']);
$router->get('/product/{slug}', [CatalogController::class, 'product']);
$router->post('/product/{slug}/review', [ReviewController::class, 'submit'], [CsrfMiddleware::class]);

// Cart & Checkout (Advance Bank Transfer Only — No COD)
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add'], [CsrfMiddleware::class]);
$router->post('/cart/update', [CartController::class, 'update'], [CsrfMiddleware::class]);
$router->post('/cart/remove', [CartController::class, 'remove'], [CsrfMiddleware::class]);
$router->post('/cart/coupon/apply', [CartController::class, 'applyCoupon'], [CsrfMiddleware::class]);
$router->post('/cart/coupon/remove', [CartController::class, 'removeCoupon'], [CsrfMiddleware::class]);
$router->post('/currency/switch', [CartController::class, 'switchCurrency'], [CsrfMiddleware::class]);

$router->get('/checkout', [CheckoutController::class, 'index']);
$router->post('/checkout', [CheckoutController::class, 'placeOrder'], [CsrfMiddleware::class]);
$router->get('/order-confirmation/{orderNumber}', [CheckoutController::class, 'confirmation']);
$router->post('/payment-proof', [PaymentProofController::class, 'submit'], [CsrfMiddleware::class]);

// Order Tracking
$router->get('/track-order', [TrackingController::class, 'index']);
$router->post('/track-order', [TrackingController::class, 'index'], [CsrfMiddleware::class]);

// Custom Made Bespoke Commissions & Quotations
$router->get('/custom-made', [CustomOrderController::class, 'index']);
$router->post('/custom-made/submit', [CustomOrderController::class, 'submit'], [CsrfMiddleware::class]);
$router->post('/custom-made/lookup', [CustomOrderController::class, 'lookup'], [CsrfMiddleware::class]);
$router->get('/custom-made/status/{token}', [CustomOrderController::class, 'status']);
$router->post('/custom-made/status/{token}/accept', [CustomOrderController::class, 'accept'], [CsrfMiddleware::class]);
$router->post('/custom-made/status/{token}/decline', [CustomOrderController::class, 'decline'], [CsrfMiddleware::class]);

// Customer Auth & Account
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], [CsrfMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'sendResetLink'], [CsrfMiddleware::class]);
$router->get('/reset-password', [AuthController::class, 'showResetForm']);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], [CsrfMiddleware::class]);

$router->get('/account', [AccountController::class, 'index'], [CustomerAuthMiddleware::class]);
$router->get('/account/orders/{orderNumber}', [AccountController::class, 'orderDetail'], [CustomerAuthMiddleware::class]);
$router->post('/account/profile', [AccountController::class, 'updateProfile'], [CustomerAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/account/address/save', [AccountController::class, 'saveAddress'], [CustomerAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/account/address/delete', [AccountController::class, 'deleteAddress'], [CustomerAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/account/complaint/submit', [AccountController::class, 'submitComplaint'], [CustomerAuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/wishlist', [AccountController::class, 'wishlist']);
$router->post('/wishlist/toggle', [AccountController::class, 'toggleWishlist'], [CsrfMiddleware::class]);

// CMS Pages, Wholesale, Contact, FAQ, Complaints & Newsletter
$router->get('/about', [PageController::class, 'about']);
$router->get('/wholesale', [PageController::class, 'wholesale']);
$router->get('/contact', [PageController::class, 'contact']);
$router->get('/faq', [PageController::class, 'faq']);
$router->get('/complaint', [PageController::class, 'complaint']);
$router->post('/complaint/submit', [PageController::class, 'submitComplaint'], [CsrfMiddleware::class]);
$router->post('/inquiry/submit', [PageController::class, 'submitInquiry'], [CsrfMiddleware::class]);
$router->get('/refund-policy', function () { \App\Core\Response::redirect('/page/refund-policy'); });
$router->get('/terms-and-conditions', function () { \App\Core\Response::redirect('/page/terms-and-conditions'); });
$router->get('/privacy-policy', function () { \App\Core\Response::redirect('/page/privacy-policy'); });
$router->get('/return-exchange-policy', function () { \App\Core\Response::redirect('/page/return-exchange-policy'); });
$router->get('/shipping-policy', function () { \App\Core\Response::redirect('/page/shipping-policy'); });
$router->get('/return-refund-policy', function () { \App\Core\Response::redirect('/page/return-refund-policy'); });
$router->get('/payment-policy', function () { \App\Core\Response::redirect('/page/payment-policy'); });
$router->get('/returns', function () { \App\Core\Response::redirect('/page/return-exchange-policy'); });
$router->get('/terms', function () { \App\Core\Response::redirect('/page/terms-and-conditions'); });
$router->get('/privacy', function () { \App\Core\Response::redirect('/page/privacy-policy'); });
$router->get('/shipping', function () { \App\Core\Response::redirect('/page/shipping-policy'); });
$router->get('/page/{slug}', [PageController::class, 'showPage']);
$router->get('/article/{slug}', [PageController::class, 'article']);
$router->post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'], [CsrfMiddleware::class]);

// SEO Endpoints
$router->get('/sitemap.xml', [SeoController::class, 'sitemapXml']);
$router->get('/robots.txt', [SeoController::class, 'robotsTxt']);


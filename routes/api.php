<?php
declare(strict_types=1);

use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\SupportController;
use App\Middleware\CsrfMiddleware;

/** @var \App\Core\Router $router */

$router->get('/api/product/{slug}', [CatalogController::class, 'quickView']);
$router->get('/api/cart/summary', [CartController::class, 'summary']);
$router->get('/api/checkout/quote', [CheckoutController::class, 'quoteShipping']);

// AI Customer Support & Live Chat Real-Time API
$router->get('/api/support/bootstrap', [SupportController::class, 'bootstrap']);
$router->post('/api/support/bootstrap', [SupportController::class, 'bootstrap'], [CsrfMiddleware::class]);
$router->get('/api/support/history', [SupportController::class, 'listHistory']);
$router->get('/api/support/poll', [SupportController::class, 'poll']);
$router->get('/api/support/products', [SupportController::class, 'searchProducts']);
$router->post('/api/support/message', [SupportController::class, 'sendMessage'], [CsrfMiddleware::class]);
$router->post('/api/support/upload', [SupportController::class, 'uploadAttachment'], [CsrfMiddleware::class]);
$router->post('/api/support/handoff', [SupportController::class, 'requestHandoff'], [CsrfMiddleware::class]);
$router->post('/api/support/typing', [SupportController::class, 'typing'], [CsrfMiddleware::class]);
$router->post('/api/support/language', [SupportController::class, 'setLanguage'], [CsrfMiddleware::class]);
$router->post('/api/support/share-product', [SupportController::class, 'shareProduct'], [CsrfMiddleware::class]);
$router->post('/api/support/rating', [SupportController::class, 'submitRating'], [CsrfMiddleware::class]);
$router->post('/api/support/new', [SupportController::class, 'resetConversation'], [CsrfMiddleware::class]);


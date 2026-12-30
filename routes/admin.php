<?php
declare(strict_types=1);

use App\Controllers\Admin\AdminAuthController;
use App\Controllers\Admin\AdminUserController;
use App\Controllers\Admin\AnimationController;
use App\Controllers\Admin\ArticleController;
use App\Controllers\Admin\BannerController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\CmsController;
use App\Controllers\Admin\CouponController;
use App\Controllers\Admin\CustomOrderController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExpenseController;
use App\Controllers\Admin\FinanceController;
use App\Controllers\Admin\InquiryController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\PaymentController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ReviewController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\SupportController;
use App\Controllers\Admin\TrackingLinkController;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PermissionMiddleware;

/** @var \App\Core\Router $router */

$auth = AdminAuthMiddleware::class;
$csrf = CsrfMiddleware::class;
$perm = fn(string $p): array => [$auth, [PermissionMiddleware::class, $p]];
$permPost = fn(string $p): array => [$auth, $csrf, [PermissionMiddleware::class, $p]];

// Admin Setup & Auth
$router->get('/admin/setup', [AdminAuthController::class, 'showSetup']);
$router->post('/admin/setup', [AdminAuthController::class, 'completeSetup'], [$csrf]);
$router->get('/admin/login', [AdminAuthController::class, 'showLogin']);
$router->post('/admin/login', [AdminAuthController::class, 'login'], [$csrf]);
$router->post('/admin/logout', [AdminAuthController::class, 'logout'], [$auth, $csrf]);

// Overview
$router->get('/admin', [DashboardController::class, 'index'], $perm('overview.dashboard'));
$router->get('/admin/analytics', [DashboardController::class, 'analytics'], $perm('overview.analytics'));

// Catalog
$router->get('/admin/products', [ProductController::class, 'index'], $perm('catalog.view'));
$router->get('/admin/products/create', [ProductController::class, 'create'], $perm('catalog.manage'));
$router->post('/admin/products/store', [ProductController::class, 'store'], $permPost('catalog.manage'));
$router->get('/admin/products/edit/{id}', [ProductController::class, 'edit'], $perm('catalog.manage'));
$router->post('/admin/products/update/{id}', [ProductController::class, 'update'], $permPost('catalog.manage'));
$router->post('/admin/products/duplicate/{id}', [ProductController::class, 'duplicate'], $permPost('catalog.manage'));
$router->post('/admin/products/toggle/{id}', [ProductController::class, 'toggleActive'], $permPost('catalog.manage'));
$router->post('/admin/products/archive/{id}', [ProductController::class, 'archive'], $permPost('catalog.manage'));
$router->post('/admin/products/restore/{id}', [ProductController::class, 'restore'], $permPost('catalog.manage'));
$router->post('/admin/products/delete/{id}', [ProductController::class, 'destroy'], $permPost('catalog.manage'));
$router->post('/admin/products/image/primary/{imageId}', [ProductController::class, 'setPrimaryImage'], $permPost('catalog.manage'));
$router->post('/admin/products/image/move/{imageId}', [ProductController::class, 'moveImageOrder'], $permPost('catalog.manage'));
$router->post('/admin/products/image/delete/{imageId}', [ProductController::class, 'deleteImage'], $permPost('catalog.manage'));

$router->get('/admin/categories', [CategoryController::class, 'index'], $perm('catalog.view'));
$router->post('/admin/categories/store', [CategoryController::class, 'store'], $permPost('catalog.manage'));
$router->post('/admin/categories/update/{id}', [CategoryController::class, 'update'], $permPost('catalog.manage'));
$router->post('/admin/categories/toggle/{id}', [CategoryController::class, 'toggle'], $permPost('catalog.manage'));
$router->post('/admin/categories/delete/{id}', [CategoryController::class, 'delete'], $permPost('catalog.manage'));

$router->get('/admin/inventory', [ProductController::class, 'inventory'], $perm('catalog.inventory'));
$router->post('/admin/inventory/adjust', [ProductController::class, 'adjustInventory'], $permPost('catalog.inventory'));

$router->get('/admin/reviews', [ReviewController::class, 'index'], $perm('catalog.reviews'));
$router->post('/admin/reviews/moderate/{id}', [ReviewController::class, 'moderate'], $permPost('catalog.reviews'));

// Sales & Payments
$router->get('/admin/orders', [OrderController::class, 'index'], $perm('sales.orders.view'));
$router->get('/admin/custom-orders', [CustomOrderController::class, 'index'], $perm('sales.orders.view'));
$router->get('/admin/custom-orders/{id}', [CustomOrderController::class, 'detail'], $perm('sales.orders.view'));
$router->post('/admin/custom-orders/{id}/quote', [CustomOrderController::class, 'sendQuote'], $permPost('sales.orders.manage'));
$router->post('/admin/custom-orders/{id}/cancel', [CustomOrderController::class, 'cancel'], $permPost('sales.orders.manage'));
$router->get('/admin/orders/export/csv', [OrderController::class, 'exportCsv'], $perm('sales.orders.view'));
$router->get('/admin/orders/{id}', [OrderController::class, 'detail'], $perm('sales.orders.view'));
$router->post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus'], $permPost('sales.orders.manage'));
$router->post('/admin/orders/{id}/delete', [OrderController::class, 'deleteUnconfirmed'], $permPost('sales.orders.manage'));
$router->post('/admin/orders/{id}/shipment', [OrderController::class, 'saveShipment'], $permPost('sales.orders.manage'));
$router->post('/admin/orders/{id}/notes', [OrderController::class, 'updateNotes'], $permPost('sales.orders.manage'));
$router->get('/admin/orders/{id}/invoice', [OrderController::class, 'printInvoice'], $perm('sales.orders.view'));
$router->get('/admin/orders/{id}/invoice.pdf', [OrderController::class, 'pdfInvoice'], $perm('sales.orders.view'));
$router->get('/admin/orders/{id}/packing-slip', [OrderController::class, 'printPackingSlip'], $perm('sales.orders.view'));
$router->get('/admin/orders/{id}/packing-slip.pdf', [OrderController::class, 'pdfPackingSlip'], $perm('sales.orders.view'));

$router->get('/admin/payments', [PaymentController::class, 'index'], $perm('sales.orders.view'));
$router->get('/admin/payments/verification', [PaymentController::class, 'verificationQueue'], $perm('sales.payments.verify'));
$router->post('/admin/payments/{id}/verify', [PaymentController::class, 'verify'], $permPost('sales.payments.verify'));
$router->post('/admin/payments/{id}/reject', [PaymentController::class, 'reject'], $permPost('sales.payments.verify'));
$router->get('/admin/payment-proofs/{id}', [PaymentController::class, 'viewProtectedProof'], $perm('sales.payments.verify'));

$router->get('/admin/customers', [CustomerController::class, 'index'], $perm('sales.customers'));
$router->get('/admin/customers/{id}', [CustomerController::class, 'detail'], $perm('sales.customers'));
$router->post('/admin/customers/{id}/toggle', [CustomerController::class, 'toggleActive'], $permPost('sales.customers'));

$router->get('/admin/refunds', [PaymentController::class, 'refunds'], $perm('sales.refunds'));
$router->post('/admin/refunds/store', [PaymentController::class, 'processRefund'], $permPost('sales.refunds'));

// Finance & Profit & Loss
$router->get('/admin/finance/profit-loss', [FinanceController::class, 'pnl'], $perm('finance.view'));
$router->get('/admin/finance/revenue', [FinanceController::class, 'revenue'], $perm('finance.view'));
$router->get('/admin/finance/profitability', [FinanceController::class, 'profitability'], $perm('finance.view'));
$router->get('/admin/finance/exports', [FinanceController::class, 'exports'], $perm('finance.export'));
$router->post('/admin/finance/adjustments/store', [FinanceController::class, 'addAdjustment'], $permPost('finance.expenses'));
$router->get('/admin/finance/pnl/export/pdf', [FinanceController::class, 'exportPnlPdf'], $perm('finance.export'));
$router->get('/admin/finance/pnl/export/csv', [FinanceController::class, 'exportPnlCsv'], $perm('finance.export'));
$router->get('/admin/finance/profitability/export/csv', [FinanceController::class, 'exportProductProfitabilityCsv'], $perm('finance.export'));
$router->get('/admin/finance/expenses/export/csv', [FinanceController::class, 'exportExpensesCsv'], $perm('finance.export'));

$router->get('/admin/finance/expenses', [ExpenseController::class, 'index'], $perm('finance.expenses'));
$router->post('/admin/finance/expenses/store', [ExpenseController::class, 'store'], $permPost('finance.expenses'));
$router->post('/admin/finance/expenses/delete/{id}', [ExpenseController::class, 'delete'], $permPost('finance.expenses'));
$router->get('/admin/finance/expenses/receipt/{id}', [ExpenseController::class, 'viewReceipt'], $perm('finance.expenses'));

// Marketing & Tracking Links
$router->get('/admin/marketing/tracking-links', [TrackingLinkController::class, 'index'], $perm('marketing.links'));
$router->post('/admin/marketing/tracking-links/store', [TrackingLinkController::class, 'store'], $permPost('marketing.links'));
$router->get('/admin/marketing/tracking-links/{id}', [TrackingLinkController::class, 'detail'], $perm('marketing.links'));
$router->get('/admin/marketing/tracking-links/{id}/qr.svg', [TrackingLinkController::class, 'qrDownload'], $perm('marketing.links'));
$router->post('/admin/marketing/tracking-links/{id}/toggle', [TrackingLinkController::class, 'toggle'], $permPost('marketing.links'));
$router->post('/admin/marketing/tracking-links/{id}/archive', [TrackingLinkController::class, 'archive'], $permPost('marketing.links'));
$router->get('/admin/marketing/campaign-analytics', [TrackingLinkController::class, 'campaignAnalytics'], $perm('marketing.links'));
$router->get('/admin/marketing/campaign-analytics/export/csv', [TrackingLinkController::class, 'exportCsv'], $perm('marketing.links'));

$router->get('/admin/marketing/coupons', [CouponController::class, 'index'], $perm('marketing.coupons'));
$router->post('/admin/marketing/coupons/store', [CouponController::class, 'store'], $permPost('marketing.coupons'));
$router->post('/admin/marketing/coupons/{id}/toggle', [CouponController::class, 'toggle'], $permPost('marketing.coupons'));
$router->post('/admin/marketing/coupons/{id}/delete', [CouponController::class, 'delete'], $permPost('marketing.coupons'));

$router->get('/admin/marketing/banners', [BannerController::class, 'index'], $perm('marketing.banners'));
$router->post('/admin/marketing/banners/store', [BannerController::class, 'store'], $permPost('marketing.banners'));
$router->post('/admin/marketing/banners/update/{id}', [BannerController::class, 'update'], $permPost('marketing.banners'));
$router->post('/admin/marketing/banners/{id}/toggle', [BannerController::class, 'toggle'], $permPost('marketing.banners'));
$router->post('/admin/marketing/banners/{id}/delete', [BannerController::class, 'delete'], $permPost('marketing.banners'));

$router->get('/admin/marketing/newsletter', [CouponController::class, 'newsletter'], $perm('marketing.newsletter'));
$router->get('/admin/marketing/newsletter/export/csv', [CouponController::class, 'exportNewsletterCsv'], $perm('marketing.newsletter'));

// Website CMS, Media & Inquiries
$router->get('/admin/website/brand', [CmsController::class, 'brand'], $perm('website.cms'));
$router->post('/admin/website/brand/save', [CmsController::class, 'saveBrand'], $permPost('website.cms'));
$router->get('/admin/website/animations', [AnimationController::class, 'index'], $perm('website.cms'));
$router->post('/admin/website/animations/save', [AnimationController::class, 'saveSettings'], $permPost('website.cms'));
$router->post('/admin/website/animations/showcase/add', [AnimationController::class, 'addShowcaseProduct'], $permPost('website.cms'));
$router->post('/admin/website/animations/showcase/order', [AnimationController::class, 'updateShowcaseOrder'], $permPost('website.cms'));
$router->post('/admin/website/animations/showcase/remove/{id}', [AnimationController::class, 'removeShowcaseItem'], $permPost('website.cms'));
$router->post('/admin/website/animations/featured/save', [AnimationController::class, 'saveFeaturedOrdering'], $permPost('website.cms'));
$router->get('/admin/website/articles', [ArticleController::class, 'index'], $perm('website.cms'));
$router->post('/admin/website/articles/settings', [ArticleController::class, 'saveSettings'], $permPost('website.cms'));
$router->post('/admin/website/articles/store', [ArticleController::class, 'store'], $permPost('website.cms'));
$router->post('/admin/website/articles/update/{id}', [ArticleController::class, 'update'], $permPost('website.cms'));
$router->post('/admin/website/articles/{id}/toggle', [ArticleController::class, 'toggle'], $permPost('website.cms'));
$router->post('/admin/website/articles/{id}/delete', [ArticleController::class, 'delete'], $permPost('website.cms'));
$router->get('/admin/website/homepage', [CmsController::class, 'homepage'], $perm('website.cms'));
$router->post('/admin/website/homepage/save/{id}', [CmsController::class, 'saveSection'], $permPost('website.cms'));
$router->get('/admin/website/pages', [CmsController::class, 'pages'], $perm('website.cms'));
$router->post('/admin/website/pages/save', [CmsController::class, 'savePage'], $permPost('website.cms'));
$router->get('/admin/website/seo', [CmsController::class, 'seo'], $perm('website.cms'));
$router->post('/admin/website/seo/save', [CmsController::class, 'saveSeo'], $permPost('website.cms'));
$router->post('/admin/website/seo/redirect/store', [CmsController::class, 'addRedirect'], $permPost('website.cms'));
$router->post('/admin/website/seo/redirect/delete/{id}', [CmsController::class, 'deleteRedirect'], $permPost('website.cms'));
$router->get('/admin/website/social', [CmsController::class, 'social'], $perm('website.cms'));
$router->post('/admin/website/social/save', [CmsController::class, 'saveSocial'], $permPost('website.cms'));
$router->post('/admin/website/social/platform/add', [CmsController::class, 'addPlatform'], $permPost('website.cms'));
$router->post('/admin/website/social/platform/{id}/toggle', [CmsController::class, 'togglePlatform'], $permPost('website.cms'));
$router->post('/admin/website/social/platform/{id}/delete', [CmsController::class, 'deletePlatform'], $permPost('website.cms'));

$router->get('/admin/website/media', [MediaController::class, 'index'], $perm('website.media'));
$router->post('/admin/website/media/upload', [MediaController::class, 'upload'], $permPost('website.media'));
$router->post('/admin/website/media/delete/{id}', [MediaController::class, 'delete'], $permPost('website.media'));

$router->get('/admin/website/inquiries', [InquiryController::class, 'index'], $perm('website.inquiries'));
$router->post('/admin/website/inquiries/{id}/update', [InquiryController::class, 'updateStatus'], $permPost('website.inquiries'));
$router->post('/admin/website/inquiries/{id}/moderate', [InquiryController::class, 'moderate'], $permPost('website.inquiries'));

// Configuration & Settings
$router->get('/admin/settings/bank-accounts', [SettingsController::class, 'bankAccounts'], $perm('settings.banking'));
$router->post('/admin/settings/bank-accounts/save', [SettingsController::class, 'saveBankAccount'], $permPost('settings.banking'));
$router->post('/admin/settings/bank-accounts/toggle/{id}', [SettingsController::class, 'toggleBankAccount'], $permPost('settings.banking'));
$router->post('/admin/settings/bank-accounts/delete/{id}', [SettingsController::class, 'deleteBankAccount'], $permPost('settings.banking'));
$router->post('/admin/settings/payment-mode/save', [SettingsController::class, 'savePaymentMode'], $permPost('settings.banking'));

$router->get('/admin/settings/shipping', [SettingsController::class, 'shipping'], $perm('settings.shipping'));
$router->post('/admin/settings/shipping/save', [SettingsController::class, 'saveShippingZone'], $permPost('settings.shipping'));
$router->post('/admin/settings/shipping/delete/{id}', [SettingsController::class, 'deleteShippingZone'], $permPost('settings.shipping'));

$router->get('/admin/settings/currency', [SettingsController::class, 'currency'], $perm('settings.currency'));
$router->post('/admin/settings/currency/save', [SettingsController::class, 'saveCurrency'], $permPost('settings.currency'));
$router->get('/admin/settings/tax', [SettingsController::class, 'tax'], $perm('settings.currency'));
$router->post('/admin/settings/tax/save', [SettingsController::class, 'saveTax'], $permPost('settings.currency'));

$router->get('/admin/settings/users', [AdminUserController::class, 'index'], $perm('settings.users'));
$router->post('/admin/settings/users/store', [AdminUserController::class, 'store'], $permPost('settings.users'));
$router->post('/admin/settings/users/{id}/toggle', [AdminUserController::class, 'toggle'], $permPost('settings.users'));
$router->post('/admin/settings/roles/{roleId}/permissions', [AdminUserController::class, 'updateRolePermissions'], $permPost('settings.users'));

$router->get('/admin/settings/security', [SettingsController::class, 'security'], $perm('settings.general'));
$router->get('/admin/settings/general', [SettingsController::class, 'general'], $perm('settings.general'));
$router->post('/admin/settings/general/save', [SettingsController::class, 'saveGeneral'], $permPost('settings.general'));
$router->get('/admin/settings/data-management', [SettingsController::class, 'dataManagement'], $perm('settings.general'));
$router->post('/admin/settings/financial/reset', [SettingsController::class, 'resetDemoFinancialData'], $permPost('settings.general'));
$router->post('/admin/settings/data-management/toggle-flag', [SettingsController::class, 'toggleFinancialDemoFlag'], $permPost('settings.general'));
$router->post('/admin/settings/data-management/backup', [SettingsController::class, 'createBackupSnapshot'], $permPost('settings.general'));
$router->get('/admin/settings/data-management/backup/{filename}', [SettingsController::class, 'downloadBackup'], $perm('settings.general'));
$router->get('/admin/settings/demo-data', [SettingsController::class, 'demoData'], $perm('settings.general'));
$router->post('/admin/settings/demo-data/purge', [SettingsController::class, 'purgeDemoData'], $permPost('settings.general'));
$router->post('/admin/settings/demo/purge', [SettingsController::class, 'purgeDemoData'], $permPost('settings.general'));

// Customer Support Inbox & AI Chatbot Studio
$router->get('/admin/support', [SupportController::class, 'index'], $perm('support.inbox'));
$router->get('/admin/support/poll', [SupportController::class, 'poll'], $perm('support.inbox'));
$router->get('/admin/support/notifications', [SupportController::class, 'notifications'], $perm('support.inbox'));
$router->post('/admin/support/presence', [SupportController::class, 'setPresence'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/join', [SupportController::class, 'joinConversation'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/reply', [SupportController::class, 'reply'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/typing', [SupportController::class, 'typing'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/toggle-ai', [SupportController::class, 'toggleAi'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/status', [SupportController::class, 'updateStatus'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/moderate', [SupportController::class, 'moderate'], $permPost('support.inbox'));
$router->post('/admin/support/{id}/note', [SupportController::class, 'addNote'], $permPost('support.inbox'));

$router->get('/admin/csrf-token', [SupportController::class, 'csrfToken'], [$auth]);
$router->get('/admin/support/settings', [SupportController::class, 'settings'], $perm('support.settings'));
$router->post('/admin/support/settings/save', [SupportController::class, 'saveSettings'], $permPost('support.settings'));
$router->post('/admin/support/settings/test-ai', [SupportController::class, 'testAiConnection'], $permPost('support.settings'));
$router->post('/admin/support/faq/save', [SupportController::class, 'saveFaq'], $permPost('support.settings'));
$router->post('/admin/support/faq/{id}/delete', [SupportController::class, 'deleteFaq'], $permPost('support.settings'));
$router->post('/admin/support/doc/save', [SupportController::class, 'saveDoc'], $permPost('support.settings'));
$router->post('/admin/support/doc/{id}/delete', [SupportController::class, 'deleteDoc'], $permPost('support.settings'));
$router->post('/admin/support/quick-reply/save', [SupportController::class, 'saveQuickReply'], $permPost('support.settings'));
$router->post('/admin/support/quick-reply/{id}/delete', [SupportController::class, 'deleteQuickReply'], $permPost('support.settings'));
$router->post('/admin/support/retention/purge', [SupportController::class, 'purgeOldConversations'], $permPost('support.settings'));


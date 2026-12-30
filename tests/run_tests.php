<?php
declare(strict_types=1);

/**
 * WOODLAND BLADE — Automated Integration, Accounting, Attribution & Security Test Suite
 * Run: C:\xampp\php\php.exe tests\run_tests.php
 */

define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'public');

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
require_once APP_ROOT . '/app/Helpers/functions.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Helpers\Security;
use App\Libraries\SimplePdf;
use App\Libraries\SimpleQr;
use App\Models\Product;
use App\Services\AnalyticsService;
use App\Services\AttributionService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\ProfitLossService;

App::boot();

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== WOODLAND BLADE VERIFICATION SUITE ===\n";

// 1. Catalog & Asset Integrity
$catCount = (int) Database::fetchColumn('SELECT COUNT(*) FROM categories WHERE parent_id IS NULL AND is_active = 1');
$prodCount = (int) Database::fetchColumn('SELECT COUNT(*) FROM products WHERE is_active = 1');
assertTrue($catCount >= 10, "At least 10 active top-level categories exist ({$catCount})");
assertTrue($prodCount >= 30, "At least 30 active demonstration products exist ({$prodCount})");

$imgs = Database::fetchAll('SELECT DISTINCT image_path FROM product_images');
$missingImgs = 0;
foreach ($imgs as $im) {
    if (!is_file(public_path($im['image_path']))) {
        $missingImgs++;
        echo "  Missing image: {$im['image_path']}\n";
    }
}
assertTrue($missingImgs === 0, 'Every seeded product image exists on disk (0 broken images)');

// 2. SQL Injection & XSS Safety
$sqliRes = Product::catalogFilter(['q' => "' OR '1'='1'; DROP TABLE orders;--"]);
assertTrue(count($sqliRes['items']) === 0, 'Catalog search safely neutralizes SQL injection payload');
$cleanedHtml = Security::sanitizeHtml('<p onclick="alert(1)">Hello</p><script>alert(9)</script><a href="javascript:evil()">x</a>');
assertTrue(!str_contains($cleanedHtml, '<script>') && !str_contains($cleanedHtml, 'onclick') && !str_contains($cleanedHtml, 'javascript:'), 'Security::sanitizeHtml strips XSS script/events/javascript URI');
assertTrue(Session::verifyCsrf(Session::csrfToken()) && !Session::verifyCsrf('tampered-token'), 'CSRF verification accepts valid token and rejects forged token');

// 3. Pure-PHP PDF & QR Libraries
$pdf = new SimplePdf();
$pdf->brandHeader('TEST DOC', 'SUBTITLE');
$pdfBin = $pdf->output();
assertTrue(str_starts_with($pdfBin, '%PDF-1.4') && str_ends_with(trim($pdfBin), '%%EOF'), 'SimplePdf emits valid PDF-1.4 document binary');
$qr = SimpleQr::svg('https://woodlandblade.com/r/instagram-november', 180);
assertTrue(str_contains($qr, '<svg') && str_contains($qr, '<rect'), 'SimpleQr generates valid inline SVG QR code');

// 4. Create temporary test Admin & test Tracking Link attribution -> Checkout -> Payment Proof -> Verify -> P&L -> Refund -> Cleanup
$createdOrderIds = [];
$createdCustomIds = [];
$createdCustomFiles = [];
$createdAdminId = null;

try {
    $now = gmdate('Y-m-d H:i:s');
    $createdAdminId = (int) Database::insert(
        'INSERT INTO admins (role_id, full_name, email, password_hash, is_active, created_at, updated_at) VALUES (1, ?, ?, ?, 1, ?, ?)',
        ['QA Test Admin', 'qa_test_' . bin2hex(random_bytes(3)) . '@woodlandblade.com', Security::hashPassword('StrongTestPass!123'), $now, $now]
    );

    // Ensure no-COD enforcement
    $cartService = new CartService();
    $cartService->clearCart();
    $normal = $cartService->addItem(1, 2);
    assertTrue($normal['items'][0]['personalization_type'] === 'none' && (float) $normal['items'][0]['personalization_fee'] === 0.0, 'Plain bag items use none with no fee');
    $usSummary = $cartService->getCartSummary('US');
    assertTrue($normal['shipping_amount'] === $usSummary['shipping_amount'] && $normal['grand_total'] === $usSummary['grand_total'],
        'Default guest bag and US checkout show matching shipping and totals');
    $withText = $cartService->addItem(1, 1, null, ['is_personalized' => true, 'type' => 'text', 'text' => '0']);
    assertTrue(count($withText['items']) === 2 && $withText['items'][1]['personalization_text'] === '0'
        && abs($withText['items'][1]['unit_price'] - $normal['items'][0]['unit_price'] - 10) < 0.001, 'Engraving remains distinct and is charged once');
    $excessBlocked = false;
    try {
        $cartService->updateItemQuantity((int) $withText['items'][1]['cart_item_id'], (int) $normal['items'][0]['available_stock']);
    } catch (\InvalidArgumentException) {
        $excessBlocked = true;
    }
    assertTrue($excessBlocked, 'Personalized and plain lines share stock limits');
    $cartService->removeItem((int) $withText['items'][1]['cart_item_id']);
    $blocked = false;
    try {
        $cartService->addItem(1, 1, null, ['is_personalized' => true, 'type' => 'both', 'text' => 'QA']);
    } catch (\InvalidArgumentException) {
        $blocked = true;
    }
    assertTrue($blocked, 'Combined engraving requires a logo as well as text'); // 2x Woodland Classic Damascus Hunting Knife ($165 sale, $72 cost)

    $codBlocked = false;
    try {
        (new CheckoutService())->placeOrder([
            'full_name' => 'COD Test',
            'email' => 'cod@example.com',
            'phone' => '555-0100',
            'shipping_country' => 'US',
            'shipping_city' => 'Denver',
            'shipping_address' => '100 Main St',
            'payment_method' => 'cod',
            'bank_account_id' => 1,
            'age_confirmed' => 1,
        ]);
    } catch (\InvalidArgumentException $e) {
        $codBlocked = str_contains($e->getMessage(), 'Cash on Delivery');
    }
    assertTrue($codBlocked, 'CheckoutService strictly rejects Cash on Delivery (COD)');

    // Record Attribution click on /r/instagram-november
    $reqClick = new Request('GET', '/r/instagram-november', [], [], [], ['REMOTE_ADDR' => '198.51.100.10', 'HTTP_USER_AGENT' => 'Mozilla/5.0 TestBrowser']);
    $attrRes = (new AttributionService())->recordClickAndResolveDestination('instagram-november', $reqClick);
    assertTrue(!empty($attrRes['destination']), 'Tracking link /r/instagram-november resolves and sets attribution');

    // Baseline campaign stats & P&L before test orders
    $today = gmdate('Y-m-d');
    $pnlBefore = (new ProfitLossService())->generateStatement($today, $today)['summary'];
    $prodBefore = Database::fetchOne('SELECT stock_quantity, reserved_quantity FROM products WHERE id = 1');

    // Place Order 1 (Will remain UNPAID / Verification Pending)
    $cartService->clearCart();
    $cartService->addItem(1, 1);
    $orderUnpaid = (new CheckoutService())->placeOrder([
        'full_name' => 'QA Unpaid Client',
        'email' => 'unpaid_qa@example.com',
        'phone' => '555-0199',
        'shipping_country' => 'US',
        'shipping_city' => 'Boise',
        'shipping_address' => '22 Ridge Rd',
        'payment_method' => 'bank_transfer',
        'bank_account_id' => 1,
        'age_confirmed' => 1,
    ]);
    $createdOrderIds[] = (int) $orderUnpaid['id'];
    assertTrue($orderUnpaid['items'][0]['personalization_type'] === 'none' && $cartService->getCartSummary()['item_count'] === 0,
        'Standard checkout writes none and consumes the bag');

    $prodAfterReserve = Database::fetchOne('SELECT stock_quantity, reserved_quantity FROM products WHERE id = 1');
    assertTrue((int) $prodAfterReserve['reserved_quantity'] === (int) $prodBefore['reserved_quantity'] + 1, 'Placing order reserves stock inside transaction');

    // Submit payment proof -> MUST NOT auto-verify!
    $tmpProof = tempnam(sys_get_temp_dir(), 'wb_proof_');
    file_put_contents($tmpProof, "%PDF-1.4\n%MockReceipt\n%%EOF");
    $afterProof = (new PaymentService())->submitPaymentProof((int) $orderUnpaid['id'], [
        'transaction_reference' => 'QA-TXN-UNVERIFIED',
        'payment_date' => $today,
        'sender_name' => 'QA Unpaid Client',
        'bank_account_id' => 1,
    ], [
        'name' => 'receipt.pdf',
        'type' => 'application/pdf',
        'tmp_name' => $tmpProof,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($tmpProof),
    ], '127.0.0.1');
    @unlink($tmpProof);

    assertTrue($afterProof['payment_status'] === 'verification_pending' && (float) $afterProof['amount_paid'] === 0.0, 'Submitting bank proof moves status to verification_pending and NEVER auto-marks paid');
    $proofFile = $afterProof['proofs'][0]['file_path'] ?? '';
    assertTrue($proofFile !== '' && is_file(storage_path($proofFile)) && !is_file(public_path($proofFile)), 'Payment proof stored securely in protected storage outside public/');

    // Confirm P&L Revenue did NOT increase from unpaid order
    $pnlAfterUnpaid = (new ProfitLossService())->generateStatement($today, $today)['summary'];
    assertTrue(abs($pnlAfterUnpaid['net_revenue'] - $pnlBefore['net_revenue']) < 0.01, 'Unverified bank transfer order is EXCLUDED from P&L Net Revenue');

    // Place Order 2 (Will be independently verified by Admin)
    $cartService->clearCart();
    $cartService->addItem(1, 1);
    $orderPaid = (new CheckoutService())->placeOrder([
        'full_name' => 'QA Paid Client',
        'email' => 'paid_qa@example.com',
        'phone' => '555-0200',
        'shipping_country' => 'US',
        'shipping_city' => 'Austin',
        'shipping_address' => '500 Congress Ave',
        'payment_method' => 'bank_transfer',
        'bank_account_id' => 1,
        'age_confirmed' => 1,
    ]);
    $createdOrderIds[] = (int) $orderPaid['id'];

    $paymentId = (int) $orderPaid['payments'][0]['id'];
    $verifiedOrder = (new PaymentService())->verifyPayment($paymentId, (float) $orderPaid['grand_total'], $createdAdminId, 'QA verified wire');
    assertTrue($verifiedOrder['payment_status'] === 'fully_paid' && !empty($verifiedOrder['paid_at']), 'Admin payment verification marks order fully_paid and records paid_at');

    // Verify P&L math increased accurately for Order 2
    $pnlAfterPaid = (new ProfitLossService())->generateStatement($today, $today)['summary'];
    $expectedAddedRev = round((float) $orderPaid['subtotal'] - (float) $orderPaid['discount_amount'] + (float) $orderPaid['shipping_amount'], 2);
    $expectedAddedCogs = round((float) $orderPaid['items'][0]['line_cost_total'], 2);
    assertTrue(abs(($pnlAfterPaid['net_revenue'] - $pnlBefore['net_revenue']) - $expectedAddedRev) < 0.02, 'P&L Net Revenue equals exact verified order revenue');
    assertTrue(abs(($pnlAfterPaid['cogs'] - $pnlBefore['cogs']) - $expectedAddedCogs) < 0.02, 'P&L COGS equals exact historical order-item cost snapshot');

    // Verify P&L arithmetic identity: net_profit == gross_profit - total_operating_expenses + other_income - other_costs
    $calcNet = round($pnlAfterPaid['gross_profit'] - $pnlAfterPaid['total_operating_expenses'] + $pnlAfterPaid['other_income'] - $pnlAfterPaid['other_costs'], 2);
    assertTrue(abs($calcNet - $pnlAfterPaid['net_profit']) < 0.02, 'P&L Net Profit matches exact accounting identity');

    // Verify Tracking Link distinguishes Paid vs Unpaid orders
    $perfList = (new AnalyticsService())->getTrackingLinkPerformance($today, $today);
    $igPerf = null;
    foreach ($perfList as $pl) {
        if ($pl['slug'] === 'instagram-november') {
            $igPerf = $pl;
        }
    }
    assertTrue($igPerf !== null && $igPerf['orders_placed'] >= 2 && $igPerf['orders_awaiting_payment'] >= 1 && $igPerf['paid_orders'] >= 1 && $igPerf['orders_placed'] > $igPerf['paid_orders'], 'Campaign tracking accurately separates placed orders vs awaiting payment vs paid orders');

    // Test Refund with Restock COGS reversal
    $stockPreRefund = (int) Database::fetchColumn('SELECT stock_quantity FROM products WHERE id = 1');
    (new PaymentService())->processRefund((int) $orderPaid['id'], (float) $orderPaid['grand_total'], 'QA return test', true, $createdAdminId, 'REF-QA-1');
    $stockPostRefund = (int) Database::fetchColumn('SELECT stock_quantity FROM products WHERE id = 1');
    $pnlAfterRefund = (new ProfitLossService())->generateStatement($today, $today)['summary'];
    assertTrue($stockPostRefund === $stockPreRefund + 1, 'Refund with restock returns item quantity to inventory');
    assertTrue($pnlAfterRefund['refunds'] >= (float) $orderPaid['grand_total'], 'Refund reduces P&L Net Sales cleanly');

    // Test RBAC Permission separation
    Session::set('admin_user', ['id' => 999, 'role_slug' => 'catalog_editor', 'permissions' => ['catalog.view', 'catalog.manage']]);
    assertTrue(Security::adminHasPermission('catalog.manage') && !Security::adminHasPermission('finance.view') && !Security::adminHasPermission('settings.banking'), 'RBAC blocks non-finance staff from finance and banking permissions');

    // Test Monogram modes, Running Header Banner position, Running Homepage Articles & Etsy/Social platforms
    $monoSvg = brand_monogram_html(['monogram_mode' => 'svg_crest', 'site_name' => 'Woodland Blade']);
    $monoInit = brand_monogram_html(['monogram_mode' => 'initials_badge', 'monogram_initials' => 'WB']);
    assertTrue(str_contains($monoSvg, 'logo-mark.svg') && str_contains($monoInit, '>WB<'), 'Brand monogram helper supports SVG crest and custom initials badge');

    $headerBanner = Database::fetchOne("SELECT position, scroll_speed_pps FROM announcement_banners WHERE id = 1");
    assertTrue($headerBanner && $headerBanner['position'] === 'above_header' && (int) $headerBanner['scroll_speed_pps'] > 0, 'Running promotional banner positioned in header with configurable speed');

    $articles = \App\Models\Article::getActive();
    assertTrue(count($articles) >= 6, 'Running homepage articles seeded and active (' . count($articles) . ')');

    $platforms = \App\Models\SocialPlatform::getEnabled();
    $platKeys = array_column($platforms, 'platform_key');
    assertTrue(in_array('etsy', $platKeys, true) && in_array('instagram', $platKeys, true), 'Etsy Store and social platforms enabled and toggleable');

    // Test Coupon validation & category/min-order enforcement
    $couponSvc = new \App\Services\CouponService();
    $cLow = $couponSvc->validateAndCalculate('WOODLAND25', [['product_id' => 1, 'category_id' => 5, 'line_total' => 100.00]], 100.00);
    $cOk = $couponSvc->validateAndCalculate('WOODLAND25', [['product_id' => 1, 'category_id' => 5, 'line_total' => 200.00]], 200.00);
    assertTrue(!$cLow['valid'] && $cOk['valid'] && $cOk['discount'] === 25.0, 'Coupon enforces minimum order threshold and computes exact fixed discount');

    // Test Partial Deposit Checkout & Shipping Country Restriction
    \App\Models\Setting::setMany(['payment_mode' => 'partial_deposit', 'deposit_type' => 'percentage', 'deposit_value' => '40', 'deposit_min_amount' => '50'], 'payment');
    $cartService->clearCart();
    $cartService->addItem(1, 1);
    $partialSummary = $cartService->getCartSummary('US');
    assertTrue($partialSummary['advance']['mode'] === 'partial_deposit' && $partialSummary['advance']['required_amount'] < $partialSummary['grand_total'], 'Partial advance deposit mode calculates configurable deposit percentage');
    \App\Models\Setting::setMany(['payment_mode' => 'full_advance'], 'payment');

    $shipSvc = new \App\Services\ShippingService();
    $blockedCountry = $shipSvc->calculateForCart('AU', [['name' => 'Restricted Dagger', 'restricted_countries_json' => '["AU"]']], 200.00);
    assertTrue($blockedCountry['allowed'] === false, 'ShippingService blocks destination country when product is restricted');

    // Test Single-Active-Banner-Per-Position guard (no duplicate stacked tickers)
    $renderedTickerHtml = \App\Core\View::partial('partials/announcement_banner', [
        'position' => 'above_header',
        'activeBanners' => [
            ['id' => 99, 'position' => 'above_header', 'messages' => ['FIRST'], 'separator_symbol' => '•', 'scroll_direction' => 'left', 'pause_on_hover' => 1, 'link_type' => 'none', 'bg_color' => '#183A2C', 'text_color' => '#F2EDE4', 'font_size_px' => 12, 'font_weight' => '500', 'scroll_speed_pps' => 60],
            ['id' => 98, 'position' => 'above_header', 'messages' => ['SECOND'], 'separator_symbol' => '•', 'scroll_direction' => 'left', 'pause_on_hover' => 1, 'link_type' => 'none', 'bg_color' => '#183A2C', 'text_color' => '#F2EDE4', 'font_size_px' => 12, 'font_weight' => '500', 'scroll_speed_pps' => 60],
        ],
    ]);
    $tickerCount = substr_count($renderedTickerHtml, 'data-ticker-speed=');
    $liveBanners = \App\Models\Banner::getActiveForStorefront();
    $aboveHeaderCount = count(array_filter($liveBanners, fn($b) => ($b['position'] ?? '') === 'above_header'));
    assertTrue($tickerCount === 1 && $aboveHeaderCount === 1, "Header renders strictly 1 running banner even when multiple rows exist (rendered={$tickerCount}, db_active={$aboveHeaderCount})");

    // Test Light/Dark Theme compiled CSS/JS & Customer Panel controls
    $minCss = (string) @file_get_contents(APP_ROOT . '/public/assets/css/app.min.css');
    $minJs  = (string) @file_get_contents(APP_ROOT . '/public/assets/js/app.min.js');
    $dashTpl = (string) @file_get_contents(APP_ROOT . '/app/Views/storefront/account/dashboard.php');
    $hdrTpl  = (string) @file_get_contents(APP_ROOT . '/app/Views/partials/header.php');
    assertTrue(str_contains($minCss, 'theme-light') && str_contains($minCss, 'wb-keep-dark'), 'Compiled Tailwind CSS includes Light Theme & .wb-keep-dark overrides');
    assertTrue(str_contains($minJs, 'initThemeToggle') && str_contains($minJs, 'is-scrolled'), 'Compiled Storefront JS includes theme toggle and scroll header transitions');
    assertTrue(str_contains($hdrTpl, 'data-theme-toggle') && str_contains($dashTpl, 'data-theme-select'), 'Header & Customer Account Dashboard expose Dark/Light theme switcher controls');

    // Test 3D Mirror Showcase Model, Partial & Luxury Motion Assets
    $showcaseProds = \App\Models\Showcase::getHeroProducts(10);
    assertTrue(count($showcaseProds) >= 5, 'Showcase::getHeroProducts returns active Damascus showroom blades (' . count($showcaseProds) . ')');
    $showcaseHtml = \App\Core\View::partial('partials/hero_mirror_showcase', ['showcaseProducts' => $showcaseProds]);
    assertTrue(
        str_contains($showcaseHtml, 'data-mirror-showcase')
        && str_contains($showcaseHtml, 'wb-mirror-reflect')
        && str_contains($showcaseHtml, 'data-mirror-hud-cart'),
        'Hero 3D mirror showcase partial renders 3D stage, optical mirror reflections & HUD bag action'
    );

    $scJs = (string) @file_get_contents(APP_ROOT . '/public/assets/js/showcase.min.js');
    assertTrue(str_contains($scJs, 'WbMirrorShowcase') && str_contains($minJs, 'initLuxuryMotionSuite'), 'Compiled showcase.min.js and app.min.js include 3D mirror physics & site-wide motion suite');
    assertTrue(str_contains($minCss, 'wb-mirror-reflect') && str_contains($minCss, 'wb-card-tilt') && str_contains($minCss, 'wb-word'), 'Compiled CSS includes 3D mirror optical masks, card tilt & split-word reveal rules');
    App::clearSettingsCache();
    $animSettings = App::settings();
    assertTrue(
        isset($animSettings['showcase_speed_factor'], $animSettings['showcase_style'], $animSettings['showcase_reflection'], $animSettings['anim_intensity']),
        'Animation studio settings (speed, style, reflection, intensity) present in database'
    );
    assertTrue(count(\App\Models\Showcase::allForAdmin()) >= 5 && count(\App\Models\Showcase::featuredList()) >= 5, 'Showcase Admin sequences and featured ordering catalog load cleanly');

    // Test Bespoke Custom-Made Image Upload -> Admin Quotation -> Customer Acceptance -> Order Placement
    $tmpRefImg = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wb_qa_custom_ref.jpg';
    copy(PUBLIC_ROOT . '/assets/images/products/hunting-knife.jpg', $tmpRefImg);
    $customSvc = new \App\Services\CustomOrderService();
    $customReq = $customSvc->createRequest(
        [
            'full_name' => 'QA Collector',
            'email' => 'qa_custom@example.com',
            'phone' => '+15550199999',
            'blade_category' => 'Damascus Sword',
            'title' => 'QA Custom Arming Sword',
            'desired_steel' => '256-layer 1095/15N20',
            'desired_handle' => 'Turkish Walnut',
            'blade_length' => '30 in',
            'quantity' => 1,
            'design_notes' => 'Bespoke pattern-welded arming sword per attached picture.',
            'shipping_country' => 'US',
            'shipping_city' => 'Denver',
            'shipping_address' => '742 Forge Road',
        ],
        [
            'name' => 'ref_sword.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => $tmpRefImg,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpRefImg),
        ]
    );
    @unlink($tmpRefImg);
    $createdCustomIds[] = (int) $customReq['id'];
    $createdCustomFiles[] = $customReq['reference_image_path'];
    assertTrue(
        $customReq['status'] === 'pending_review' && is_file(public_path($customReq['reference_image_path'])),
        'CustomOrderService uploads customer reference picture and initializes pending_review commission'
    );

    $quotedReq = $customSvc->sendQuotation((int) $customReq['id'], [
        'quoted_unit_price' => 420.00,
        'quoted_cost_estimate' => 160.00,
        'quoted_shipping_amount' => 30.00,
        'quoted_tax_amount' => 0.00,
        'quoted_currency_code' => 'USD',
        'quoted_payment_mode' => 'partial_deposit',
        'quoted_advance_amount' => 200.00,
        'quoted_lead_time' => '3 weeks bespoke forging',
        'admin_quote_notes' => 'Confirmed full tang 256-layer forge plan.',
    ], $createdAdminId);
    assertTrue(
        $quotedReq['status'] === 'quoted' && (float) $quotedReq['quoted_total'] === 450.0 && (float) $quotedReq['quoted_advance_amount'] === 200.0,
        'Admin sends itemized custom quotation with deposit terms'
    );

    $convertedOrder = $customSvc->acceptAndPlaceOrder($quotedReq['access_token'], [
        'payment_method' => 'bank_transfer',
        'bank_account_id' => 1,
        'age_confirmed' => '1',
        'customer_decision_notes' => 'Excited to proceed!',
    ]);
    $createdOrderIds[] = (int) $convertedOrder['id'];
    $postAcceptReq = \App\Models\CustomOrder::findDetailed((int) $customReq['id']);
    assertTrue(
        $postAcceptReq['status'] === 'accepted'
        && (int) $postAcceptReq['order_id'] === (int) $convertedOrder['id']
        && (float) $convertedOrder['grand_total'] === 450.0
        && (float) $convertedOrder['required_advance_amount'] === 200.0
        && array_key_exists('product_id', $convertedOrder['items'][0])
        && $convertedOrder['items'][0]['product_id'] === null,
        'Accepting custom quotation automatically converts commission into real advance-bank-transfer order'
    );

    // Test strict cPanel MySQL 8 ONLY_FULL_GROUP_BY compatibility
    $prevSqlMode = (string) Database::fetchColumn('SELECT @@SESSION.sql_mode');
    Database::execute("SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    $bsStrict = Product::getBestSellers(8);
    $pnlStrict = (new ProfitLossService())->generateStatement($today, $today);
    $ovStrict = (new AnalyticsService())->getDashboardOverview($today, $today);
    Database::execute('SET SESSION sql_mode = ?', [$prevSqlMode]);
    assertTrue(
        is_array($bsStrict) && isset($pnlStrict['summary']['net_profit']) && isset($ovStrict['kpis']['total_orders']),
        'Storefront best sellers, P&L & Analytics execute cleanly under strict MySQL 8 ONLY_FULL_GROUP_BY'
    );

    assertTrue(
        is_file(APP_ROOT . '/database/install_full.sql') && filesize(APP_ROOT . '/database/install_full.sql') > 50000,
        'Single-file database/install_full.sql exists and contains full schema + seeds'
    );
    $splitStmts = \App\Services\DatabaseBootstrap::splitSqlStatements("INSERT INTO t VALUES ('a;b;c', 'x\\'y'); -- comment;\nCREATE TABLE z (id INT);");
    assertTrue(
        count($splitStmts) === 2 && str_contains($splitStmts[0], 'a;b;c'),
        'DatabaseBootstrap::splitSqlStatements safely preserves semicolons inside quoted strings & strips comments'
    );

    // 14. DemoDataService summary + scoped deletion (non-destructive snapshot/restore on expenses)
    $demoSummary = \App\Services\DemoDataService::getSummary();
    assertTrue(
        isset($demoSummary['orders'], $demoSummary['products'], $demoSummary['articles'])
        && \App\Services\DemoDataService::totalDemoCount() >= 0,
        'DemoDataService::getSummary exposes per-module demo and preserved live record counts'
    );
    $snapDemoExpenses = Database::fetchAll('SELECT * FROM expenses WHERE is_demo = 1 ORDER BY id ASC');
    if (!empty($snapDemoExpenses)) {
        try {
            $purgeRes = \App\Services\DemoDataService::purge(['expenses']);
            $remExp = (int) Database::fetchColumn('SELECT COUNT(*) FROM expenses WHERE is_demo = 1');
            assertTrue(
                $purgeRes['total_deleted'] === count($snapDemoExpenses) && $remExp === 0,
                'DemoDataService::purge cleanly deletes scoped demo records while keeping other tables intact'
            );
        } finally {
            foreach ($snapDemoExpenses as $er) {
                $cols = array_keys($er);
                $ph = implode(',', array_fill(0, count($cols), '?'));
                $colList = implode(',', array_map(static fn ($c) => "`{$c}`", $cols));
                Database::execute("INSERT IGNORE INTO expenses ({$colList}) VALUES ({$ph})", array_values($er));
            }
        }
    }
} finally {
    // Cleanup temporary QA records so DB stays pristine
    foreach ($createdCustomIds as $cidTmp) {
        Database::execute('DELETE FROM custom_order_requests WHERE id = ?', [$cidTmp]);
    }
    foreach ($createdCustomFiles as $relPath) {
        $absF = public_path($relPath);
        @unlink($absF);
        $thumbF = preg_replace('/(\.[a-z0-9]+)$/i', '_thumb$1', $absF);
        if ($thumbF) @unlink($thumbF);
    }
    foreach ($createdOrderIds as $oid) {
        $proofs = Database::fetchAll('SELECT file_path FROM payment_proofs WHERE order_id = ?', [$oid]);
        foreach ($proofs as $pf) {
            @unlink(storage_path($pf['file_path']));
        }
        Database::execute('DELETE FROM orders WHERE id = ?', [$oid]);
    }
    // Restore demo product 1 stock to clean baseline
    Database::execute('UPDATE products SET stock_quantity = 24, reserved_quantity = 0 WHERE id = 1');
    if ($createdAdminId) {
        Database::execute('DELETE FROM admins WHERE id = ?', [$createdAdminId]);
    }
}

// 15. Settings -> Data Management: Reset Demo Financial Data + Automatic SQL Backup + Product Catalog Preservation
//     (Run after temporary QA test orders are cleaned so Dashboard & P&L reflect purely live records vs zero)
$prodsBeforeReset = (int) Database::fetchColumn('SELECT COUNT(*) FROM products');
$catsBeforeReset  = (int) Database::fetchColumn('SELECT COUNT(*) FROM categories');
$banksBeforeReset = (int) Database::fetchColumn('SELECT COUNT(*) FROM bank_accounts');
$linksBeforeReset = (int) Database::fetchColumn('SELECT COUNT(*) FROM tracking_links');
$liveOrdersBefore = (int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE is_demo = 0');

$snapOrders = Database::fetchAll('SELECT * FROM orders WHERE is_demo = 1 ORDER BY id ASC');
$demoOids = array_map(static fn ($r) => (int) $r['id'], $snapOrders);
$snapItems = !empty($demoOids) ? Database::fetchAll('SELECT * FROM order_items WHERE order_id IN (' . implode(',', $demoOids) . ')') : [];
$snapPayments = !empty($demoOids) ? Database::fetchAll('SELECT * FROM payments WHERE order_id IN (' . implode(',', $demoOids) . ')') : [];
$snapShipments = !empty($demoOids) ? Database::fetchAll('SELECT * FROM shipments WHERE order_id IN (' . implode(',', $demoOids) . ')') : [];
$snapAttrs = !empty($demoOids) ? Database::fetchAll('SELECT * FROM order_attributions WHERE order_id IN (' . implode(',', $demoOids) . ')') : [];
$snapHist = !empty($demoOids) ? Database::fetchAll('SELECT * FROM order_status_history WHERE order_id IN (' . implode(',', $demoOids) . ')') : [];
$snapExpensesReset = Database::fetchAll('SELECT * FROM expenses WHERE is_demo = 1 ORDER BY id ASC');
$snapReserved = Database::fetchAll('SELECT id, reserved_quantity FROM products');
$resetBackupFile = null;

try {
    $resetOutcome = \App\Services\DemoDataService::resetDemoFinancialData(true);
    $resetBackupFile = $resetOutcome['backup']['path'] ?? null;

    assertTrue(
        !empty($resetBackupFile) && is_file($resetBackupFile) && filesize($resetBackupFile) > 5000,
        'Reset Demo Financial Data creates protected SQL database backup prior to deletion'
    );
    assertTrue(
        (int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE is_demo = 1') === 0
        && (int) Database::fetchColumn('SELECT COUNT(*) FROM expenses WHERE is_demo = 1') === 0,
        'Reset Demo Financial Data removes ALL demo orders, payments, refunds & demo P&L expenses'
    );
    assertTrue(
        (int) Database::fetchColumn('SELECT COUNT(*) FROM products') === $prodsBeforeReset
        && (int) Database::fetchColumn('SELECT COUNT(*) FROM categories') === $catsBeforeReset
        && (int) Database::fetchColumn('SELECT COUNT(*) FROM bank_accounts') === $banksBeforeReset
        && (int) Database::fetchColumn('SELECT COUNT(*) FROM tracking_links') === $linksBeforeReset
        && (int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE is_demo = 0') === $liveOrdersBefore,
        'Reset Demo Financial Data strictly preserves ALL products, categories, bank accounts, tracking links & real orders'
    );

    $rStart = gmdate('Y-m-d', strtotime('-29 days'));
    $rEnd = gmdate('Y-m-d');
    $dashAfterReset = (new AnalyticsService())->getDashboardOverview($rStart, $rEnd);
    $pnlAfterReset = (new ProfitLossService())->generateStatement($rStart, $rEnd);
    $expectedLiveGross = (float) Database::fetchColumn(
        "SELECT COALESCE(SUM((subtotal - discount_amount + shipping_amount) * exchange_rate_to_base), 0)
         FROM orders WHERE is_demo = 0 AND paid_at IS NOT NULL AND paid_at BETWEEN ? AND ?
         AND payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND order_status != 'cancelled'",
        [$rStart . ' 00:00:00', $rEnd . ' 23:59:59']
    );
    $expectedLiveRef = (float) Database::fetchColumn(
        "SELECT COALESCE(SUM(r.refund_amount * o.exchange_rate_to_base), 0)
         FROM refunds r JOIN orders o ON o.id = r.order_id
         WHERE o.is_demo = 0 AND r.refunded_at BETWEEN ? AND ?",
        [$rStart . ' 00:00:00', $rEnd . ' 23:59:59']
    );
    $expectedNet = round($expectedLiveGross - $expectedLiveRef, 2);
    assertTrue(
        abs((float) $dashAfterReset['kpis']['verified_revenue'] - $expectedNet) < 0.02
        && abs((float) $pnlAfterReset['summary']['net_revenue'] - $expectedNet) < 0.02,
        'Dashboard KPIs and P&L Statement immediately recalculate from remaining live records (zero demo revenue left)'
    );
} finally {
    $insertRows = static function (string $tbl, array $rows): void {
        foreach ($rows as $r) {
            $cols = array_keys($r);
            $ph = implode(',', array_fill(0, count($cols), '?'));
            $colList = implode(',', array_map(static fn ($c) => "`{$c}`", $cols));
            Database::execute("INSERT IGNORE INTO `{$tbl}` ({$colList}) VALUES ({$ph})", array_values($r));
        }
    };
    $insertRows('orders', $snapOrders);
    $insertRows('order_items', $snapItems);
    $insertRows('payments', $snapPayments);
    $insertRows('shipments', $snapShipments);
    $insertRows('order_attributions', $snapAttrs);
    $insertRows('order_status_history', $snapHist);
    $insertRows('expenses', $snapExpensesReset);
    foreach ($snapReserved as $sr) {
        Database::execute('UPDATE products SET reserved_quantity = ? WHERE id = ?', [$sr['reserved_quantity'], $sr['id']]);
    }
    if ($resetBackupFile && is_file($resetBackupFile)) {
        @unlink($resetBackupFile);
    }
}

// 16. Portable Uploader::detectMimeType (must work with or without fileinfo/\finfo)
$tmpMimeDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wb_mime_test_' . bin2hex(random_bytes(4));
@mkdir($tmpMimeDir, 0775, true);
try {
    $pngTmp = $tmpMimeDir . DIRECTORY_SEPARATOR . 'sample.png';
    $jpgTmp = $tmpMimeDir . DIRECTORY_SEPARATOR . 'sample.jpg';
    $webpTmp = $tmpMimeDir . DIRECTORY_SEPARATOR . 'sample.webp';
    $pdfTmp = $tmpMimeDir . DIRECTORY_SEPARATOR . 'sample.pdf';
    $badTmp = $tmpMimeDir . DIRECTORY_SEPARATOR . 'fake.png';
    file_put_contents($pngTmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    file_put_contents($jpgTmp, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9");
    file_put_contents($webpTmp, "RIFF\x1A\x00\x00\x00WEBPVP8 \x0E\x00\x00\x00\x30\x01\x00\x9D\x01\x2A\x01\x00\x01\x00\x00\x00");
    file_put_contents($pdfTmp, "%PDF-1.4\n%%EOF\n");
    file_put_contents($badTmp, "<?php echo 'not-an-image';");

    assertTrue(
        \App\Helpers\Uploader::detectMimeType($pngTmp) === 'image/png'
        && \App\Helpers\Uploader::detectMimeType($jpgTmp) === 'image/jpeg'
        && \App\Helpers\Uploader::detectMimeType($webpTmp) === 'image/webp'
        && \App\Helpers\Uploader::detectMimeType($pdfTmp) === 'application/pdf'
        && \App\Helpers\Uploader::detectMimeType($badTmp) !== 'image/png',
        'Uploader::detectMimeType reliably identifies image/PDF formats and rejects disguised scripts'
    );
} finally {
    foreach ([$pngTmp ?? '', $jpgTmp ?? '', $webpTmp ?? '', $pdfTmp ?? '', $badTmp ?? ''] as $tf) {
        if ($tf && is_file($tf)) @unlink($tf);
    }
    @rmdir($tmpMimeDir);
}

// 17. Below-Navigation Social Media & Etsy Storefront Strip Helpers
$allEnabledSocial = \App\Models\SocialPlatform::getEnabled();
$defaultBarItems = header_social_platforms($allEnabledSocial, []);
$barKeysDefault = array_map(static fn ($r) => $r['platform_key'], $defaultBarItems);
$disabledBarItems = header_social_platforms($allEnabledSocial, ['social_bar_enabled' => '0']);
assertTrue(
    in_array('instagram', $barKeysDefault, true)
    && in_array('facebook', $barKeysDefault, true)
    && in_array('pinterest', $barKeysDefault, true)
    && in_array('etsy', $barKeysDefault, true)
    && empty($disabledBarItems)
    && str_contains(social_brand_icon('instagram'), '<svg')
    && str_contains(social_brand_icon('facebook'), '<svg')
    && str_contains(social_brand_icon('pinterest'), '<svg')
    && str_contains(social_brand_icon('etsy'), '<svg'),
    'Below-navigation Social & Etsy strip resolves official channels and renders authentic SVG icons cleanly'
);

// 18. AI Customer Support & Live Admin Chat Services
$encSecret = 'sk-test-woodland-999999';
$cipherSecret = \App\Helpers\Security::encryptSecret($encSecret);
assertTrue(
    $cipherSecret !== '' && $cipherSecret !== $encSecret && \App\Helpers\Security::decryptSecret($cipherSecret) === $encSecret,
    'Security::encryptSecret/decryptSecret cleanly protects server-side AI credentials'
);
assertTrue(
    \App\Services\SupportAiService::normalizeModelForProvider('gemini', 'gpt-4o-mini') === 'gemini-3.1-flash-lite'
    && \App\Services\SupportAiService::normalizeModelForProvider('gemini', 'gemini-2.0-flash') === 'gemini-3.1-flash-lite'
    && \App\Services\SupportAiService::normalizeModelForProvider('gemini', 'gemini-3.5-flash-lite') === 'gemini-3.5-flash-lite'
    && \App\Services\SupportAiService::normalizeModelForProvider('openai', 'gemini-3.1-flash-lite') === 'gpt-4o-mini',
    'SupportAiService::normalizeModelForProvider safely resolves provider-compatible and non-retired model IDs'
);

$chatSvc = new \App\Services\SupportChatService();
$aiSvc = new \App\Services\SupportAiService($chatSvc);
$qaConv = $chatSvc->getOrCreateConversation(null, 'en', '/', true, \App\Services\ChatContact::parse('Test Customer', 'chat@example.com', 'US', '2025550123'));
$qaConvId = (int) $qaConv['id'];
try {
    $resProd = $aiSvc->respondToCustomer($qaConv, 'Tell me price of Damascus Hunting Knife');
    $prodReplyText = $resProd['messages'][0]['body'] ?? '';
    $hasProductCard = false;
    foreach ($resProd['messages'] ?? [] as $mItem) {
        if (($mItem['message_type'] ?? '') === 'product_card') {
            $hasProductCard = true;
            break;
        }
    }
    assertTrue(!empty($resProd['responded']) && $hasProductCard && str_contains($prodReplyText, '$'), 'SupportAiService queries real catalog DB and returns grounded product card & price');

    $resTrackUnverified = $aiSvc->respondToCustomer($qaConv, 'Where is order WB-251109-1001');
    $trackText = $resTrackUnverified['messages'][0]['body'] ?? '';
    assertTrue(str_contains(strtolower($trackText), 'email'), 'SupportAiService enforces customer email verification before disclosing order status');

    $resEscalation = $aiSvc->respondToCustomer($qaConv, 'I want to negotiate a wholesale discount pricing');
    assertTrue(!empty($resEscalation['escalated']) && str_contains($resEscalation['messages'][0]['body'] ?? '', 'transfer your conversation'), 'SupportAiService detects wholesale negotiation trigger and activates smart handoff');

    $resEnglishOnly = $aiSvc->respondToCustomer($qaConv, 'دمشقی چاقو کی قیمت کیا ہے؟');
    assertTrue(($resEnglishOnly['messages'][0]['metadata']['language'] ?? '') === 'en', 'SupportAiService operates strictly in English after Urdu option removal');

    $chatSvc->requestHumanHandoff($qaConv, 'QA Tester', 'qatest@example.com', '03001234567', 'Need bulk quote');
    $convAfterHandoff = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [$qaConvId]);
    $resPaused = $aiSvc->respondToCustomer($convAfterHandoff, 'Are you still there?');
    assertTrue(!empty($convAfterHandoff['ai_paused']) && empty($resPaused['responded']), 'Human handover pauses automated AI replies until explicitly reactivated by admin');
} finally {
    Database::execute('DELETE FROM support_conversations WHERE id = ?', [$qaConvId]);
}

echo "\n=== SUMMARY: {$passed} PASSED, {$failed} FAILED ===\n";
exit($failed > 0 ? 1 : 0);


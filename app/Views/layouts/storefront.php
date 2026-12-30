<?php
$settings = $siteSettings ?? [];
$siteName = $settings['site_name'] ?? 'Woodland Blade';
$title = $pageTitle ?? ($siteName . ' | Handcrafted Damascus Steel');
$desc = $metaDescription ?? 'Handmade Damascus steel knives, swords, daggers, axes, and luxury blades crafted at Woodland Blade.';
$canonical = $canonicalUrl ?? full_url($currentPath ?? '/');
$ogImg = $ogImage ?? full_url($settings['seo_og_default_image'] ?? 'assets/images/hero/hero-damascus.jpg');
$favicon = !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : asset('assets/images/brand/logo-mark.svg');
$cur = active_currency();
$robotsContent = (($settings['seo_robots_index'] ?? '1') === '1') ? 'index, follow' : 'noindex, nofollow';
$keywords = $metaKeywords ?? ($settings['seo_keywords'] ?? '');
$googleVerify = $settings['seo_google_verification'] ?? '';
$themeCookie = ($_COOKIE['wb_theme'] ?? 'dark') === 'light' ? 'light' : 'dark';
?>
<!doctype html>
<html lang="en" class="<?= $themeCookie === 'light' ? 'theme-light' : 'theme-dark dark' ?> scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>
    (function(){try{var t=localStorage.getItem('wb_theme');if(t==='light'||t==='dark'){var h=document.documentElement;h.classList.remove('theme-light','theme-dark','dark');h.classList.add(t==='light'?'theme-light':'theme-dark','dark');if(t==='light')h.classList.remove('dark');}}catch(e){}})();
  </script>
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <?php if ($keywords !== ''): ?><meta name="keywords" content="<?= e($keywords) ?>"><?php endif; ?>
  <meta name="robots" content="<?= e($robotsContent) ?>">
  <?php if ($googleVerify !== ''): ?><meta name="google-site-verification" content="<?= e($googleVerify) ?>"><?php endif; ?>
  <link rel="canonical" href="<?= e($canonical) ?>">
  <link rel="icon" href="<?= e($favicon) ?>">

  <?php if (!empty($isHomePage)): ?>
  <script type="application/ld+json"><?= json_encode([
      '@context' => 'https://schema.org',
      '@graph' => [
          [
              '@type' => 'Organization',
              'name' => $siteName,
              'url' => full_url('/'),
              'logo' => full_url('assets/images/brand/logo-mark.svg'),
              'sameAs' => array_values(array_filter(array_map(fn($p) => $p['url'] ?? '', $enabledPlatforms ?? []))),
          ],
          [
              '@type' => 'WebSite',
              'name' => $siteName,
              'url' => full_url('/'),
              'potentialAction' => [
                  '@type' => 'SearchAction',
                  'target' => full_url('/shop') . '?q={search_term_string}',
                  'query-input' => 'required name=search_term_string',
              ],
          ],
      ],
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <?php endif; ?>

  <!-- Open Graph & Social -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($siteName) ?>">
  <meta property="og:title" content="<?= e($title) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:image" content="<?= e($ogImg) ?>">
  <meta name="twitter:card" content="summary_large_image">

  <!-- Luxury Editorial Fonts (Non-blocking swap + system fallbacks) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">

  <!-- Compiled Production Tailwind CSS -->
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.min.css')) ?>">

  <?php if (!empty($extraHeadHtml)): ?>
    <?= $extraHeadHtml ?>
  <?php endif; ?>
</head>
<body class="bg-obsidian text-champagne antialiased selection:bg-gold/30 selection:text-champagne">
  <!-- Luxury Motion Suite Chrome -->
  <div id="wb-scroll-progress" aria-hidden="true"></div>
  <div id="wb-cursor-glow" aria-hidden="true"></div>

  <!-- Unified Sticky/Fixed Header Shell (Running Header Banner + Navigation Bar) -->
  <?= \App\Core\View::partial('partials/header', ['isHomePage' => !empty($isHomePage)]) ?>

  <?php if (empty($isHomePage)): ?>
    <!-- Premium Social Media & Official Etsy Store Strip Directly Below Navigation Bar -->
    <?= \App\Core\View::partial('partials/social_strip', ['isHeroEmbedded' => false]) ?>
  <?php endif; ?>

  <!-- Flash Messages -->
  <?php
    $flashSuccess = flash('success');
    $flashError = flash('error');
    $flashInfo = flash('info');
  ?>
  <?php if ($flashSuccess || $flashError || $flashInfo): ?>
    <div class="wb-container relative z-40 <?= !empty($isHomePage) ? 'pt-28 -mb-16' : 'pt-4 pb-2' ?>">
      <?php if ($flashSuccess): ?>
        <div class="mb-3 flex items-center gap-3 rounded-xl border border-emerald-500/40 bg-forest-dark/90 px-4 py-3 text-sm text-emerald-100 shadow-luxury">
          <?= icon('check-circle', 'w-5 h-5 text-emerald-400 shrink-0') ?>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="mb-3 flex items-center gap-3 rounded-xl border border-red-500/40 bg-red-950/90 px-4 py-3 text-sm text-red-100 shadow-luxury">
          <?= icon('alert', 'w-5 h-5 text-red-400 shrink-0') ?>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>
      <?php if ($flashInfo): ?>
        <div class="mb-3 flex items-center gap-3 rounded-xl border border-gold/40 bg-graphite/95 px-4 py-3 text-sm text-champagne shadow-luxury">
          <?= icon('alert', 'w-5 h-5 text-gold shrink-0') ?>
          <span><?= e($flashInfo) ?></span>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <main id="main-content" class="min-h-[65vh] overflow-x-clip">
    <?= $content ?>
  </main>

  <!-- Footer -->
  <?= \App\Core\View::partial('partials/footer') ?>

  <!-- Global Drawers, Modals & Luxury Support Chat Widget -->
  <?= \App\Core\View::partial('partials/mini_cart_drawer') ?>
  <?= \App\Core\View::partial('partials/quick_view_modal') ?>
  <?= \App\Core\View::partial('partials/chat_widget') ?>

  <!-- Toast Notification Stack -->
  <div id="wb-toast-stack" class="pointer-events-none fixed bottom-20 right-4 sm:right-6 z-[70] flex max-w-sm flex-col gap-2.5"></div>

  <?php
    $animSet = array_merge($settings, $animOverrides ?? []);
    $wbAnimPayload = [
        'entrances' => ($animSet['anim_entrances_enabled'] ?? '1') === '1',
        'intensity' => $animSet['anim_intensity'] ?? 'luxury',
        'parallax' => ($animSet['anim_parallax'] ?? '1') === '1',
        'cardTilt' => ($animSet['anim_card_tilt'] ?? '1') === '1',
        'magnetic' => ($animSet['anim_magnetic_buttons'] ?? '1') === '1',
        'cursorGlow' => ($animSet['anim_cursor_glow'] ?? '1') === '1',
    ];
  ?>
  <script>
    window.WB_BASE_URL = <?= json_encode(url('/')) ?>;
    window.WB_CSRF = <?= json_encode(csrf_token()) ?>;
    window.WB_CURRENCY = <?= json_encode($cur) ?>;
    window.WB_ANIM = <?= json_encode($wbAnimPayload) ?>;
  </script>
  <script src="<?= e(asset('assets/js/showcase.min.js')) ?>" defer></script>
  <script src="<?= e(asset('assets/js/app.min.js')) ?>?v=quote2" defer></script>
  <script src="<?= e(asset('assets/js/chat.min.js')) ?>?v=contact1" defer></script>
</body>
</html>


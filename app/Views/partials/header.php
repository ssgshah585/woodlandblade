<?php
$settings = $siteSettings ?? [];
$siteName = $settings['site_name'] ?? 'Woodland Blade';
$tagline = $settings['monogram_tagline'] ?? 'Damascus Steel Atelier';
$cats = $navCategories ?? [];
$cartCount = (int) ($cartSummary['item_count'] ?? 0);
$wishCount = count($wishlistIds ?? []);
$transparent = !empty($isHomePage);
$cur = active_currency();
$curPath = (string) ($currentPath ?? '/');
$currencies = \App\Core\Database::fetchAll('SELECT currency_code, symbol FROM currency_rates WHERE is_active = 1 ORDER BY is_default DESC, currency_code ASC');
$currentCustomer = $currentCustomer ?? (isset($customer) ? $customer : (\App\Core\Session::get('customer_id') ? \App\Models\Customer::find((int) \App\Core\Session::get('customer_id')) : null));
?>
<header
  id="wb-header"
  data-transparent="<?= $transparent ? '1' : '0' ?>"
  class="<?= $transparent ? 'fixed top-0 inset-x-0' : 'sticky top-0 bg-obsidian/95 backdrop-blur-md border-b border-gold/20' ?> z-50 transition-all duration-300"
>
  <!-- Running Announcement Banner in Header -->
  <?= \App\Core\View::partial('partials/announcement_banner', ['position' => 'above_header']) ?>

  <div class="relative w-full">
    <!-- Far-Left Corner Menu Trigger Across Desktop, Tablet & Mobile -->
    <button
      id="wb-mobile-menu-btn"
      type="button"
      aria-label="Open Navigation Menu"
      aria-expanded="false"
      aria-controls="wb-mobile-drawer"
      class="wb-menu-trigger wb-nav-text wb-sheen absolute left-2.5 sm:left-4 lg:left-3 xl:left-4 top-1/2 -translate-y-1/2 z-20 h-9 w-9 sm:w-auto sm:px-3 lg:w-9 lg:px-0 min-[1420px]:w-auto min-[1420px]:px-3.5 justify-center text-[10px] font-semibold uppercase tracking-[0.2em] text-champagne shrink-0"
    >
      <span class="wb-menu-bars" aria-hidden="true">
        <span class="wb-menu-bar wb-menu-bar--1"></span>
        <span class="wb-menu-bar wb-menu-bar--2"></span>
        <span class="wb-menu-bar wb-menu-bar--3"></span>
      </span>
      <span class="hidden sm:inline lg:hidden min-[1420px]:inline">Menu</span>
    </button>

    <div class="wb-container flex h-16 sm:h-20 items-center justify-between gap-2 lg:gap-4">
      <!-- Brand Crest & Monogram Lockup (Vertically Aligned with Hero Banner Writings on Desktop) -->
      <div id="wb-brand-group" class="flex items-center shrink-0 min-w-0 pl-10 sm:pl-[86px] lg:pl-0">
        <a id="wb-brand-link" href="<?= e(url('/')) ?>" class="flex items-center gap-1.5 sm:gap-2.5 group shrink-0 min-w-0">
          <?= brand_monogram_html($settings, 'h-7 w-7 sm:h-9 sm:w-9 2xl:h-10 2xl:w-10 shrink-0 transition-transform duration-300 group-hover:scale-105') ?>
          <div class="min-w-0">
            <span class="wb-nav-text block font-serif text-[13px] sm:text-[15px] 2xl:text-lg font-semibold tracking-[0.06em] sm:tracking-[0.09em] 2xl:tracking-[0.14em] text-champagne uppercase whitespace-nowrap"><?= e($siteName) ?></span>
            <?php if ($tagline !== ''): ?>
              <span class="wb-nav-sub hidden sm:block text-[8px] 2xl:text-[9px] tracking-[0.16em] 2xl:tracking-[0.24em] text-gold uppercase whitespace-nowrap"><?= e($tagline) ?></span>
            <?php endif; ?>
          </div>
        </a>
      </div>

    <!-- Desktop Primary Floating Command Pill Navigation -->
    <nav id="wb-desktop-nav" class="wb-nav-pill hidden lg:flex items-center justify-center gap-0.5 xl:gap-1 shrink-0" aria-label="Primary Navigation">
      <a href="<?= e(url('/')) ?>" class="wb-nav-link wb-nav-text <?= $curPath === '/' ? 'is-current' : '' ?>">Home</a>
      <a href="<?= e(url('/shop')) ?>" class="wb-nav-link wb-nav-text <?= str_starts_with($curPath, '/shop') ? 'is-current' : '' ?>">Shop</a>

      <!-- Atelier Categories Mega Dropdown -->
      <div class="relative group py-1">
        <button type="button" class="wb-nav-link wb-nav-text <?= str_starts_with($curPath, '/category/') ? 'is-current' : '' ?>">
          <span>Categories</span>
          <?= icon('chevron-down', 'w-3.5 h-3.5 transition-transform duration-200 group-hover:rotate-180') ?>
        </button>
        <div class="invisible opacity-0 translate-y-3 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-200 absolute left-1/2 -translate-x-1/2 top-full pt-2.5 w-[600px] z-50">
          <div class="wb-keep-dark relative overflow-hidden rounded-2xl border border-gold/30 bg-obsidian/95 p-6 shadow-luxury backdrop-blur-2xl">
            <div class="damascus-pattern pointer-events-none absolute inset-0 opacity-35"></div>
            <div class="relative z-10 flex items-center justify-between border-b border-white/10 pb-3 mb-4">
              <div>
                <p class="wb-label text-[10px]">Hand-Forged Disciplines</p>
                <p class="text-xs text-silver mt-0.5">Pattern-welded blades curated by craft category</p>
              </div>
              <a href="<?= e(url('/shop')) ?>" class="text-[11px] font-semibold uppercase tracking-wider text-gold hover:text-gold-light">Explore All &rarr;</a>
            </div>
            <div class="relative z-10 grid grid-cols-2 gap-2.5">
              <?php foreach ($cats as $cat): ?>
                <a href="<?= e(url('/category/' . $cat['slug'])) ?>" class="group/item flex items-center justify-between rounded-xl border border-white/10 bg-graphite/65 px-3.5 py-2.5 text-xs text-champagne hover:border-gold/50 hover:bg-forest-dark/45 hover:text-gold transition">
                  <span class="font-medium truncate pr-2"><?= e($cat['name']) ?></span>
                  <span class="inline-flex items-center gap-1.5 text-[10px] text-silver/70 group-hover/item:text-gold shrink-0">
                    <span><?= (int) $cat['product_count'] ?></span>
                    <?= icon('arrow-right', 'w-3 h-3 opacity-0 -translate-x-1 group-hover/item:opacity-100 group-hover/item:translate-x-0 transition-all') ?>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
            <div class="relative z-10 mt-4 border-t border-white/10 pt-3 flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <div class="flex flex-wrap items-center gap-3">
                <a href="<?= e(url('/shop?sort=newest')) ?>" class="text-silver hover:text-gold transition">New Arrivals</a>
                <a href="<?= e(url('/shop?bestseller=1')) ?>" class="text-silver hover:text-gold transition">Best Sellers</a>
                <a href="<?= e(url('/wholesale')) ?>" class="text-silver hover:text-gold transition">Wholesale</a>
              </div>
              <div class="flex items-center gap-3">
                <a href="<?= e(url('/custom-made')) ?>" class="text-champagne hover:text-gold transition">Custom Commission &rarr;</a>
                <a href="<?= e(url('/track-order')) ?>" class="text-silver hover:text-gold transition">Track Order</a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <a href="<?= e(url('/shop?sort=newest')) ?>" class="wb-nav-link wb-nav-text hidden xl:inline-flex">New Arrivals</a>
      <a href="<?= e(url('/shop?bestseller=1')) ?>" class="wb-nav-link wb-nav-text hidden 2xl:inline-flex">Best Sellers</a>
      <a href="<?= e(url('/custom-made')) ?>" class="wb-nav-link wb-nav-text <?= str_starts_with($curPath, '/custom-made') ? 'is-current' : '' ?>">Custom Made</a>
      <a href="<?= e(url('/about')) ?>" class="wb-nav-link wb-nav-text hidden xl:inline-flex <?= $curPath === '/about' ? 'is-current' : '' ?>">About</a>
      <a href="<?= e(url('/wholesale')) ?>" class="wb-nav-link wb-nav-text hidden 2xl:inline-flex <?= $curPath === '/wholesale' ? 'is-current' : '' ?>">Wholesale</a>
      <a href="<?= e(url('/contact')) ?>" class="wb-nav-link wb-nav-text hidden xl:inline-flex <?= $curPath === '/contact' ? 'is-current' : '' ?>">Contact</a>
    </nav>

    <!-- Elevated Glass Utility Capsule -->
    <div id="wb-header-utils" class="wb-util-capsule wb-nav-text flex items-center gap-0.5 shrink-0">
      <?php if (count($currencies) > 1): ?>
      <form action="<?= e(url('/currency/switch')) ?>" method="post" class="hidden sm:block pl-0.5">
        <?= csrf_field() ?>
        <select name="currency" onchange="this.form.submit()" aria-label="Currency" class="rounded-full border border-gold/25 bg-obsidian/70 px-2 py-1 text-[10px] font-semibold tracking-wider text-gold focus:border-gold focus:outline-none cursor-pointer">
          <?php foreach ($currencies as $c): ?>
            <option value="<?= e($c['currency_code']) ?>" <?= $cur === $c['currency_code'] ? 'selected' : '' ?>><?= e($c['currency_code']) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php endif; ?>

      <button type="button" data-theme-toggle aria-label="Switch Light or Dark Theme" title="Toggle Light / Dark Theme" class="wb-util-btn h-7 w-7 sm:h-8 sm:w-8 2xl:h-9 2xl:w-9">
        <span data-theme-icon-sun class="hidden"><?= icon('sun', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?></span>
        <span data-theme-icon-moon><?= icon('moon', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?></span>
      </button>

      <button type="button" data-open-search aria-label="Search Products" class="wb-util-btn h-7 w-7 sm:h-8 sm:w-8 2xl:h-9 2xl:w-9">
        <?= icon('search', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
      </button>

      <a href="<?= e(url($currentCustomer ? '/account' : '/login')) ?>" aria-label="Account" class="hidden sm:inline-flex wb-util-btn h-8 w-8 2xl:h-9 2xl:w-9">
        <?= icon('user', 'w-4 h-4') ?>
      </a>

      <a href="<?= e(url('/wishlist')) ?>" aria-label="Wishlist" class="relative wb-util-btn h-7 w-7 sm:h-8 sm:w-8 2xl:h-9 2xl:w-9">
        <?= icon('heart', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
        <span data-wishlist-badge class="<?= $wishCount > 0 ? '' : 'hidden' ?> absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-forest px-1 text-[9px] font-bold text-white border border-gold/50"><?= $wishCount ?></span>
      </a>

      <button type="button" data-open-mini-cart aria-label="Open Shopping Cart" class="relative wb-util-btn h-7 w-7 sm:h-8 sm:w-8 2xl:h-9 2xl:w-9">
        <?= icon('cart', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
        <span data-cart-badge class="<?= $cartCount > 0 ? '' : 'hidden' ?> absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-gold px-1 text-[9px] font-bold text-obsidian shadow transition-transform"><?= $cartCount ?></span>
      </button>
    </div>
  </div>
  </div>
</header>

<!-- Search Overlay Modal -->
<div id="wb-search-modal" class="hidden fixed inset-0 z-[65] flex items-start justify-center bg-black/80 p-4 pt-24 backdrop-blur-md">
  <div class="w-full max-w-2xl rounded-2xl border border-gold/30 bg-graphite p-6 shadow-luxury">
    <div class="flex items-center justify-between mb-4">
      <span class="wb-label">Search Damascus Archive</span>
      <button type="button" data-close-search class="rounded-full p-1 text-silver hover:bg-white/10 hover:text-gold transition"><?= icon('close', 'w-5 h-5') ?></button>
    </div>
    <form action="<?= e(url('/shop')) ?>" method="get" class="flex gap-3">
      <input type="text" name="q" placeholder="Search by knife name, SKU, blade steel, or handle wood..." class="wb-input flex-1">
      <button type="submit" class="wb-btn-primary text-xs">Search</button>
    </form>
  </div>
</div>

<!-- Left-Aligned Futuristic Atelier Command Drawer (Desktop & Mobile) -->
<div id="wb-mobile-drawer" class="hidden fixed inset-0 z-[65]">
  <div data-close-mobile-menu class="wb-drawer-backdrop absolute inset-0 bg-black/75 backdrop-blur-md"></div>
  <div class="wb-drawer-panel wb-keep-dark relative mr-auto flex h-full max-h-[100dvh] w-[340px] sm:w-[400px] max-w-[90vw] flex-col overflow-hidden border-r border-gold/25 bg-obsidian shadow-[20px_0_60px_rgba(0,0,0,0.85)]">
    <!-- Atelier Pinned Header Strip (Never shrinks or clips on short screens) -->
    <div id="wb-drawer-header" class="shrink-0 relative overflow-hidden border-b border-gold/15 bg-gradient-to-br from-forest-dark/70 via-obsidian to-obsidian px-4 sm:px-5 py-3.5 sm:py-4">
      <div class="damascus-pattern pointer-events-none absolute inset-0 opacity-40"></div>
      <div class="relative z-10 flex items-center justify-between gap-3">
        <div id="wb-drawer-brand" class="flex items-center gap-3 min-w-0">
          <?= brand_monogram_html($settings, 'h-9 w-9 shrink-0') ?>
          <div class="min-w-0">
            <span class="block font-serif text-base font-semibold tracking-[0.14em] text-champagne uppercase truncate"><?= e($siteName) ?></span>
            <span class="block text-[9px] tracking-[0.22em] text-gold uppercase truncate">1095 / 15N20 Damascus Atelier</span>
          </div>
        </div>
        <button type="button" data-close-mobile-menu aria-label="Close Menu" class="flex h-8 w-8 items-center justify-center rounded-full border border-white/15 bg-white/5 text-silver hover:border-gold hover:text-gold transition shrink-0">
          <?= icon('close', 'w-4 h-4') ?>
        </button>
      </div>

      <!-- Inline Drawer Quick Search -->
      <form action="<?= e(url('/shop')) ?>" method="get" class="relative z-10 mt-3 flex items-center gap-2 rounded-full border border-gold/25 bg-obsidian/80 px-3 py-1.5 backdrop-blur-md">
        <?= icon('search', 'w-3.5 h-3.5 text-gold shrink-0') ?>
        <input type="text" name="q" placeholder="Search swords, knives, SKU..." class="w-full bg-transparent text-xs text-champagne placeholder-silver/50 focus:outline-none">
        <button type="submit" class="rounded-full bg-gold px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-obsidian hover:bg-gold-light transition shrink-0">Go</button>
      </form>
    </div>

    <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-4 sm:p-5 space-y-4">
      <!-- Featured Quick Actions -->
      <div class="grid grid-cols-2 gap-2.5 text-xs font-semibold">
        <a href="<?= e(url('/shop')) ?>" class="group flex items-center justify-between rounded-xl border border-gold/30 bg-gradient-to-br from-forest/45 to-obsidian px-3.5 py-2.5 text-champagne hover:border-gold hover:text-gold transition">
          <span>Shop Catalog</span>
          <?= icon('arrow-right', 'w-3.5 h-3.5 text-gold transition-transform group-hover:translate-x-0.5') ?>
        </a>
        <a href="<?= e(url('/custom-made')) ?>" class="group flex items-center justify-between rounded-xl border border-gold/45 bg-gold/15 px-3.5 py-2.5 text-gold hover:bg-gold hover:text-obsidian transition">
          <span>Custom Made</span>
          <?= icon('sparkles', 'w-3.5 h-3.5') ?>
        </a>
        <a href="<?= e(url($currentCustomer ? '/account' : '/login')) ?>" class="flex items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-graphite/70 px-3 py-2 text-champagne hover:border-gold transition">
          <?= icon('user', 'w-3.5 h-3.5 text-gold') ?>
          <span><?= $currentCustomer ? 'My Account' : 'Sign In' ?></span>
        </a>
        <a href="<?= e(url('/track-order')) ?>" class="flex items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-graphite/70 px-3 py-2 text-champagne hover:border-gold transition">
          <?= icon('truck', 'w-3.5 h-3.5 text-gold') ?>
          <span>Track Order</span>
        </a>
      </div>

      <!-- Editorial Navigation Directory -->
      <div>
        <p class="wb-label mb-2 text-[10px]">Navigation</p>
        <nav class="grid grid-cols-2 gap-1.5 text-xs font-medium" aria-label="Menu Directory">
          <?php foreach ([
            ['/', 'Home'],
            ['/shop?sort=newest', 'New Arrivals'],
            ['/shop?bestseller=1', 'Best Sellers'],
            ['/wishlist', 'Wishlist (' . $wishCount . ')'],
            ['/faq', 'FAQs & Help'],
            ['/complaint', 'File Complaint'],
            ['/about', 'About Craft'],
            ['/contact', 'Contact Us'],
          ] as [$href, $lbl]):
            $isActiveItem = ($href === '/' && $curPath === '/') || ($href !== '/' && $curPath === $href);
          ?>
            <a href="<?= e(url($href)) ?>" class="group flex items-center justify-between rounded-lg px-2.5 py-2 <?= $isActiveItem ? 'bg-forest/40 text-gold border border-gold/30' : 'text-champagne hover:bg-white/5 hover:text-gold' ?> transition">
              <span><?= e($lbl) ?></span>
              <span class="h-1 w-1 rounded-full <?= $isActiveItem ? 'bg-gold' : 'bg-gold/0 group-hover:bg-gold/70' ?> transition"></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <!-- Forge Disciplines (Categories) -->
      <div class="border-t border-white/10 pt-4">
        <p class="wb-label mb-2.5 text-[10px]">Blade Categories</p>
        <div class="grid grid-cols-2 gap-1.5 text-[11px]">
          <?php foreach ($cats as $cat): ?>
            <a href="<?= e(url('/category/' . $cat['slug'])) ?>" class="flex items-center justify-between rounded-xl border border-white/10 bg-graphite/60 px-3 py-2 text-silver hover:border-gold/45 hover:text-gold transition">
              <span class="truncate pr-1.5"><?= e($cat['name']) ?></span>
              <span class="text-[9px] text-gold/80 font-semibold shrink-0"><?= (int) $cat['product_count'] ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Display Theme & Currency Controls -->
      <div class="grid gap-2 border-t border-white/10 pt-4 text-xs">
        <div class="rounded-xl border border-gold/25 bg-graphite/70 p-2.5 flex items-center justify-between">
          <span class="font-medium text-champagne">Appearance</span>
          <button type="button" data-theme-toggle class="wb-btn-ghost rounded-full py-1 px-3 text-[10px]">
            <span data-theme-label>Switch Theme</span>
          </button>
        </div>
        <?php if (count($currencies) > 1): ?>
        <form action="<?= e(url('/currency/switch')) ?>" method="post" class="rounded-xl border border-white/15 bg-graphite/70 p-2.5 flex items-center justify-between gap-2">
          <?= csrf_field() ?>
          <span class="font-medium text-champagne">Currency</span>
          <select name="currency" onchange="this.form.submit()" aria-label="Currency" class="rounded-full border border-gold/30 bg-obsidian px-3 py-1 text-[11px] font-semibold text-gold">
            <?php foreach ($currencies as $c): ?>
              <option value="<?= e($c['currency_code']) ?>" <?= $cur === $c['currency_code'] ? 'selected' : '' ?>><?= e($c['currency_code']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php endif; ?>
      </div>

      <?php if (!empty($enabledPlatforms)): ?>
      <div class="border-t border-white/10 pt-4">
        <p class="wb-label mb-2 text-[10px]">Channels &amp; Marketplaces</p>
        <div class="flex flex-wrap gap-1.5 text-[11px]">
          <?php foreach ($enabledPlatforms as $pl): ?>
            <a href="<?= e($pl['url']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-full border border-gold/30 bg-white/5 px-3 py-1 text-gold hover:bg-gold hover:text-obsidian transition"><?= e($pl['name']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>


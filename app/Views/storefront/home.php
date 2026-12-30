<?php
$hero = $sections['hero'] ?? [];
$craft = $sections['craftsmanship'] ?? [];
$promo = $sections['promo_banner'] ?? [];
$heroImg = asset($hero['image_path'] ?: 'assets/images/hero/hero-damascus.jpg');
$craftImg = asset($craft['image_path'] ?: 'assets/images/craft/craft-forge.jpg');
$promoImg = asset($promo['image_path'] ?: 'assets/images/promo/promo-collection.jpg');

$effAnim = array_merge($siteSettings ?? [], $animOverrides ?? []);
$showcaseEnabled = ($effAnim['showcase_enabled'] ?? '1') === '1' && !empty($showcaseProducts);
$showcaseConfig = [
    'style' => $effAnim['showcase_style'] ?? 'orbital_mirror',
    'speedFactor' => max(10, min(100, (int) ($effAnim['showcase_speed_factor'] ?? 48))),
    'autoRotate' => ($effAnim['showcase_auto_rotate'] ?? '1') === '1',
    'reflection' => ($effAnim['showcase_reflection'] ?? '1') === '1',
    'floatMotion' => ($effAnim['showcase_float_motion'] ?? '1') === '1',
    'rotation3d' => ($effAnim['showcase_rotation_3d'] ?? '1') === '1',
    'intensity' => $effAnim['anim_intensity'] ?? 'luxury',
];
$hasTopBanner = has_top_announcement_banner($activeBanners ?? []);
?>

<!-- 1. FULL-SCREEN LUXURY HERO WITH 3D MIRROR PRODUCT SHOWCASE -->
<section class="wb-keep-dark relative flex flex-col justify-center lg:min-h-[92vh] overflow-hidden bg-obsidian <?= $hasTopBanner ? 'pt-[105px] sm:pt-[121px]' : 'pt-16 sm:pt-20' ?> pb-10 sm:pb-16 lg:pb-20">
  <div class="absolute inset-0 overflow-hidden" data-parallax data-parallax-speed="0.14">
    <img src="<?= e($heroImg) ?>" alt="Woodland Blade Hand-Forged Damascus Steel" class="wb-hero-motion h-full w-full object-cover object-center opacity-60">
  </div>
  <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-obsidian via-obsidian/85 to-obsidian/45"></div>
  <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-obsidian via-transparent to-obsidian/65"></div>
  <div class="damascus-pattern pointer-events-none absolute inset-0 opacity-65" data-parallax data-parallax-speed="0.06"></div>

  <!-- Premium Social Media & Official Etsy Store Strip Directly Below Navigation Bar -->
  <?= \App\Core\View::partial('partials/social_strip', ['isHeroEmbedded' => true]) ?>

  <div class="wb-container relative z-10 py-5 sm:py-8 lg:py-12 my-auto">
    <div class="grid items-center gap-6 sm:gap-10 lg:gap-8 <?= $showcaseEnabled ? 'lg:grid-cols-12' : '' ?>">
      <!-- Left Editorial Identity & Magnetic Actions -->
      <div class="<?= $showcaseEnabled ? 'lg:col-span-6 text-center lg:text-left' : 'max-w-3xl mx-auto text-center lg:mx-0 lg:text-left' ?>">
        <p class="reveal-up wb-label inline-flex items-center gap-2 rounded-full border border-gold/30 bg-forest/30 px-3 py-1 text-[10px] sm:text-[11px] backdrop-blur-sm">
          <span class="h-1.5 w-1.5 rounded-full bg-gold"></span>
          <span>Hand-Forged Damascus Steel Atelier</span>
        </p>

        <h1 data-split-reveal class="mt-3 sm:mt-5 font-serif text-3xl sm:text-5xl xl:text-6xl font-semibold leading-[1.06] tracking-tight text-champagne">
          <?= e($hero['title'] ?: 'WOODLAND BLADE') ?>
          <span class="mt-1 sm:mt-2 block text-xl sm:text-3xl xl:text-4xl font-normal italic text-gold">
            Forged With Precision. Crafted To Endure.
          </span>
        </h1>

        <p class="reveal-up mt-3 sm:mt-5 max-w-xl mx-auto lg:mx-0 text-xs sm:text-base leading-relaxed text-silver" data-delay="180">
          <?= e($hero['subtitle'] ?: 'Discover premium Damascus steel knives, swords, daggers, axes, and handcrafted blades inspired by timeless craftsmanship.') ?>
        </p>

        <div class="reveal-up mt-5 sm:mt-8 flex flex-wrap items-center justify-center lg:justify-start gap-3 sm:gap-4" data-delay="260">
          <a href="<?= e(url($hero['cta_url'] ?: '/shop')) ?>" class="wb-btn-primary wb-sheen wb-magnetic py-2.5 px-4 text-xs sm:py-3 sm:px-6 sm:text-sm">
            <span><?= e($hero['cta_text'] ?: 'Explore Collection') ?></span>
            <?= icon('arrow-right', 'w-4 h-4') ?>
          </a>
          <a href="<?= e(url($hero['secondary_cta_url'] ?: '/about')) ?>" class="wb-btn-secondary wb-magnetic py-2.5 px-4 text-xs sm:py-3 sm:px-6 sm:text-sm">
            <span><?= e($hero['secondary_cta_text'] ?: 'Discover Our Craft') ?></span>
          </a>
        </div>

        <div class="reveal-up mt-6 sm:mt-9 grid grid-cols-3 gap-3 sm:gap-6 border-t border-white/10 pt-4 sm:pt-6 text-[11px] sm:text-xs max-w-lg mx-auto lg:mx-0" data-delay="340">
          <div>
            <p class="font-serif text-base sm:text-2xl text-gold">1095 / 15N20</p>
            <p class="mt-0.5 text-silver/80">Pattern-Welded</p>
          </div>
          <div>
            <p class="font-serif text-base sm:text-2xl text-gold">256+ Layers</p>
            <p class="mt-0.5 text-silver/80">Hand-Folded</p>
          </div>
          <div>
            <p class="font-serif text-base sm:text-2xl text-gold">100% Verified</p>
            <p class="mt-0.5 text-silver/80">Advance Wire</p>
          </div>
        </div>
      </div>

      <!-- Right Side: Luxury 3D Floating Mirror Product Showcase -->
      <?php if ($showcaseEnabled): ?>
      <div class="lg:col-span-6 reveal-up" data-delay="140">
        <?= \App\Core\View::partial('partials/hero_mirror_showcase', [
            'showcaseProducts' => $showcaseProducts,
            'animConfig' => $showcaseConfig,
        ]) ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 2. ANIMATED ANNOUNCEMENT TICKER (Admin Controlled) -->
<?= \App\Core\View::partial('partials/announcement_banner', ['position' => 'below_hero']) ?>

<!-- 3. ANIMATED CATEGORY SHOWCASE (Horizontal Swipe Mobile + 5-Col Desktop) -->
<section class="py-10 sm:py-16 lg:py-24 bg-obsidian">
  <div class="wb-container">
    <div class="reveal-up flex flex-col sm:flex-row sm:items-end justify-between gap-2 sm:gap-4 mb-5 sm:mb-10">
      <div>
        <span class="wb-label">Curated Disciplines</span>
        <h2 data-split-reveal class="wb-heading mt-1.5 sm:mt-2 text-2xl sm:text-5xl font-semibold">Signature Blade Categories</h2>
      </div>
      <a href="<?= e(url('/shop')) ?>" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-gold hover:text-gold-light">
        Browse All Categories <?= icon('arrow-right', 'w-4 h-4') ?>
      </a>
    </div>

    <div class="flex overflow-x-auto snap-x snap-mandatory gap-3 pb-2 sm:grid sm:grid-cols-2 lg:grid-cols-5 sm:gap-5" style="scrollbar-width:none;">
      <?php foreach ($featuredCategories as $idx => $cat):
          $cImg = asset($cat['thumbnail_path'] ?: 'assets/images/products/hunting-knife.jpg');
      ?>
        <a href="<?= e(url('/category/' . $cat['slug'])) ?>" class="wb-keep-dark wb-card-tilt reveal-up group relative overflow-hidden rounded-2xl border border-gold/20 bg-graphite w-[148px] shrink-0 snap-start aspect-square sm:w-auto sm:aspect-[4/5] flex flex-col justify-end p-3.5 sm:p-5 transition-all duration-500 hover:border-gold/60 hover:shadow-luxury" data-delay="<?= min(300, $idx * 45) ?>">
          <div class="wb-card-glare" aria-hidden="true"></div>
          <img src="<?= e($cImg) ?>" alt="<?= e($cat['name']) ?>" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-75 transition-transform duration-700 group-hover:scale-110">
          <div class="absolute inset-0 bg-gradient-to-t from-obsidian via-obsidian/55 to-transparent"></div>
          <div class="relative z-10">
            <span class="text-[9px] sm:text-[10px] font-semibold uppercase tracking-[0.2em] text-gold"><?= (int) $cat['product_count'] ?> Pieces</span>
            <h3 class="mt-0.5 sm:mt-1 font-serif text-base sm:text-xl font-semibold text-champagne group-hover:text-gold transition leading-tight"><?= e($cat['name']) ?></h3>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. FEATURED PRODUCTS (2-Up Compact Mobile Grid + 4-Col Desktop) -->
<section class="py-10 sm:py-16 lg:py-20 bg-gradient-to-b from-obsidian via-graphite/40 to-obsidian border-y border-white/5">
  <div class="wb-container">
    <div class="reveal-up flex flex-col sm:flex-row sm:items-end justify-between gap-2 sm:gap-4 mb-6 sm:mb-10">
      <div>
        <span class="wb-label">Masterworks</span>
        <h2 data-split-reveal class="wb-heading mt-1.5 sm:mt-2 text-2xl sm:text-5xl font-semibold">Featured Damascus Collection</h2>
      </div>
      <a href="<?= e(url('/shop?featured=1')) ?>" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-gold hover:text-gold-light">
        View All Featured <?= icon('arrow-right', 'w-4 h-4') ?>
      </a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
      <?php foreach ($featuredProducts as $idx => $prod): ?>
        <div class="reveal-up" data-delay="<?= min(240, ($idx % 4) * 60) ?>">
          <?= \App\Core\View::partial('partials/product_card', ['product' => $prod]) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 5. CRAFTSMANSHIP EDITORIAL STORY -->
<section class="relative overflow-hidden py-12 sm:py-24 bg-obsidian">
  <div class="damascus-pattern absolute inset-0 opacity-40" data-parallax data-parallax-speed="0.06"></div>
  <div class="wb-container relative z-10 grid items-center gap-8 sm:gap-12 lg:grid-cols-12">
    <div class="reveal-up lg:col-span-6">
      <div class="relative overflow-hidden rounded-2xl border border-gold/30 shadow-luxury">
        <img src="<?= e($craftImg) ?>" alt="Damascus Steel Forge Craftsmanship" loading="lazy" data-img-reveal class="w-full object-cover aspect-[16/10] sm:aspect-[4/3]">
        <div class="absolute bottom-3 left-3 right-3 sm:bottom-4 sm:left-4 sm:right-4 rounded-xl border border-gold/25 bg-obsidian/85 p-3 sm:p-4 backdrop-blur-md">
          <p class="text-[10px] sm:text-[11px] uppercase tracking-[0.22em] text-gold">Traditional Pattern Welding</p>
          <p class="mt-1 text-[11px] sm:text-xs text-silver">Alternating layers of 1095 &amp; 15N20 steel forged at 1,100°C and acid-etched by hand.</p>
        </div>
      </div>
    </div>
    <div class="reveal-up lg:col-span-6" data-delay="120">
      <span class="wb-label">The Heritage Forge</span>
      <h2 data-split-reveal class="wb-heading mt-2 sm:mt-3 text-2xl sm:text-5xl font-semibold leading-tight">
        <?= e($craft['title'] ?: 'Steel Folded by Fire. Finished by Hand.') ?>
      </h2>
      <p class="mt-3 sm:mt-5 text-xs sm:text-base leading-relaxed text-silver">
        <?= e($craft['subtitle'] ?: 'Every Woodland Blade begins as alternating billets of high-carbon steel, repeatedly forge-welded, drawn, and folded to achieve organic wave ripples unique to each individual piece.') ?>
      </p>
      <div class="mt-5 sm:mt-8 grid grid-cols-2 gap-2.5 sm:gap-4">
        <div class="rounded-xl border border-white/10 bg-graphite/70 p-3 sm:p-4">
          <h3 class="font-serif text-sm sm:text-lg text-gold">Cryo Tempered</h3>
          <p class="mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Balanced 58–60 HRC retention &amp; toughness.</p>
        </div>
        <div class="rounded-xl border border-white/10 bg-graphite/70 p-3 sm:p-4">
          <h3 class="font-serif text-sm sm:text-lg text-gold">Exotic Scales</h3>
          <p class="mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Walnut, stag antler, ebony &amp; brass.</p>
        </div>
        <div class="rounded-xl border border-white/10 bg-graphite/70 p-3 sm:p-4">
          <h3 class="font-serif text-sm sm:text-lg text-gold">Custom Sheaths</h3>
          <p class="mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Hand-stitched full-grain leather fit.</p>
        </div>
        <div class="rounded-xl border border-white/10 bg-graphite/70 p-3 sm:p-4">
          <h3 class="font-serif text-sm sm:text-lg text-gold">Bench Inspected</h3>
          <p class="mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Balance &amp; bevel verified pre-dispatch.</p>
        </div>
      </div>
      <div class="mt-6 sm:mt-8">
        <a href="<?= e(url('/about')) ?>" class="wb-btn-secondary text-xs py-2.5 px-5 sm:text-sm sm:py-3 sm:px-6">Read Craftsmanship Story</a>
      </div>
    </div>
  </div>
</section>

<!-- 6. BEST-SELLING COLLECTION (Calculated from Verified Paid Orders) -->
<?php if (!empty($bestSellers)): ?>
<section class="py-10 sm:py-16 lg:py-20 bg-graphite/35 border-t border-white/5">
  <div class="wb-container">
    <div class="reveal-up flex flex-col sm:flex-row sm:items-end justify-between gap-2 sm:gap-4 mb-6 sm:mb-10">
      <div>
        <span class="wb-label">Collector Favorites</span>
        <h2 data-split-reveal class="wb-heading mt-1.5 sm:mt-2 text-2xl sm:text-5xl font-semibold">Best-Selling Blades</h2>
        <p class="mt-1 text-[11px] sm:text-xs text-silver">Ranked directly from verified completed orders.</p>
      </div>
      <a href="<?= e(url('/shop?bestseller=1')) ?>" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-gold hover:text-gold-light">
        Explore Best Sellers <?= icon('arrow-right', 'w-4 h-4') ?>
      </a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
      <?php foreach ($bestSellers as $idx => $prod): ?>
        <div class="reveal-up" data-delay="<?= min(240, ($idx % 4) * 60) ?>">
          <?= \App\Core\View::partial('partials/product_card', ['product' => $prod]) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 7. LUXURY PROMOTIONAL BANNER -->
<section class="wb-keep-dark relative overflow-hidden py-14 sm:py-24 lg:py-28 bg-obsidian">
  <img src="<?= e($promoImg) ?>" alt="The Art of Damascus Steel Collection" loading="lazy" data-parallax data-parallax-speed="0.08" class="absolute inset-0 h-full w-full object-cover opacity-45">
  <div class="absolute inset-0 bg-gradient-to-r from-obsidian via-obsidian/80 to-obsidian/60"></div>
  <div class="wb-container relative z-10 reveal-up">
    <div class="mx-auto max-w-3xl text-center">
      <span class="wb-label">Signature Atelier Release</span>
      <h2 data-split-reveal class="wb-heading mt-2 sm:mt-3 text-3xl sm:text-6xl font-semibold uppercase tracking-wide">
        <?= e($promo['title'] ?: 'THE ART OF DAMASCUS STEEL') ?>
      </h2>
      <p class="mt-3 sm:mt-4 text-xs sm:text-base text-silver">
        <?= e($promo['subtitle'] ?: 'Explore our signature handcrafted collection — bespoke collector swords, field-tested hunting blades, and heirloom presentation sets.') ?>
      </p>
      <div class="mt-6 sm:mt-8 flex flex-wrap items-center justify-center gap-3 sm:gap-4">
        <a href="<?= e(url($promo['cta_url'] ?: '/shop')) ?>" class="wb-btn-primary wb-sheen py-2.5 px-5 text-xs sm:py-3 sm:px-6 sm:text-sm">
          <?= e($promo['cta_text'] ?: 'Shop Collection') ?>
        </a>
        <a href="<?= e(url('/custom-made')) ?>" class="wb-btn-secondary py-2.5 px-5 text-xs sm:py-3 sm:px-6 sm:text-sm">
          Commission Custom Piece
        </a>
      </div>
    </div>
  </div>
</section>

<!-- 8. NEW ARRIVALS SMOOTH CAROUSEL -->
<section class="py-10 sm:py-16 lg:py-20 bg-obsidian border-t border-white/5" data-carousel-wrap>
  <div class="wb-container">
    <div class="flex items-end justify-between gap-4 mb-6 sm:mb-10 reveal-up">
      <div>
        <span class="wb-label">Fresh From the Anvil</span>
        <h2 data-split-reveal class="wb-heading mt-1.5 sm:mt-2 text-2xl sm:text-5xl font-semibold">New Arrivals</h2>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" data-carousel-prev aria-label="Previous New Arrivals" class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full border border-gold/30 bg-graphite text-champagne hover:border-gold hover:text-gold transition">
          <?= icon('chevron-left', 'w-5 h-5') ?>
        </button>
        <button type="button" data-carousel-next aria-label="Next New Arrivals" class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full border border-gold/30 bg-graphite text-champagne hover:border-gold hover:text-gold transition">
          <?= icon('chevron-right', 'w-5 h-5') ?>
        </button>
      </div>
    </div>

    <div data-carousel-track class="flex gap-3.5 sm:gap-6 overflow-x-auto pb-3 snap-x snap-mandatory scroll-smooth" style="scrollbar-width:thin;">
      <?php foreach ($newArrivals as $prod): ?>
        <div class="w-[185px] sm:w-[300px] shrink-0 snap-start">
          <?= \App\Core\View::partial('partials/product_card', ['product' => $prod]) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 9. BRAND TRUST PILLARS (Compact 2x2 Grid on Mobile) -->
<section class="py-10 sm:py-16 bg-forest-dark/40 border-y border-gold/20">
  <div class="wb-container grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
    <div class="reveal-up flex flex-col sm:flex-row gap-2.5 sm:gap-4">
      <div class="flex h-9 w-9 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-gold/30 bg-obsidian text-gold"><?= icon('award', 'w-4 h-4 sm:w-5 sm:h-5') ?></div>
      <div>
        <h3 class="font-serif text-sm sm:text-lg text-champagne">Artisan Craft</h3>
        <p class="mt-0.5 sm:mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Layered Damascus steel with seasoned wood &amp; brass.</p>
      </div>
    </div>
    <div class="reveal-up flex flex-col sm:flex-row gap-2.5 sm:gap-4" data-delay="60">
      <div class="flex h-9 w-9 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-gold/30 bg-obsidian text-gold"><?= icon('shield', 'w-4 h-4 sm:w-5 sm:h-5') ?></div>
      <div>
        <h3 class="font-serif text-sm sm:text-lg text-champagne">Bench Inspection</h3>
        <p class="mt-0.5 sm:mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Edge, handle fit &amp; sheath tested before dispatch.</p>
      </div>
    </div>
    <div class="reveal-up flex flex-col sm:flex-row gap-2.5 sm:gap-4" data-delay="120">
      <div class="flex h-9 w-9 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-gold/30 bg-obsidian text-gold"><?= icon('bank', 'w-4 h-4 sm:w-5 sm:h-5') ?></div>
      <div>
        <h3 class="font-serif text-sm sm:text-lg text-champagne">Advance Transfer</h3>
        <p class="mt-0.5 sm:mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Verified wire checkout &amp; clear tracking.</p>
      </div>
    </div>
    <div class="reveal-up flex flex-col sm:flex-row gap-2.5 sm:gap-4" data-delay="180">
      <div class="flex h-9 w-9 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-gold/30 bg-obsidian text-gold"><?= icon('globe', 'w-4 h-4 sm:w-5 sm:h-5') ?></div>
      <div>
        <h3 class="font-serif text-sm sm:text-lg text-champagne">Global Dispatch</h3>
        <p class="mt-0.5 sm:mt-1 text-[11px] sm:text-xs text-silver leading-relaxed">Worldwide tracked shipping where lawful.</p>
      </div>
    </div>
  </div>
</section>

<!-- 9B. RUNNING SMOOTH EDITORIAL ARTICLES SHOWCASE (Admin Speed & CRUD Controlled) -->
<?php
$artEnabled = ($siteSettings['articles_marquee_enabled'] ?? '1') === '1';
$artSpeed = max(15, (int) ($siteSettings['articles_animation_speed_pps'] ?? 45));
$artDir = ($siteSettings['articles_animation_direction'] ?? 'left') === 'right' ? 'wb-ticker-right' : 'wb-ticker-left';
$artPause = ($siteSettings['articles_pause_on_hover'] ?? '1') === '1' ? 'wb-ticker-pause' : '';
$artTitle = $siteSettings['articles_section_title'] ?? 'Forge Journal & Steel Chronicles';
$artSub = $siteSettings['articles_section_subtitle'] ?? 'Field notes, pattern-welding metallurgy, and heritage blade care from the Woodland Blade bench.';
if ($artEnabled && !empty($articles)):
?>
<section class="relative overflow-hidden py-10 sm:py-16 lg:py-20 bg-obsidian border-b border-white/5">
  <div class="wb-container mb-6 sm:mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-2 sm:gap-4">
    <div class="reveal-up">
      <span class="wb-label">Running Forge Journal</span>
      <h2 data-split-reveal class="wb-heading mt-1.5 sm:mt-2 text-2xl sm:text-5xl font-semibold"><?= e($artTitle) ?></h2>
      <?php if ($artSub !== ''): ?><p class="mt-1.5 max-w-2xl text-xs sm:text-sm text-silver"><?= e($artSub) ?></p><?php endif; ?>
    </div>
    <a href="<?= e(url('/about')) ?>" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-gold hover:text-gold-light">
      Our Heritage <?= icon('arrow-right', 'w-4 h-4') ?>
    </a>
  </div>

  <div class="relative overflow-hidden <?= e($artPause) ?>" data-ticker-speed="<?= $artSpeed ?>">
    <div class="wb-ticker-track <?= e($artDir) ?> gap-4 sm:gap-6 pr-4 sm:pr-6 py-2">
      <?php for ($loop = 0; $loop < 2; $loop++): ?>
        <?php foreach ($articles as $art):
            $artHref = !empty($art['link_url']) && str_starts_with($art['link_url'], 'http')
                ? $art['link_url']
                : url('/article/' . $art['slug']);
        ?>
          <a
            href="<?= e($artHref) ?>"
            <?= $loop === 1 ? 'aria-hidden="true" tabindex="-1"' : '' ?>
            class="group flex w-[235px] sm:w-[340px] shrink-0 flex-col overflow-hidden rounded-2xl border border-gold/20 bg-graphite/90 transition-all duration-300 hover:border-gold/60 hover:-translate-y-1 hover:shadow-luxury"
          >
            <div class="relative aspect-[16/10] overflow-hidden bg-obsidian">
              <img src="<?= e(asset($art['image_path'] ?: 'assets/images/craft/craft-forge.jpg')) ?>" alt="<?= e($art['title']) ?>" loading="lazy" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
              <span class="absolute left-2.5 top-2.5 wb-badge bg-obsidian/85 text-gold border border-gold/30 backdrop-blur-sm text-[10px]"><?= e($art['category_label']) ?></span>
            </div>
            <div class="flex flex-1 flex-col p-4 sm:p-5">
              <h3 class="font-serif text-base sm:text-xl font-semibold text-champagne group-hover:text-gold transition line-clamp-2"><?= e($art['title']) ?></h3>
              <p class="mt-1.5 text-[11px] sm:text-xs leading-relaxed text-silver line-clamp-2 sm:line-clamp-3"><?= e($art['excerpt']) ?></p>
              <span class="mt-auto pt-3 inline-flex items-center gap-1.5 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-gold">
                Read Dispatch <?= icon('arrow-right', 'w-3.5 h-3.5') ?>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endfor; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 10. CUSTOMER TESTIMONIALS (Horizontal Swipe Mobile + 3-Col Desktop) -->
<?php if (!empty($testimonials)): ?>
<section class="py-10 sm:py-16 lg:py-20 bg-obsidian">
  <div class="wb-container">
    <div class="reveal-up text-center max-w-2xl mx-auto mb-6 sm:mb-12">
      <span class="wb-label">Collector Reflections</span>
      <h2 data-split-reveal class="wb-heading mt-1.5 sm:mt-2 text-2xl sm:text-5xl font-semibold">Voices From the Field</h2>
    </div>
    <div class="flex overflow-x-auto snap-x snap-mandatory gap-3.5 pb-2 md:grid md:grid-cols-3 md:gap-6" style="scrollbar-width:none;">
      <?php foreach ($testimonials as $idx => $rev): ?>
        <div class="reveal-up wb-card p-4 sm:p-6 flex flex-col w-[265px] shrink-0 snap-start md:w-auto" data-delay="<?= $idx * 60 ?>">
          <div class="flex items-center justify-between">
            <div class="flex text-gold">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <?= icon('star', 'w-3.5 h-3.5 sm:w-4 sm:h-4 ' . ($s <= (int) $rev['rating'] ? 'fill-gold text-gold' : 'text-silver/30')) ?>
              <?php endfor; ?>
            </div>
            <?php if ((int) $rev['is_demo'] === 1): ?>
              <span class="rounded border border-white/10 px-2 py-0.5 text-[10px] text-silver/70">Demo Review</span>
            <?php elseif ((int) $rev['is_verified_purchase'] === 1): ?>
              <span class="rounded border border-emerald-500/30 bg-emerald-950/50 px-2 py-0.5 text-[10px] text-emerald-300">Verified</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($rev['title'])): ?>
            <h3 class="mt-2.5 sm:mt-3 font-serif text-lg sm:text-xl text-champagne"><?= e($rev['title']) ?></h3>
          <?php endif; ?>
          <p class="mt-1.5 sm:mt-2 flex-1 text-xs leading-relaxed text-silver line-clamp-4 sm:line-clamp-none">"<?= e($rev['body']) ?>"</p>
          <div class="mt-4 border-t border-white/10 pt-2.5 flex items-center justify-between text-xs">
            <span class="font-semibold text-champagne"><?= e($rev['reviewer_name']) ?></span>
            <a href="<?= e(url('/product/' . $rev['product_slug'])) ?>" class="text-gold hover:underline truncate max-w-[140px]"><?= e($rev['product_name']) ?></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 11. NEWSLETTER CALLOUT -->
<section class="py-10 sm:py-16 bg-graphite/60 border-t border-gold/15">
  <div class="wb-container flex flex-col lg:flex-row items-center justify-between gap-8 text-center lg:text-left">
    <div class="max-w-xl mx-auto lg:mx-0">
      <span class="wb-label">Private Atelier List</span>
      <h2 class="wb-heading mt-2 text-3xl font-semibold">Join the Woodland Blade Dispatch</h2>
      <p class="mt-2 text-sm text-silver">Early notice on limited Damascus collector swords, custom commissions, and seasonal forge releases.</p>
    </div>
    <form data-newsletter-form data-source="homepage" class="flex w-full max-w-md flex-col sm:flex-row gap-3">
      <input type="email" name="email" required placeholder="Your email address" class="wb-input flex-1">
      <button type="submit" class="wb-btn-primary wb-sheen shrink-0 text-xs">Join Dispatch</button>
    </form>
  </div>
</section>


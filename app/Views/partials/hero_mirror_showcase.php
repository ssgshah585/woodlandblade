<?php
/**
 * Luxury 3D Mirror Showroom Stage Partial
 * Shared across Storefront Hero & Admin Studio Live Preview.
 */
$products = $showcaseProducts ?? [];
$cfg = $animConfig ?? [
    'style' => 'orbital_mirror',
    'speedFactor' => 48,
    'autoRotate' => true,
    'reflection' => true,
    'floatMotion' => true,
    'rotation3d' => true,
    'intensity' => 'luxury',
];
$cur = active_currency();
$first = $products[0] ?? null;
?>
<?php if (!empty($products)): ?>
<div
  data-mirror-showcase
  data-config="<?= e(json_encode($cfg)) ?>"
  tabindex="0"
  aria-label="3D Luxury Mirror Product Showcase — drag, swipe, or use arrow keys to explore blades"
  class="wb-mirror-shell relative w-full max-w-full overflow-hidden rounded-2xl px-2 sm:px-4 pt-2 pb-1 select-none focus:outline-none"
>
  <!-- Ambient Cinematic Studio Canopy -->
  <div class="wb-mirror-spotlight pointer-events-none" aria-hidden="true"></div>
  <div class="wb-mirror-rim-ring pointer-events-none" aria-hidden="true"></div>

  <!-- 3D Perspective Orbit Viewport -->
  <div data-mirror-stage class="wb-mirror-viewport relative mx-auto w-full h-[270px] sm:h-[385px] lg:h-[420px] flex items-center justify-center cursor-grab active:cursor-grabbing">
    <?php foreach ($products as $idx => $sp):
        $img = asset($sp['primary_image'] ?: 'assets/images/products/hunting-knife.jpg');
        $eff = (float) ($sp['effective_price'] ?? product_effective_price($sp));
        $orig = (float) ($sp['selling_price'] ?? 0);
        $disc = (int) ($sp['discount_percent'] ?? 0);
        $avail = (int) ($sp['available_stock'] ?? max(0, (int) ($sp['stock_quantity'] ?? 0) - (int) ($sp['reserved_quantity'] ?? 0)));
        $meta = trim(implode(' · ', array_filter([$sp['blade_material'] ?? null, $sp['handle_material'] ?? null])));
        $payload = [
            'id' => (int) $sp['id'],
            'name' => $sp['name'],
            'category' => $sp['display_category'] ?? ($sp['category_name'] ?? 'Damascus Blade'),
            'meta' => $meta !== '' ? $meta : 'Hand-Forged Damascus Steel',
            'price' => money($eff, $cur, true),
            'originalPrice' => $disc > 0 ? money($orig, $cur, true) : '',
            'discount' => $disc,
            'url' => url('/product/' . $sp['slug']),
            'available' => $avail > 0,
        ];
    ?>
      <div
        data-mirror-item="<?= $idx ?>"
        data-product="<?= e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>"
        class="wb-mirror-card group"
      >
        <a href="<?= e($payload['url']) ?>" class="wb-mirror-frame block relative overflow-hidden rounded-2xl border border-gold/30 bg-graphite/95 shadow-2xl">
          <div class="relative aspect-[4/3] w-full overflow-hidden bg-obsidian">
            <img
              src="<?= e($img) ?>"
              alt="<?= e($sp['name']) ?>"
              draggable="false"
              loading="<?= $idx < 3 ? 'eager' : 'lazy' ?>"
              class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            >
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-obsidian/80 via-transparent to-black/15"></div>
            <div class="wb-mirror-gloss pointer-events-none"></div>
          </div>

          <span class="pointer-events-none absolute left-2.5 top-2.5 rounded-full border border-gold/40 bg-obsidian/80 px-2.5 py-0.5 text-[9px] font-semibold uppercase tracking-[0.18em] text-gold backdrop-blur-md">
            <?= e($payload['category']) ?>
          </span>
          <?php if ($disc > 0): ?>
            <span class="pointer-events-none absolute right-2.5 top-2.5 rounded-full bg-gold px-2 py-0.5 text-[9px] font-bold text-obsidian">
              -<?= $disc ?>%
            </span>
          <?php endif; ?>
        </a>

        <!-- Glossy Optical Mirror Reflection Beneath Product -->
        <div class="wb-mirror-reflect pointer-events-none" aria-hidden="true">
          <div class="wb-mirror-reflect-inner overflow-hidden rounded-2xl border border-gold/15 bg-obsidian">
            <div class="aspect-[4/3] w-full overflow-hidden">
              <img src="<?= e($img) ?>" alt="" draggable="false" class="h-full w-full object-cover">
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <!-- Polished Obsidian Reflective Horizon Floor -->
    <div class="wb-mirror-floor pointer-events-none" aria-hidden="true">
      <div class="wb-mirror-floor-line"></div>
      <div class="wb-mirror-floor-sheen"></div>
    </div>
  </div>

  <!-- Active Centerpiece Glassmorphic Inspection HUD -->
  <?php if ($first): ?>
  <div class="wb-mirror-hud relative z-20 mx-auto mt-1 max-w-lg rounded-2xl border border-gold/25 bg-obsidian/75 px-3.5 py-3 sm:px-5 sm:py-4 backdrop-blur-xl shadow-luxury">
    <div class="flex items-center justify-between gap-3 text-[10px] uppercase tracking-[0.2em]">
      <div class="flex items-center gap-2">
        <span class="h-1.5 w-1.5 rounded-full bg-gold animate-pulse"></span>
        <span data-mirror-hud-cat class="font-semibold text-gold"><?= e($first['display_category'] ?? ($first['category_name'] ?? 'Damascus Steel')) ?></span>
      </div>
      <div class="flex items-center gap-2.5 text-silver/80">
        <span data-mirror-hud-index class="tabular-nums font-medium">01 / <?= str_pad((string) count($products), 2, '0', STR_PAD_LEFT) ?></span>
        <button type="button" data-mirror-toggle-play aria-label="Pause or resume rotation" title="Pause / Resume 3D Rotation" class="inline-flex h-6 w-6 items-center justify-center rounded-full border border-white/15 bg-white/5 text-champagne hover:border-gold hover:text-gold transition">
          <span data-icon-play class="hidden"><?= icon('play', 'w-3 h-3') ?></span>
          <span data-icon-pause><?= icon('pause', 'w-3 h-3') ?></span>
        </button>
      </div>
    </div>

    <div class="mt-1.5 flex flex-wrap items-baseline justify-between gap-2">
      <h2 data-mirror-hud-title class="font-serif text-xl sm:text-2xl font-semibold text-champagne leading-tight transition-opacity duration-200">
        <?= e($first['name']) ?>
      </h2>
      <div class="flex items-baseline gap-1.5 shrink-0">
        <span data-mirror-hud-price class="text-base sm:text-lg font-semibold text-gold tabular-nums">
          <?= e(money($first['effective_price'] ?? product_effective_price($first), $cur, true)) ?>
        </span>
        <span data-mirror-hud-orig class="text-xs text-silver/60 line-through tabular-nums <?= ((int) ($first['discount_percent'] ?? 0)) > 0 ? '' : 'hidden' ?>">
          <?= ((int) ($first['discount_percent'] ?? 0)) > 0 ? e(money($first['selling_price'], $cur, true)) : '' ?>
        </span>
      </div>
    </div>

    <p data-mirror-hud-meta class="mt-0.5 text-[11px] text-silver/80 truncate">
      <?= e(trim(implode(' · ', array_filter([$first['blade_material'] ?? null, $first['handle_material'] ?? null]))) ?: 'Hand-Forged Damascus Steel') ?>
    </p>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-white/10 pt-3">
      <div class="flex items-center gap-1.5">
        <button type="button" data-mirror-prev aria-label="Previous Blade" class="flex h-8 w-8 items-center justify-center rounded-lg border border-gold/30 bg-white/5 text-champagne hover:border-gold hover:text-gold transition">
          <?= icon('chevron-left', 'w-4 h-4') ?>
        </button>
        <div data-mirror-dots class="flex items-center gap-1.5 px-1.5"></div>
        <button type="button" data-mirror-next aria-label="Next Blade" class="flex h-8 w-8 items-center justify-center rounded-lg border border-gold/30 bg-white/5 text-champagne hover:border-gold hover:text-gold transition">
          <?= icon('chevron-right', 'w-4 h-4') ?>
        </button>
      </div>

      <div class="flex items-center gap-2 ml-auto">
        <a data-mirror-hud-link href="<?= e(url('/product/' . $first['slug'])) ?>" class="rounded-lg border border-white/20 bg-white/5 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-champagne hover:border-gold hover:text-gold transition">
          View Piece
        </a>
        <?php if (empty($isAdminPreview)): ?>
          <button
            type="button"
            data-mirror-hud-cart
            data-add-to-cart
            data-product-id="<?= (int) $first['id'] ?>"
            class="wb-sheen relative overflow-hidden rounded-lg bg-gold px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-obsidian hover:bg-gold-light transition disabled:opacity-40"
          >
            <span data-hud-cart-text>Add to Bag</span>
          </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>


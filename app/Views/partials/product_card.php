<?php
$cur = active_currency();
$eff = (float) ($product['effective_price'] ?? product_effective_price($product));
$orig = (float) $product['selling_price'];
$disc = (int) ($product['discount_percent'] ?? 0);
$avail = (int) ($product['available_stock'] ?? max(0, (int) $product['stock_quantity'] - (int) ($product['reserved_quantity'] ?? 0)));
$inWish = in_array((int) $product['id'], $wishlistIds ?? [], true);
$img = asset($product['primary_image'] ?: 'assets/images/products/hunting-knife.jpg');
?>
<article class="wb-card wb-card-hover wb-card-tilt group flex flex-col overflow-hidden">
  <div class="wb-card-glare" aria-hidden="true"></div>
  <div class="relative aspect-[4/3] overflow-hidden bg-obsidian">
    <a href="<?= e(url('/product/' . $product['slug'])) ?>" class="block h-full w-full">
      <img
        src="<?= e($img) ?>"
        alt="<?= e($product['name']) ?>"
        loading="lazy"
        class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
      >
    </a>

    <!-- Top Badges -->
    <div class="pointer-events-none absolute left-3 top-3 flex flex-wrap gap-1.5">
      <?php if ($disc > 0): ?>
        <span class="wb-badge bg-gold text-obsidian font-bold">-<?= $disc ?>%</span>
      <?php endif; ?>
      <?php if ($avail <= 0): ?>
        <span class="wb-badge bg-red-950/90 text-red-200 border border-red-500/40">Sold Out</span>
      <?php elseif ($avail <= (int) ($product['low_stock_threshold'] ?? 5)): ?>
        <span class="wb-badge bg-amber-950/90 text-amber-200 border border-amber-500/30">Low Stock (<?= $avail ?>)</span>
      <?php endif; ?>
    </div>

    <!-- Action Overlay -->
    <div class="absolute right-2 top-2 sm:right-3 sm:top-3 flex flex-col gap-1.5 sm:gap-2">
      <button
        type="button"
        data-toggle-wishlist="<?= (int) $product['id'] ?>"
        aria-label="Toggle Wishlist"
        class="flex h-7 w-7 sm:h-8 sm:w-8 items-center justify-center rounded-full border <?= $inWish ? 'border-gold text-gold' : 'border-white/20 text-champagne' ?> bg-obsidian/80 backdrop-blur-md hover:border-gold hover:text-gold transition"
      >
        <?= icon('heart', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
      </button>
      <button
        type="button"
        data-quick-view="<?= e($product['slug']) ?>"
        aria-label="Quick View"
        class="flex h-7 w-7 sm:h-8 sm:w-8 items-center justify-center rounded-full border border-white/20 bg-obsidian/80 text-champagne backdrop-blur-md hover:border-gold hover:text-gold transition"
      >
        <?= icon('eye', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
      </button>
    </div>
  </div>

  <div class="flex flex-1 flex-col p-3 sm:p-5">
    <div class="flex items-center justify-between text-[9px] sm:text-[11px] uppercase tracking-wider text-gold/90">
      <span class="truncate"><?= e($product['category_name'] ?? 'Damascus Blade') ?></span>
      <span class="hidden sm:inline text-silver/60"><?= e($product['sku']) ?></span>
    </div>

    <h3 class="mt-1 sm:mt-1.5 font-serif text-sm sm:text-xl font-semibold text-champagne group-hover:text-gold transition leading-snug line-clamp-2">
      <a href="<?= e(url('/product/' . $product['slug'])) ?>"><?= e($product['name']) ?></a>
    </h3>

    <p class="hidden sm:block mt-1 text-xs text-silver line-clamp-2">
      <?= e(trim(implode(' · ', array_filter([$product['blade_material'] ?? null, $product['handle_material'] ?? null, $product['blade_length'] ?? null])))) ?>
    </p>

    <div class="mt-auto pt-2.5 sm:pt-4 flex flex-wrap items-center justify-between gap-1.5 sm:gap-3 border-t border-white/10">
      <div>
        <span class="text-sm sm:text-lg font-semibold text-champagne tabular-nums"><?= e(money($eff, $cur, true)) ?></span>
        <?php if ($disc > 0): ?>
          <span class="ml-1 text-[10px] sm:text-xs text-silver/60 line-through tabular-nums"><?= e(money($orig, $cur, true)) ?></span>
        <?php endif; ?>
      </div>

      <button
        type="button"
        data-add-to-cart
        data-product-id="<?= (int) $product['id'] ?>"
        <?= $avail <= 0 ? 'disabled' : '' ?>
        class="rounded-lg border border-gold/40 bg-forest/40 px-2.5 py-1.5 sm:px-3.5 sm:py-2 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-champagne hover:bg-gold hover:text-obsidian transition disabled:opacity-40 disabled:cursor-not-allowed"
      >
        <span class="sm:hidden"><?= $avail <= 0 ? 'Out' : '+ Bag' ?></span>
        <span class="hidden sm:inline"><?= $avail <= 0 ? 'Sold Out' : 'Add to Bag' ?></span>
      </button>
    </div>
  </div>
</article>


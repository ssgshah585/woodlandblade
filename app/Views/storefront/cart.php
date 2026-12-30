<?php
$cur = active_currency();
$items = $cart['items'] ?? [];
?>
<section class="py-14">
  <div class="wb-container">
    <span class="wb-label">Collection Review</span>
    <h1 class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold">Shopping Cart</h1>

    <?php if (empty($items)): ?>
      <div class="mt-8 wb-card p-12 text-center">
        <p class="font-serif text-3xl text-champagne">Your Bag Is Currently Empty</p>
        <p class="mt-2 text-sm text-silver">Browse our hand-forged Damascus knives, swords, daggers, and axes to start an order.</p>
        <a href="<?= e(url('/shop')) ?>" class="wb-btn-primary wb-sheen mt-6 text-xs">Explore Collection</a>
      </div>
    <?php else: ?>
      <div class="mt-8 grid gap-8 lg:grid-cols-12 items-start">
        <div class="lg:col-span-8 space-y-4">
          <?php foreach ($items as $it): ?>
            <div class="wb-card p-5 flex flex-col sm:flex-row items-start sm:items-center gap-5">
              <a href="<?= e(url('/product/' . $it['slug'])) ?>" class="h-24 w-28 shrink-0 overflow-hidden rounded-xl border border-gold/20 bg-obsidian">
                <img src="<?= e(asset($it['image_path'])) ?>" alt="<?= e($it['name']) ?>" class="h-full w-full object-cover">
              </a>
              <div class="flex-1 min-w-0">
                <a href="<?= e(url('/product/' . $it['slug'])) ?>" class="font-serif text-xl text-champagne hover:text-gold transition"><?= e($it['name']) ?></a>
                <p class="text-xs text-silver mt-0.5">SKU: <?= e($it['variant_sku'] ?: $it['sku']) ?><?= !empty($it['variant_name']) ? ' · ' . e($it['variant_name']) : '' ?></p>
                <?php if (!empty($it['is_personalized'])): ?>
                  <div class="mt-2 inline-flex flex-wrap items-center gap-2 rounded-lg border border-gold/30 bg-gold/10 px-2.5 py-1 text-xs text-champagne">
                    <span class="font-semibold text-gold flex items-center gap-1">✨ Custom Engraving (+<?= e(money($it['personalization_fee'] ?? 10.00, $cur, true)) ?>):</span>
                    <?php if (!empty($it['personalization_text'])): ?>
                      <span class="font-serif italic text-white font-medium">"<?= e($it['personalization_text']) ?>"</span>
                      <span class="text-silver/80 text-[11px]">(<?= e($it['personalization_font'] ?? 'Cinzel Serif') ?> &bull; <?= e($it['personalization_position'] ?? 'Blade Center') ?>)</span>
                    <?php endif; ?>
                    <?php if (!empty($it['personalization_logo'])): ?>
                      <a href="<?= e(asset($it['personalization_logo'])) ?>" target="_blank" class="inline-flex items-center gap-1 text-gold text-[11px] underline ml-1">
                        <img src="<?= e(asset($it['personalization_logo'])) ?>" alt="Logo" class="w-4 h-4 rounded object-cover inline border border-gold/40">
                        Logo File
                      </a>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <p class="mt-2 text-sm font-semibold text-gold tabular-nums"><?= e(money($it['unit_price'], $cur, true)) ?> each</p>
              </div>
              <div class="flex items-center gap-3">
                <form action="<?= e(url('/cart/update')) ?>" method="post" class="flex items-center gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_item_id" value="<?= (int) $it['cart_item_id'] ?>">
                  <input type="number" name="quantity" value="<?= (int) $it['quantity'] ?>" min="1" max="<?= (int) $it['available_stock'] ?>" class="wb-input w-20 text-center text-xs tabular-nums">
                  <button type="submit" class="wb-btn-ghost text-[11px] py-2">Update</button>
                </form>
                <form action="<?= e(url('/cart/remove')) ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_item_id" value="<?= (int) $it['cart_item_id'] ?>">
                  <button type="submit" aria-label="Remove item" class="rounded-lg border border-white/10 p-2 text-silver hover:border-red-500/50 hover:text-red-400">
                    <?= icon('trash', 'w-4 h-4') ?>
                  </button>
                </form>
              </div>
              <div class="sm:w-28 text-right font-semibold text-champagne tabular-nums">
                <?= e(money($it['line_total'], $cur, true)) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <aside class="lg:col-span-4 wb-card p-6 space-y-5 sticky top-24">
          <h2 class="font-serif text-2xl text-champagne border-b border-white/10 pb-3">Order Summary</h2>

          <!-- Coupon Code -->
          <?php if (empty($cart['coupon_code'])): ?>
            <form action="<?= e(url('/cart/coupon/apply')) ?>" method="post" class="flex gap-2">
              <?= csrf_field() ?>
              <input type="text" name="coupon_code" placeholder="Promo / Coupon Code" class="wb-input text-xs uppercase">
              <button type="submit" class="wb-btn-ghost text-xs shrink-0">Apply</button>
            </form>
          <?php else: ?>
            <div class="flex items-center justify-between rounded-lg border border-emerald-500/30 bg-forest-dark/60 px-3 py-2 text-xs">
              <span class="text-emerald-300 font-semibold">Code: <?= e($cart['coupon_code']) ?></span>
              <form action="<?= e(url('/cart/coupon/remove')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="text-silver hover:text-red-300 underline">Remove</button>
              </form>
            </div>
          <?php endif; ?>

          <dl class="space-y-2.5 text-sm border-t border-white/10 pt-4">
            <div class="flex justify-between">
              <dt class="text-silver">Subtotal</dt>
              <dd class="tabular-nums font-medium"><?= e(money($cart['subtotal'], $cur, true)) ?></dd>
            </div>
            <?php if ($cart['discount_amount'] > 0): ?>
            <div class="flex justify-between text-emerald-400">
              <dt>Discount</dt>
              <dd class="tabular-nums">-<?= e(money($cart['discount_amount'], $cur, true)) ?></dd>
            </div>
            <?php endif; ?>
            <div class="flex justify-between text-xs text-silver">
              <dt class="flex items-center gap-1.5">
                <span>Standard Insured Shipping</span>
                <span class="rounded bg-gold/15 px-1.5 py-0.5 text-[9px] font-semibold text-gold">Est. to <?= e($cart['shipping_country'] ?? '') ?></span>
              </dt>
              <dd class="tabular-nums font-medium text-champagne"><?= $cart['shipping']['allowed'] ? e(money($cart['shipping_amount'], $cur, true)) : 'Unavailable' ?></dd>
            </div>
            <div class="flex justify-between border-t border-white/10 pt-3 text-base font-semibold">
              <dt class="text-champagne">Estimated Total</dt>
              <dd class="text-gold tabular-nums"><?= e(money($cart['grand_total'], $cur, true)) ?></dd>
            </div>
          </dl>

          <div class="rounded-xl border border-gold/20 bg-obsidian/70 p-3 text-[11px] text-silver">
            <strong class="text-gold block mb-1">Advance Payment Notice</strong>
            Woodland Blade operates strictly via verified advance bank transfer. Cash on Delivery (COD) is not available.
          </div>

          <a href="<?= e(url('/checkout')) ?>" class="wb-btn-primary wb-sheen w-full text-center text-xs">Proceed to Checkout</a>
          <a href="<?= e(url('/shop')) ?>" class="wb-btn-ghost w-full text-center text-xs">Continue Shopping</a>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>


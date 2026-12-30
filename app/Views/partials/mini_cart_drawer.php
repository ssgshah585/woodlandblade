<?php
$cart = $cartSummary ?? ['items' => [], 'item_count' => 0, 'subtotal' => 0];
$cur = active_currency();
?>
<div id="wb-mini-cart" class="hidden fixed inset-0 z-[68]">
  <div data-close-mini-cart class="absolute inset-0 bg-black/75 backdrop-blur-sm"></div>
  <aside data-drawer-panel class="relative ml-auto flex h-full w-full max-w-md translate-x-full flex-col border-l border-gold/25 bg-graphite shadow-luxury transition-transform duration-300">
    <div class="flex items-center justify-between border-b border-white/10 px-6 py-5">
      <div>
        <span class="wb-label">Collection Bag</span>
        <h2 class="font-serif text-2xl text-champagne">Your Blades</h2>
      </div>
      <button type="button" data-close-mini-cart class="rounded-lg p-2 text-silver hover:text-gold"><?= icon('close', 'w-5 h-5') ?></button>
    </div>

    <div id="wb-mini-cart-items" class="flex-1 overflow-y-auto px-6">
      <?php if (empty($cart['items'])): ?>
        <div class="py-12 text-center">
          <p class="font-serif text-xl text-champagne">Your Bag is Empty</p>
          <p class="mt-2 text-xs text-silver">Explore our forged Damascus collection to begin.</p>
          <a href="<?= e(url('/shop')) ?>" class="wb-btn-primary mt-5 text-xs">Explore Collection</a>
        </div>
      <?php else: ?>
        <?php foreach ($cart['items'] as $it): ?>
          <div class="flex gap-3.5 border-b border-white/10 py-4">
            <a href="<?= e(url('/product/' . $it['slug'])) ?>" class="h-20 w-20 shrink-0 overflow-hidden rounded-lg border border-gold/20 bg-obsidian">
              <img src="<?= e(asset($it['image_path'])) ?>" alt="<?= e($it['name']) ?>" class="h-full w-full object-cover">
            </a>
            <div class="min-w-0 flex-1">
              <a href="<?= e(url('/product/' . $it['slug'])) ?>" class="block truncate text-sm font-medium text-champagne hover:text-gold"><?= e($it['name']) ?></a>
              <?php if (!empty($it['variant_name'])): ?><p class="text-xs text-silver"><?= e($it['variant_name']) ?></p><?php endif; ?>
              <?php if (!empty($it['is_personalized'])): ?>
                <div class="mt-1 text-[11px] text-champagne bg-gold/10 border border-gold/30 rounded px-1.5 py-0.5 flex items-center justify-between gap-1">
                  <span class="font-semibold text-gold">✨ Engraved (+<?= e(money($it['personalization_fee'] ?? 10.00, $cur, true)) ?>):</span>
                  <span class="truncate italic text-white/90">
                    <?= !empty($it['personalization_text']) ? e($it['personalization_text']) : (!empty($it['personalization_logo']) ? 'Custom Logo' : '') ?>
                  </span>
                </div>
              <?php endif; ?>
              <p class="mt-1 text-xs font-semibold text-gold"><?= e(money($it['unit_price'], $cur, true)) ?></p>
              <div class="mt-2 flex items-center justify-between">
                <div class="inline-flex items-center rounded-md border border-white/15 bg-obsidian">
                  <button type="button" data-cart-qty-delta="-1" data-item-id="<?= (int) $it['cart_item_id'] ?>" data-qty="<?= (int) $it['quantity'] ?>" class="px-2 py-1 text-xs text-silver hover:text-champagne">-</button>
                  <span class="px-2 text-xs tabular-nums text-champagne"><?= (int) $it['quantity'] ?></span>
                  <button type="button" data-cart-qty-delta="1" data-item-id="<?= (int) $it['cart_item_id'] ?>" data-qty="<?= (int) $it['quantity'] ?>" class="px-2 py-1 text-xs text-silver hover:text-champagne">+</button>
                </div>
                <button type="button" data-cart-remove="<?= (int) $it['cart_item_id'] ?>" class="text-xs text-silver/70 hover:text-red-400">Remove</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="border-t border-gold/20 bg-obsidian p-5 sm:p-6 space-y-2">
      <div class="flex items-center justify-between text-xs text-silver">
        <span>Subtotal</span>
        <span id="wb-mini-cart-subtotal" class="text-champagne font-medium tabular-nums"><?= e(money($cart['subtotal'] ?? 0, $cur, true)) ?></span>
      </div>
      <div class="flex items-center justify-between text-xs text-silver">
        <span class="flex items-center gap-1.5">
          <span>Shipping Fee</span>
          <span class="rounded bg-gold/15 px-1.5 py-0.5 text-[9px] font-semibold text-gold" id="wb-shipping-destination"><?= !empty($cart['shipping_country']) ? 'Est. to ' . e($cart['shipping_country']) : 'At checkout' ?></span>
        </span>
        <span id="wb-mini-cart-shipping" class="text-champagne font-medium tabular-nums"><?= ($cart['shipping']['allowed'] ?? true) ? e(money($cart['shipping_amount'] ?? 0, $cur, true)) : 'Unavailable' ?></span>
      </div>
      <div class="flex items-center justify-between text-sm font-semibold border-t border-white/10 pt-2">
        <span class="text-champagne">Estimated Total</span>
        <span id="wb-mini-cart-total" class="text-gold text-lg tabular-nums"><?= e(money($cart['grand_total'] ?? ($cart['subtotal'] ?? 0), $cur, true)) ?></span>
      </div>
      <p class="text-[10px] text-silver/70">Verified Advance Bank Transfer before dispatch. No COD.</p>
      <div class="mt-3 grid grid-cols-2 gap-2.5 pt-1">
        <a href="<?= e(url('/cart')) ?>" class="wb-btn-ghost text-center text-xs py-2.5">View Bag &amp; Cart</a>
        <a href="<?= e(url('/checkout')) ?>" class="wb-btn-primary wb-sheen text-center text-xs py-2.5">Proceed to Checkout</a>
      </div>
    </div>
  </aside>
</div>


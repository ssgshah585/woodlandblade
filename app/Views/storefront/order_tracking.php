<section class="py-14">
  <div class="wb-container max-w-5xl">
    <span class="wb-label">Client Order Portal</span>
    <h1 class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold">Track Your Woodland Blade Order</h1>

    <?php if (!$order): ?>
      <div class="mt-8 wb-card p-8 max-w-xl">
        <p class="text-xs text-silver mb-4">For customer privacy, order lookups require your Order Number paired with either your billing email address or your secure tracking link.</p>
        <?php if (!empty($lookupError)): ?>
          <div class="mb-4 rounded-lg border border-red-500/40 bg-red-950/60 p-3 text-xs text-red-200"><?= e($lookupError) ?></div>
        <?php endif; ?>
        <form action="<?= e(url('/track-order')) ?>" method="post" class="space-y-4">
          <?= csrf_field() ?>
          <div>
            <label class="block text-xs font-medium text-silver mb-1">Order Number *</label>
            <input type="text" name="order_number" required placeholder="e.g. WB-261110-A4F1C" class="wb-input">
          </div>
          <div>
            <label class="block text-xs font-medium text-silver mb-1">Order Email Address *</label>
            <input type="email" name="email" required placeholder="Email used at checkout" class="wb-input">
          </div>
          <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Locate Order</button>
        </form>
      </div>
    <?php else:
        $cur = $order['currency_code'] ?? 'USD';
        $shipment = $order['shipments'][0] ?? null;
    ?>
      <div class="mt-8 wb-card p-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-5">
          <div>
            <p class="wb-label">Order <?= e($order['order_number']) ?></p>
            <h2 class="font-serif text-3xl text-champagne mt-1"><?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?></h2>
            <p class="text-xs text-silver mt-1">Placed <?= e(format_dt($order['placed_at'])) ?></p>
          </div>
          <div class="text-right space-y-1 text-xs">
            <p>Payment Status: <strong class="text-gold"><?= e(ucwords(str_replace('_', ' ', $order['payment_status']))) ?></strong></p>
            <p>Total: <strong class="text-champagne tabular-nums"><?= e(money($order['grand_total'], $cur)) ?></strong></p>
            <p>Paid Verified: <strong class="text-emerald-400 tabular-nums"><?= e(money($order['amount_paid'], $cur)) ?></strong> · Balance: <strong class="text-amber-300 tabular-nums"><?= e(money($order['balance_due'], $cur)) ?></strong></p>
          </div>
        </div>

        <?php if ($shipment): ?>
        <div class="rounded-xl border border-gold/30 bg-forest-dark/40 p-5 flex flex-wrap items-center justify-between gap-4 text-xs">
          <div>
            <p class="wb-label">Dispatch &amp; Carrier Tracking</p>
            <p class="mt-1 text-sm font-semibold text-champagne"><?= e($shipment['carrier']) ?> — Tracking # <span class="text-gold"><?= e($shipment['tracking_number'] ?: 'Pending Assignment') ?></span></p>
            <p class="mt-1 text-silver">Delivery Status: <?= e(ucwords(str_replace('_', ' ', $shipment['delivery_status']))) ?></p>
          </div>
          <?php if (!empty($shipment['tracking_url'])): ?>
            <a href="<?= e($shipment['tracking_url']) ?>" target="_blank" rel="noopener noreferrer" class="wb-btn-secondary text-xs">Track With Carrier</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Items -->
        <div>
          <h3 class="wb-label mb-3">Ordered Pieces</h3>
          <div class="divide-y divide-white/10 rounded-xl border border-white/10 bg-obsidian/60 px-4">
            <?php foreach ($order['items'] as $it): ?>
              <div class="py-3 flex items-center justify-between text-xs">
                <div>
                  <p class="font-medium text-champagne"><?= e($it['product_name_snapshot']) ?></p>
                  <p class="text-silver/70">SKU: <?= e($it['sku_snapshot']) ?> · Qty: <?= (int) $it['quantity'] ?></p>
                  <?php if (!empty($it['is_personalized'])): ?>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-champagne bg-gold/10 border border-gold/30 rounded px-2 py-0.5 w-fit">
                      <span class="text-gold font-semibold">✨ Engraved (+<?= e(money($it['personalization_fee'] ?? 10.00, $cur)) ?>):</span>
                      <?php if (!empty($it['personalization_text'])): ?>
                        <span class="italic font-serif">"<?= e($it['personalization_text']) ?>"</span>
                        <span class="text-silver/80 text-[10px]">(<?= e($it['personalization_font'] ?? 'Cinzel Serif') ?> &bull; <?= e($it['personalization_position'] ?? 'Blade Center') ?>)</span>
                      <?php endif; ?>
                      <?php if (!empty($it['personalization_logo'])): ?>
                        <a href="<?= e(asset($it['personalization_logo'])) ?>" target="_blank" class="text-gold underline ml-1 font-medium">View Logo</a>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <span class="font-semibold text-gold tabular-nums"><?= e(money($it['line_total'], $cur)) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Status Timeline -->
        <div>
          <h3 class="wb-label mb-3">Order &amp; Verification Timeline</h3>
          <div class="space-y-3">
            <?php foreach ($order['history'] as $h): ?>
              <div class="flex gap-3 text-xs border-l-2 border-gold/40 pl-4 py-1">
                <div class="flex-1">
                  <p class="font-semibold text-champagne"><?= e(ucwords(str_replace('_', ' ', $h['new_status']))) ?></p>
                  <?php if (!empty($h['note'])): ?><p class="text-silver mt-0.5"><?= e($h['note']) ?></p><?php endif; ?>
                </div>
                <span class="text-silver/70 whitespace-nowrap"><?= e(format_dt($h['created_at'])) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (in_array($order['payment_status'], ['awaiting_payment', 'payment_rejected', 'partially_paid'], true) && $order['order_status'] !== 'cancelled'): ?>
          <div class="border-t border-white/10 pt-5">
            <a href="<?= e(url('/order-confirmation/' . urlencode($order['order_number']) . '?token=' . urlencode($order['tracking_token']))) ?>" class="wb-btn-primary text-xs">
              Submit or Update Bank Payment Proof
            </a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>


<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Attribution Audit &amp; QR Share</span>
    <h1 class="wb-heading text-3xl font-semibold"><?= e($link['name']) ?></h1>
    <p class="text-xs text-silver font-mono mt-1 break-all"><?= e($shortUrl) ?></p>
  </div>
  <div class="flex gap-2">
    <button type="button" data-copy-text="<?= e($shortUrl) ?>" class="wb-btn-primary text-xs">Copy Tracking URL</button>
    <a href="<?= e(url('/admin/marketing/tracking-links/' . $link['id'] . '/qr.svg')) ?>" class="wb-btn-secondary text-xs">Download QR SVG</a>
    <a href="<?= e(url('/admin/marketing/tracking-links')) ?>" class="wb-btn-ghost text-xs">&larr; Back</a>
  </div>
</div>

<div class="grid gap-6 lg:grid-cols-12">
  <div class="lg:col-span-4 wb-card p-6 text-center space-y-4">
    <h2 class="font-serif text-xl text-gold">Scannable QR Code</h2>
    <div class="inline-block rounded-xl bg-champagne p-3"><?= $qrSvg ?></div>
    <p class="text-xs text-silver">Platform: <strong class="text-champagne"><?= e($link['platform']) ?></strong> · Campaign: <strong class="text-champagne"><?= e($link['campaign_name'] ?: 'Standalone') ?></strong></p>
    <?php if (!empty($link['coupon_code'])): ?>
      <p class="text-xs text-emerald-300">Auto-applies Coupon: <strong><?= e($link['coupon_code']) ?></strong></p>
    <?php endif; ?>
    <form action="<?= e(url('/admin/marketing/tracking-links/' . $link['id'] . '/archive')) ?>" method="post" data-confirm="Archive this link? Existing order attributions remain preserved.">
      <?= csrf_field() ?>
      <button class="wb-btn-ghost text-xs text-red-300 w-full">Archive Tracking Link</button>
    </form>
  </div>

  <div class="lg:col-span-8 min-w-0 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Attributed Orders Audit (<?= count($attributedOrders) ?>)</h2>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[600px] text-left text-xs">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver">
          <tr><th class="py-2 pr-3">Order #</th><th class="py-2 px-2">Customer</th><th class="py-2 px-2">Click Time</th><th class="py-2 px-2 text-right">Order Total</th><th class="py-2 px-2 text-right">Verified Paid</th><th class="py-2 pl-2">Payment Status</th></tr>
        </thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($attributedOrders as $ao): ?>
            <tr>
              <td class="py-2 pr-3 font-semibold text-gold whitespace-nowrap"><a href="<?= e(url('/admin/orders/' . $ao['id'])) ?>"><?= e($ao['order_number']) ?></a></td>
              <td class="py-2 px-2"><?= e($ao['customer_name']) ?></td>
              <td class="py-2 px-2 text-silver whitespace-nowrap"><?= e(format_dt($ao['click_timestamp'])) ?></td>
              <td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($ao['grand_total'], $ao['currency_code'])) ?></td>
              <td class="py-2 px-2 text-right tabular-nums text-emerald-400 whitespace-nowrap"><?= e(money($ao['amount_paid'], $ao['currency_code'])) ?></td>
              <td class="py-2 pl-2 whitespace-nowrap"><?= e(ucwords(str_replace('_', ' ', $ao['payment_status']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


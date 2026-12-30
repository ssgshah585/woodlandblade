<div class="mb-6 flex items-center justify-between">
  <div><span class="wb-label">Customer Profile</span><h1 class="wb-heading text-3xl font-semibold"><?= e($customer['full_name']) ?></h1><p class="text-xs text-silver"><?= e($customer['email']) ?> · <?= e($customer['phone'] ?: 'No phone') ?></p></div>
  <a href="<?= e(url('/admin/customers')) ?>" class="wb-btn-ghost text-xs">&larr; Back</a>
</div>

<div class="grid gap-6 lg:grid-cols-12">
  <div class="lg:col-span-8 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Orders</h2>
    <div class="space-y-2.5 text-xs">
      <?php foreach ($orders as $o): ?>
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-white/10 bg-obsidian/70 p-3">
          <a href="<?= e(url('/admin/orders/' . $o['id'])) ?>" class="font-semibold text-gold"><?= e($o['order_number']) ?></a>
          <span class="text-silver"><?= e(format_dt($o['placed_at'])) ?></span>
          <span><?= e(ucwords(str_replace('_', ' ', $o['payment_status']))) ?></span>
          <span class="font-semibold tabular-nums"><?= e(money($o['grand_total'], $o['currency_code'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="lg:col-span-4 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Saved Addresses</h2>
    <div class="space-y-3 text-xs text-silver">
      <?php foreach ($addresses as $a): ?>
        <div class="border-b border-white/10 pb-2">
          <p class="font-semibold text-champagne"><?= e($a['label']) ?></p>
          <p><?= e($a['address_line1']) ?>, <?= e($a['city']) ?>, <?= e($a['country_name']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>


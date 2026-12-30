<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Social &amp; Campaign Attribution</span>
    <h1 class="wb-heading mt-1 text-3xl font-semibold">Sales Tracking Links Generator</h1>
    <p class="text-xs text-silver mt-1">Only independently verified paid orders count in <strong>Confirmed Sales</strong>. Placed unpaid orders appear separately under Awaiting Payment.</p>
  </div>
  <a href="<?= e(url('/admin/marketing/campaign-analytics/export/csv?preset=' . urlencode($preset))) ?>" class="wb-btn-secondary text-xs">Export Performance CSV</a>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Generator Form -->
  <div class="lg:col-span-4 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Create Trackable Campaign Link</h2>
    <form action="<?= e(url('/admin/marketing/tracking-links/store')) ?>" method="post" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div><label class="block text-silver mb-1">Link Name *</label><input type="text" name="name" required placeholder="e.g. Instagram November Dagger Push" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Unique URL Slug (auto if blank)</label><input type="text" name="slug" placeholder="instagram-november" class="wb-input text-xs"></div>
      <div>
        <label class="block text-silver mb-1">Platform / Source *</label>
        <select name="platform" class="wb-select text-xs">
          <option>Instagram</option><option>Facebook</option><option>TikTok</option><option>WhatsApp</option>
          <option>Pinterest</option><option>YouTube</option><option>Email</option><option>Other</option>
        </select>
      </div>
      <div>
        <label class="block text-silver mb-1">Associate Campaign (Existing or New)</label>
        <select name="campaign_id" class="wb-select text-xs mb-2">
          <option value="">-- Create New Campaign Below --</option>
          <?php foreach ($campaigns as $mc): ?><option value="<?= (int) $mc['id'] ?>"><?= e($mc['name']) ?> (<?= e($mc['platform']) ?>)</option><?php endforeach; ?>
        </select>
        <input type="text" name="new_campaign_name" placeholder="Or enter new Campaign Name" class="wb-input text-xs">
      </div>
      <div>
        <label class="block text-silver mb-1">Destination Type</label>
        <select name="destination_type" class="wb-select text-xs" onchange="document.getElementById('tl-prod').classList.toggle('hidden', this.value!=='product');document.getElementById('tl-cat').classList.toggle('hidden', this.value!=='category');document.getElementById('tl-cust').classList.toggle('hidden', this.value!=='custom');">
          <option value="home">Homepage</option>
          <option value="shop">All Products (/shop)</option>
          <option value="product">Specific Product</option>
          <option value="category">Specific Category</option>
          <option value="custom">Custom Landing URL</option>
        </select>
      </div>
      <div id="tl-prod" class="hidden">
        <label class="block text-silver mb-1">Target Product</label>
        <select name="destination_product_id" class="wb-select text-xs">
          <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> (<?= e($p['sku']) ?>)</option><?php endforeach; ?>
        </select>
      </div>
      <div id="tl-cat" class="hidden">
        <label class="block text-silver mb-1">Target Category</label>
        <select name="destination_category_id" class="wb-select text-xs">
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div id="tl-cust" class="hidden">
        <label class="block text-silver mb-1">Custom URL</label>
        <input type="text" name="destination_url" placeholder="/wholesale" class="wb-input text-xs">
      </div>
      <div>
        <label class="block text-silver mb-1">Auto-Apply Coupon (Optional)</label>
        <select name="coupon_id" class="wb-select text-xs">
          <option value="">None</option>
          <?php foreach ($coupons as $cp): ?><option value="<?= (int) $cp['id'] ?>"><?= e($cp['code']) ?> — <?= e($cp['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label class="block text-silver mb-1">Expiration (Optional)</label><input type="datetime-local" name="expires_at" class="wb-input text-xs"></div>
      <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Generate Tracking Link</button>
    </form>
  </div>

  <!-- Performance Table -->
  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <div class="p-4 border-b border-white/10 flex flex-wrap justify-between gap-2 items-center">
      <h2 class="font-serif text-xl text-champagne">Campaign Performance (<?= e($range['start']) ?> &rarr; <?= e($range['end']) ?>)</h2>
      <form method="get" class="flex gap-2">
        <select name="preset" onchange="this.form.submit()" class="wb-select w-auto text-xs">
          <option value="7d" <?= $preset === '7d' ? 'selected' : '' ?>>Last 7 Days</option>
          <option value="30d" <?= $preset === '30d' ? 'selected' : '' ?>>Last 30 Days</option>
          <option value="this_year" <?= $preset === 'this_year' ? 'selected' : '' ?>>This Year</option>
        </select>
      </form>
    </div>
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3">Campaign / Link</th><th class="p-3">Platform</th><th class="p-3 text-right">Clicks (Uniq)</th><th class="p-3 text-right">Placed</th><th class="p-3 text-right">Paid</th><th class="p-3 text-right">Confirmed Sales</th><th class="p-3 text-right">Conv %</th><th class="p-3 text-right">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($links as $l): ?>
          <tr class="hover:bg-white/5">
            <td class="p-3">
              <a href="<?= e(url('/admin/marketing/tracking-links/' . $l['id'])) ?>" class="font-semibold text-gold hover:underline"><?= e($l['name']) ?></a>
              <span class="block text-[10px] text-silver font-mono">/r/<?= e($l['slug']) ?></span>
            </td>
            <td class="p-3"><?= e($l['platform']) ?></td>
            <td class="p-3 text-right tabular-nums"><?= (int) $l['total_clicks'] ?> <span class="text-silver">(<?= (int) $l['unique_visitors'] ?>)</span></td>
            <td class="p-3 text-right tabular-nums"><?= (int) $l['orders_placed'] ?> <span class="text-[10px] text-amber-300">(<?= (int) $l['orders_awaiting_payment'] ?> unpd)</span></td>
            <td class="p-3 text-right tabular-nums font-bold text-emerald-400"><?= (int) $l['paid_orders'] ?></td>
            <td class="p-3 text-right tabular-nums font-bold text-champagne"><?= e(money($l['net_confirmed_sales'])) ?></td>
            <td class="p-3 text-right tabular-nums text-gold"><?= $l['conversion_rate'] ?>%</td>
            <td class="p-3 text-right whitespace-nowrap space-x-1">
              <button type="button" data-copy-text="<?= e($l['short_url']) ?>" class="wb-btn-ghost py-1 px-2 text-[10px]">Copy</button>
              <a href="<?= e(url('/admin/marketing/tracking-links/' . $l['id'])) ?>" class="wb-btn-ghost py-1 px-2 text-[10px]">QR / Audit</a>
              <form action="<?= e(url('/admin/marketing/tracking-links/' . $l['id'] . '/toggle')) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px]"><?= $l['is_active'] ? 'Disable' : 'Enable' ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


<div class="mb-6"><span class="wb-label">Promotions</span><h1 class="wb-heading text-3xl font-semibold">Discount Coupons &amp; Codes</h1></div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <div class="lg:col-span-4 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Create Coupon</h2>
    <form action="<?= e(url('/admin/marketing/coupons/store')) ?>" method="post" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">Code *</label><input type="text" name="code" required placeholder="FORGE15" class="wb-input text-xs uppercase"></div>
        <div><label class="block text-silver mb-1">Title *</label><input type="text" name="name" required placeholder="VIP 15% Off" class="wb-input text-xs"></div>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div>
          <label class="block text-silver mb-1">Type</label>
          <select name="discount_type" class="wb-select text-xs"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed Amount ($)</option></select>
        </div>
        <div><label class="block text-silver mb-1">Value *</label><input type="number" step="0.01" name="discount_value" required class="wb-input text-xs"></div>
      </div>
      <div class="grid grid-cols-3 gap-2">
        <div><label class="block text-silver mb-1">Min Order</label><input type="number" step="0.01" name="min_order_amount" value="0" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Max Disc</label><input type="number" step="0.01" name="max_discount_amount" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Usage Limit</label><input type="number" name="usage_limit" class="wb-input text-xs"></div>
      </div>
      <div>
        <label class="block text-silver mb-1">Applies To</label>
        <select name="applies_to" class="wb-select text-xs" onchange="document.getElementById('cp-cats').classList.toggle('hidden', this.value!=='categories');document.getElementById('cp-prods').classList.toggle('hidden', this.value!=='products');">
          <option value="all">All Products</option>
          <option value="categories">Specific Categories</option>
          <option value="products">Specific Products</option>
        </select>
      </div>
      <div id="cp-cats" class="hidden">
        <label class="block text-silver mb-1">Select Target Categories (Ctrl/Cmd + click)</label>
        <select name="target_ids[]" multiple size="4" class="wb-select text-xs">
          <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div id="cp-prods" class="hidden">
        <label class="block text-silver mb-1">Select Target Products (Ctrl/Cmd + click)</label>
        <select name="target_ids[]" multiple size="4" class="wb-select text-xs">
          <?php foreach ($products as $prod): ?><option value="<?= (int) $prod['id'] ?>"><?= e($prod['name']) ?> (<?= e($prod['sku']) ?>)</option><?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">Starts</label><input type="datetime-local" name="starts_at" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Expires</label><input type="datetime-local" name="expires_at" class="wb-input text-xs"></div>
      </div>
      <button type="submit" class="wb-btn-primary w-full text-xs">Create Coupon</button>
    </form>
  </div>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3">Code</th><th class="p-3">Campaign</th><th class="p-3">Discount</th><th class="p-3 text-center">Used / Limit</th><th class="p-3">Status</th><th class="p-3 text-right">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($coupons as $c): ?>
          <tr>
            <td class="p-3 font-mono font-bold text-gold"><?= e($c['code']) ?></td>
            <td class="p-3"><?= e($c['name']) ?></td>
            <td class="p-3"><?= $c['discount_type'] === 'percentage' ? (float) $c['discount_value'] . '%' : money($c['discount_value']) ?></td>
            <td class="p-3 text-center tabular-nums"><?= (int) $c['usage_count'] ?> / <?= $c['usage_limit'] ?: '&infin;' ?></td>
            <td class="p-3"><?= $c['is_active'] ? '<span class="text-emerald-300">Active</span>' : '<span class="text-silver">Paused</span>' ?></td>
            <td class="p-3 text-right space-x-1">
              <form action="<?= e(url('/admin/marketing/coupons/' . $c['id'] . '/toggle')) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px]"><?= $c['is_active'] ? 'Disable' : 'Enable' ?></button></form>
              <form action="<?= e(url('/admin/marketing/coupons/' . $c['id'] . '/delete')) ?>" method="post" class="inline" data-confirm="Delete coupon?"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px] text-red-300">Delete</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


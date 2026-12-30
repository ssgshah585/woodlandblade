<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Catalog Management</span>
    <h1 class="wb-heading text-3xl font-semibold">Products (<?= count($products) ?>)</h1>
  </div>
  <a href="<?= e(url('/admin/products/create')) ?>" class="wb-btn-primary text-xs"><?= icon('plus', 'w-4 h-4') ?> Add New Product</a>
</div>

<form method="get" class="wb-card p-4 mb-6 flex flex-wrap gap-3 items-end">
  <div class="flex-1 min-w-[180px]">
    <label class="block text-[10px] uppercase text-silver mb-1">Search Name or SKU</label>
    <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Search..." class="wb-input text-xs">
  </div>
  <div>
    <label class="block text-[10px] uppercase text-silver mb-1">Category</label>
    <select name="category_id" class="wb-select text-xs">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= (int) $filters['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="block text-[10px] uppercase text-silver mb-1">Filter</label>
    <select name="status" class="wb-select text-xs">
      <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active &amp; Drafts</option>
      <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive Only</option>
      <option value="low_stock" <?= $filters['status'] === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
      <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
    </select>
  </div>
  <button type="submit" class="wb-btn-secondary text-xs py-2.5">Filter</button>
</form>

<div class="wb-card overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
      <tr>
        <th class="p-3.5">Product</th><th class="p-3.5">SKU</th><th class="p-3.5">Category</th>
        <th class="p-3.5 text-right">Sell / Sale</th><th class="p-3.5 text-right">Cost</th>
        <th class="p-3.5 text-center">Avail / Res</th><th class="p-3.5">Status</th><th class="p-3.5 text-right">Actions</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($products as $p):
          $avail = (int) $p['stock_quantity'] - (int) $p['reserved_quantity'];
      ?>
        <tr class="hover:bg-white/5">
          <td class="p-3.5">
            <div class="flex items-center gap-3">
              <img src="<?= e(asset($p['primary_image'] ?: 'assets/images/products/hunting-knife.jpg')) ?>" alt="" class="h-11 w-11 rounded-lg object-cover border border-white/10">
              <div>
                <a href="<?= e(url('/admin/products/edit/' . $p['id'])) ?>" class="font-semibold text-champagne hover:text-gold"><?= e($p['name']) ?></a>
                <div class="flex gap-1.5 mt-0.5 text-[10px]">
                  <?php if ($p['is_featured']): ?><span class="text-gold">Featured</span><?php endif; ?>
                  <?php if ($p['is_best_seller']): ?><span class="text-emerald-400">Best Seller</span><?php endif; ?>
                </div>
              </div>
            </div>
          </td>
          <td class="p-3.5 text-silver"><?= e($p['sku']) ?></td>
          <td class="p-3.5 text-silver"><?= e($p['category_name']) ?></td>
          <td class="p-3.5 text-right tabular-nums">
            <?= e(money($p['selling_price'])) ?>
            <?php if (!empty($p['sale_price'])): ?><span class="block text-[10px] text-emerald-400">Sale: <?= e(money($p['sale_price'])) ?></span><?php endif; ?>
          </td>
          <td class="p-3.5 text-right tabular-nums text-silver"><?= e(money($p['cost_price'])) ?></td>
          <td class="p-3.5 text-center tabular-nums">
            <span class="<?= $avail <= (int) $p['low_stock_threshold'] ? 'text-amber-300 font-bold' : 'text-champagne' ?>"><?= $avail ?></span>
            <span class="text-silver/60">/ <?= (int) $p['reserved_quantity'] ?></span>
          </td>
          <td class="p-3.5">
            <span class="wb-badge <?= $p['is_active'] ? 'bg-emerald-950/80 text-emerald-300 border border-emerald-500/30' : 'bg-white/10 text-silver' ?>">
              <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td class="p-3.5 text-right whitespace-nowrap">
            <div class="inline-flex flex-wrap justify-end gap-1.5">
              <a href="<?= e(url('/admin/products/edit/' . $p['id'])) ?>" class="wb-btn-ghost py-1 px-2 text-[11px]">Edit</a>
              <form action="<?= e(url('/admin/products/duplicate/' . $p['id'])) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px]">Duplicate</button></form>
              <form action="<?= e(url('/admin/products/toggle/' . $p['id'])) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px]"><?= $p['is_active'] ? 'Disable' : 'Enable' ?></button></form>
              <?php if (empty($p['is_archived'])): ?>
                <form action="<?= e(url('/admin/products/archive/' . $p['id'])) ?>" method="post" data-confirm="Archive this product?" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px] text-amber-300">Archive</button></form>
              <?php else: ?>
                <form action="<?= e(url('/admin/products/restore/' . $p['id'])) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px] text-emerald-300">Restore</button></form>
              <?php endif; ?>
              <form action="<?= e(url('/admin/products/delete/' . $p['id'])) ?>" method="post" data-confirm="Permanently delete &quot;<?= e($p['name']) ?>&quot;? Existing order records will remain safely intact." class="inline"><?= csrf_field() ?><button type="submit" class="wb-btn-ghost py-1 px-2 text-[11px] border-red-500/35 text-red-400 hover:bg-red-950/50 hover:border-red-400">Delete</button></form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


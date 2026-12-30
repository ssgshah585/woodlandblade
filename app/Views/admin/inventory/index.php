<div class="mb-6">
  <span class="wb-label">Warehouse &amp; Reservations</span>
  <h1 class="wb-heading text-3xl font-semibold">Inventory Control &amp; Movement Ledger</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12">
  <div class="lg:col-span-7 wb-card overflow-x-auto">
    <div class="p-4 border-b border-white/10"><h2 class="font-serif text-xl text-gold">Stock Levels</h2></div>
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3">SKU</th><th class="p-3">Product</th><th class="p-3 text-center">On Hand</th><th class="p-3 text-center">Reserved</th><th class="p-3 text-center">Available</th><th class="p-3">Adjust</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($products as $p): $avail = (int) $p['stock_quantity'] - (int) $p['reserved_quantity']; ?>
          <tr>
            <td class="p-3 text-silver"><?= e($p['sku']) ?></td>
            <td class="p-3 font-medium text-champagne"><?= e($p['name']) ?></td>
            <td class="p-3 text-center tabular-nums"><?= (int) $p['stock_quantity'] ?></td>
            <td class="p-3 text-center tabular-nums text-amber-300"><?= (int) $p['reserved_quantity'] ?></td>
            <td class="p-3 text-center tabular-nums font-bold <?= $avail <= (int) $p['low_stock_threshold'] ? 'text-red-400' : 'text-emerald-400' ?>"><?= $avail ?></td>
            <td class="p-3">
              <form action="<?= e(url('/admin/inventory/adjust')) ?>" method="post" class="flex items-center gap-1.5">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                <input type="number" name="stock_quantity" value="<?= (int) $p['stock_quantity'] ?>" min="0" class="wb-input w-16 py-1 px-2 text-xs text-center">
                <button class="wb-btn-ghost py-1 px-2 text-[11px]">Set</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="lg:col-span-5 wb-card overflow-x-auto">
    <div class="p-4 border-b border-white/10"><h2 class="font-serif text-xl text-gold">Recent Stock Movements</h2></div>
    <div class="divide-y divide-white/5 max-h-[600px] overflow-y-auto">
      <?php foreach ($movements as $m): ?>
        <div class="p-3.5 text-xs flex justify-between gap-3">
          <div>
            <p class="font-semibold text-champagne"><?= e($m['product_name']) ?> <span class="text-gold">(<?= e($m['movement_type']) ?>)</span></p>
            <p class="text-silver text-[11px]"><?= e($m['notes']) ?></p>
          </div>
          <div class="text-right whitespace-nowrap">
            <span class="font-bold tabular-nums <?= $m['quantity_delta'] >= 0 ? 'text-emerald-400' : 'text-amber-300' ?>">
              <?= $m['quantity_delta'] > 0 ? '+' : '' ?><?= (int) $m['quantity_delta'] ?>
            </span>
            <p class="text-[10px] text-silver"><?= (int) $m['stock_before'] ?> &rarr; <?= (int) $m['stock_after'] ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>


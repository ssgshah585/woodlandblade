<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div><span class="wb-label">Margin Analysis</span><h1 class="wb-heading text-3xl font-semibold">Product &amp; Category Profitability</h1></div>
  <a href="<?= e(url('/admin/finance/profitability/export/csv?start=' . urlencode($range['start']) . '&end=' . urlencode($range['end']))) ?>" class="wb-btn-secondary text-xs">Export CSV</a>
</div>

<div class="grid gap-6 lg:grid-cols-12">
  <div class="lg:col-span-7 min-w-0 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">By Product</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[540px]">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2 pr-2">SKU</th><th class="py-2 px-2">Product</th><th class="py-2 px-2 text-right">Units</th><th class="py-2 px-2 text-right">Revenue</th><th class="py-2 px-2 text-right">COGS</th><th class="py-2 px-2 text-right">Profit</th><th class="py-2 pl-2 text-right">Margin</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($byProduct as $p): ?>
            <tr><td class="py-2 pr-2 text-silver whitespace-nowrap"><?= e($p['sku']) ?></td><td class="py-2 px-2"><?= e($p['product_name']) ?></td><td class="py-2 px-2 text-right"><?= (int) $p['units_sold'] ?></td><td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($p['gross_revenue'])) ?></td><td class="py-2 px-2 text-right tabular-nums text-silver whitespace-nowrap"><?= e(money($p['total_cogs'])) ?></td><td class="py-2 px-2 text-right tabular-nums text-emerald-400 font-semibold whitespace-nowrap"><?= e(money($p['gross_profit'])) ?></td><td class="py-2 pl-2 text-right text-gold whitespace-nowrap"><?= $p['margin_pct'] ?>%</td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="lg:col-span-5 min-w-0 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">By Category</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[380px]">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2 pr-2">Category</th><th class="py-2 px-2 text-right">Units</th><th class="py-2 px-2 text-right">Revenue</th><th class="py-2 px-2 text-right">Profit</th><th class="py-2 pl-2 text-right">Margin</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($byCategory as $c): ?>
            <tr><td class="py-2 pr-2 font-medium"><?= e($c['category_name']) ?></td><td class="py-2 px-2 text-right"><?= (int) $c['units_sold'] ?></td><td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($c['revenue'])) ?></td><td class="py-2 px-2 text-right tabular-nums text-emerald-400 whitespace-nowrap"><?= e(money($c['gross_profit'])) ?></td><td class="py-2 pl-2 text-right text-gold whitespace-nowrap"><?= $c['margin_pct'] ?>%</td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


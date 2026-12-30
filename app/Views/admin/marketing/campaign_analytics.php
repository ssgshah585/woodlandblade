<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div><span class="wb-label">ROI &amp; Paid Conversion</span><h1 class="wb-heading text-3xl font-semibold">Campaign Analytics Comparison</h1></div>
  <a href="<?= e(url('/admin/marketing/campaign-analytics/export/csv?preset=' . urlencode($preset))) ?>" class="wb-btn-secondary text-xs">Export CSV</a>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-8">
  <div class="wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-3">Confirmed Sales by Platform</h2>
    <canvas data-bar-items="<?= e(json_encode(array_map(fn($p) => ['label' => $p['platform'], 'value' => $p['sales'], 'display' => money($p['sales']), 'color' => '#C4A46A'], $byPlatform))) ?>"></canvas>
  </div>
  <div class="wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-3">Estimated Campaign Profit by Platform</h2>
    <canvas data-bar-items="<?= e(json_encode(array_map(fn($p) => ['label' => $p['platform'], 'value' => max(0, $p['profit']), 'display' => money($p['profit']), 'color' => '#34D399'], $byPlatform))) ?>"></canvas>
  </div>
</div>

<div class="wb-card p-6 overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 text-[10px] uppercase text-silver">
      <tr><th class="py-2">Campaign</th><th class="py-2">Platform</th><th class="py-2 text-right">Clicks</th><th class="py-2 text-right">Orders Placed</th><th class="py-2 text-right">Paid Orders</th><th class="py-2 text-right">Confirmed Sales</th><th class="py-2 text-right">AOV</th><th class="py-2 text-right">Ad Spend</th><th class="py-2 text-right">Est. Profit</th></tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($links as $l): ?>
        <tr>
          <td class="py-2.5 font-semibold text-gold"><?= e($l['campaign_name']) ?></td>
          <td class="py-2.5"><?= e($l['platform']) ?></td>
          <td class="py-2.5 text-right tabular-nums"><?= (int) $l['total_clicks'] ?></td>
          <td class="py-2.5 text-right tabular-nums"><?= (int) $l['orders_placed'] ?></td>
          <td class="py-2.5 text-right tabular-nums font-bold text-emerald-400"><?= (int) $l['paid_orders'] ?></td>
          <td class="py-2.5 text-right tabular-nums font-semibold"><?= e(money($l['net_confirmed_sales'])) ?></td>
          <td class="py-2.5 text-right tabular-nums"><?= e(money($l['aov'])) ?></td>
          <td class="py-2.5 text-right tabular-nums text-red-300"><?= e(money($l['campaign_expense'])) ?></td>
          <td class="py-2.5 text-right tabular-nums text-emerald-300 font-bold"><?= e(money($l['estimated_profit'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


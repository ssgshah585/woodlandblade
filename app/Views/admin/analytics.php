<?php
$topProducts = $overview['top_products'] ?? [];
$campaigns = $overview['campaign_performance'] ?? [];
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-8">
  <div>
    <span class="wb-label">Storefront &amp; Campaign Intelligence</span>
    <h1 class="wb-heading mt-1 text-3xl font-semibold">Analytics Overview</h1>
  </div>
  <form method="get" class="flex flex-wrap gap-2">
    <input type="date" name="start" value="<?= e($range['start']) ?>" class="wb-input w-auto text-xs">
    <input type="date" name="end" value="<?= e($range['end']) ?>" class="wb-input w-auto text-xs">
    <button type="submit" class="wb-btn-primary text-xs">Update</button>
  </form>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-8">
  <div class="wb-card p-6">
    <h2 class="font-serif text-2xl text-champagne mb-4">Monthly Revenue vs Net Profit (<?= gmdate('Y') ?>)</h2>
    <canvas data-chart-series="<?= e(json_encode($monthlySeries ?? [])) ?>" data-height="240"></canvas>
  </div>
  <div class="wb-card p-6">
    <h2 class="font-serif text-2xl text-champagne mb-4">Campaign Confirmed Revenue</h2>
    <canvas data-bar-items="<?= e(json_encode(array_map(fn($c) => ['label' => $c['name'], 'value' => $c['net_confirmed_sales'], 'display' => money($c['net_confirmed_sales']), 'color' => '#C4A46A'], $campaigns))) ?>"></canvas>
  </div>
</div>

<div class="wb-card p-6 overflow-x-auto">
  <h2 class="font-serif text-2xl text-champagne mb-4">Top Performing Products (Verified Paid Units)</h2>
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 text-silver uppercase text-[10px]">
      <tr><th class="py-2">SKU</th><th class="py-2">Product</th><th class="py-2 text-right">Units Sold</th><th class="py-2 text-right">Revenue</th><th class="py-2 text-right">COGS</th><th class="py-2 text-right">Gross Profit</th><th class="py-2 text-right">Margin</th></tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($topProducts as $tp): ?>
        <tr>
          <td class="py-2.5 text-silver"><?= e($tp['sku']) ?></td>
          <td class="py-2.5 font-medium text-champagne"><?= e($tp['product_name']) ?></td>
          <td class="py-2.5 text-right tabular-nums"><?= (int) $tp['units_sold'] ?></td>
          <td class="py-2.5 text-right tabular-nums"><?= e(money($tp['gross_revenue'])) ?></td>
          <td class="py-2.5 text-right tabular-nums text-silver"><?= e(money($tp['total_cogs'])) ?></td>
          <td class="py-2.5 text-right tabular-nums text-emerald-400 font-semibold"><?= e(money($tp['gross_profit'])) ?></td>
          <td class="py-2.5 text-right tabular-nums text-gold"><?= $tp['margin_pct'] ?>%</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


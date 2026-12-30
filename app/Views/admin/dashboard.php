<?php
$k = $overview['kpis'] ?? [];
$series = $overview['series'] ?? [];
$statusBars = array_map(fn($r) => [
    'label' => ucwords(str_replace('_', ' ', $r['order_status'])),
    'value' => (int) $r['cnt'],
    'display' => (string) $r['cnt'],
    'color' => '#C4A46A',
], $overview['status_distribution'] ?? []);
$catBars = array_map(fn($r) => [
    'label' => $r['category_name'],
    'value' => (float) $r['revenue'],
    'display' => money($r['revenue']),
    'color' => '#34D399',
], $overview['sales_by_category'] ?? []);
?>

<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Executive Overview · Real Database Records</span>
    <h1 class="wb-heading mt-1 text-3xl sm:text-4xl font-semibold">Command Dashboard</h1>
    <p class="text-xs text-silver mt-1">Showing verified financial figures from <strong><?= e($range['start']) ?></strong> to <strong><?= e($range['end']) ?></strong>. Unpaid orders are isolated from verified revenue.</p>
  </div>

  <!-- Date Presets + Custom Filter -->
  <form method="get" action="<?= e(url('/admin')) ?>" class="flex flex-wrap items-center gap-2">
    <select name="preset" onchange="if(this.value!=='custom')this.form.submit()" class="wb-select w-auto text-xs">
      <?php foreach ([
        'today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 Days', '30d' => 'Last 30 Days',
        'this_month' => 'This Month', 'last_month' => 'Last Month', 'this_year' => 'This Year', 'custom' => 'Custom Range',
      ] as $pk => $pl): ?>
        <option value="<?= e($pk) ?>" <?= $preset === $pk ? 'selected' : '' ?>><?= e($pl) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="start" value="<?= e($range['start']) ?>" class="wb-input w-auto text-xs py-2">
    <input type="date" name="end" value="<?= e($range['end']) ?>" class="wb-input w-auto text-xs py-2">
    <button type="submit" class="wb-btn-ghost text-xs">Filter</button>
  </form>
</div>

<?php if (($demoTotal ?? 0) > 0 && \App\Helpers\Security::adminHasPermission('settings.general')): ?>
<div class="mb-6 wb-card border-amber-500/35 bg-obsidian/70 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
  <div class="flex items-center gap-3 min-w-0">
    <span class="rounded-lg bg-amber-950/80 border border-amber-500/40 p-2 text-amber-300 shrink-0"><?= icon('trash', 'w-4 h-4') ?></span>
    <div class="min-w-0">
      <p class="font-semibold text-champagne">Demo Financial &amp; Transactional Data Active (<?= (int) $demoTotal ?> records)</p>
      <p class="text-[11px] text-silver">Reset sample orders, revenue, payments, refunds &amp; demo P&amp;L entries cleanly under Settings &rarr; Data Management while keeping your full catalog intact.</p>
    </div>
  </div>
  <a href="<?= e(url('/admin/settings/data-management')) ?>" class="wb-btn-secondary py-2 px-3.5 text-xs shrink-0">Reset Demo Financial Data &rarr;</a>
</div>
<?php endif; ?>

<!-- Primary KPI Grid -->
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
  <div class="wb-card p-5 border-gold/30">
    <p class="text-[11px] uppercase tracking-wider text-silver">Verified Net Revenue</p>
    <p class="mt-2 text-2xl font-semibold text-gold tabular-nums"><?= e(money($k['verified_revenue'] ?? 0)) ?></p>
    <p class="mt-1 text-[11px] text-silver/80">Gross Sales: <?= e(money($k['gross_sales'] ?? 0)) ?></p>
  </div>
  <div class="wb-card p-5 border-emerald-500/30">
    <p class="text-[11px] uppercase tracking-wider text-silver">Gross Profit / Net Profit</p>
    <p class="mt-2 text-2xl font-semibold text-emerald-400 tabular-nums"><?= e(money($k['gross_profit'] ?? 0)) ?></p>
    <p class="mt-1 text-[11px] text-champagne">Net Profit: <strong class="<?= ($k['net_profit'] ?? 0) >= 0 ? 'text-emerald-300' : 'text-red-400' ?>"><?= e(money($k['net_profit'] ?? 0)) ?></strong></p>
  </div>
  <div class="wb-card p-5 border-amber-500/30">
    <p class="text-[11px] uppercase tracking-wider text-silver">Payment Verification Queue</p>
    <p class="mt-2 text-2xl font-semibold text-amber-300 tabular-nums"><?= (int) ($k['verification_queue'] ?? 0) ?> Orders</p>
    <p class="mt-1 text-[11px] text-silver">Awaiting Cash: <?= e(money($k['awaiting_revenue'] ?? 0)) ?></p>
  </div>
  <div class="wb-card p-5">
    <p class="text-[11px] uppercase tracking-wider text-silver">Campaign-Attributed Sales</p>
    <p class="mt-2 text-2xl font-semibold text-champagne tabular-nums"><?= e(money($k['campaign_sales'] ?? 0)) ?></p>
    <p class="mt-1 text-[11px] text-gold">Paid Conv. Rate: <?= $k['campaign_conversion_rate'] !== null ? $k['campaign_conversion_rate'] . '%' : 'N/A' ?></p>
  </div>
</div>

<!-- Secondary Metrics Strip -->
<div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 mb-8">
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Total Orders</p><p class="mt-1 text-lg font-semibold tabular-nums"><?= (int) ($k['total_orders'] ?? 0) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Pending Fulfillment</p><p class="mt-1 text-lg font-semibold tabular-nums"><?= (int) ($k['pending_orders'] ?? 0) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Paid Units Sold</p><p class="mt-1 text-lg font-semibold tabular-nums"><?= (int) ($k['products_sold'] ?? 0) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Operating Expenses</p><p class="mt-1 text-lg font-semibold text-red-300 tabular-nums"><?= e(money($k['total_expenses'] ?? 0)) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Refunds</p><p class="mt-1 text-lg font-semibold text-amber-300 tabular-nums"><?= e(money($k['refunds'] ?? 0)) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Inventory Cost / Low</p><p class="mt-1 text-lg font-semibold tabular-nums"><?= e(money($k['inventory_cost_value'] ?? 0)) ?> <span class="text-xs text-amber-400">(<?= (int) ($k['low_stock_count'] ?? 0) ?> low)</span></p></div>
</div>

<!-- Interactive Charts Row -->
<div class="grid gap-6 lg:grid-cols-12 mb-8">
  <div class="lg:col-span-8 wb-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
      <div>
        <h2 class="font-serif text-2xl text-champagne">Verified Revenue, Net Profit &amp; Expenses</h2>
        <p class="text-[11px] text-silver">Gold: Verified Revenue · Emerald: Net Profit · Coral: Operating Expenses</p>
      </div>
      <a href="<?= e(url('/admin/finance/profit-loss')) ?>" class="text-xs text-gold hover:underline">Open Full P&amp;L &rarr;</a>
    </div>
    <div class="w-full overflow-hidden">
      <canvas data-chart-series="<?= e(json_encode($series)) ?>" data-height="260"></canvas>
    </div>
  </div>

  <div class="lg:col-span-4 space-y-6">
    <div class="wb-card p-5">
      <h2 class="font-serif text-xl text-champagne mb-3">Sales by Category</h2>
      <canvas data-bar-items="<?= e(json_encode($catBars)) ?>"></canvas>
    </div>
    <div class="wb-card p-5">
      <h2 class="font-serif text-xl text-champagne mb-3">Order Status Mix</h2>
      <canvas data-bar-items="<?= e(json_encode($statusBars)) ?>"></canvas>
    </div>
  </div>
</div>

<!-- Tables Row: Recent Orders, Campaign Links & Low Stock -->
<div class="grid gap-6 lg:grid-cols-12">
  <div class="lg:col-span-7 min-w-0 wb-card p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-serif text-2xl text-champagne">Recent Orders</h2>
      <a href="<?= e(url('/admin/orders')) ?>" class="text-xs text-gold hover:underline">Manage All &rarr;</a>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[520px]">
        <thead class="border-b border-white/10 text-silver uppercase text-[10px]">
          <tr><th class="py-2 pr-3">Order</th><th class="py-2 px-2">Customer</th><th class="py-2 px-2">Total</th><th class="py-2 px-2">Payment</th><th class="py-2 pl-2">Status</th></tr>
        </thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($recentOrders as $ro): ?>
            <tr class="hover:bg-white/5">
              <td class="py-2.5 pr-3 font-semibold text-gold whitespace-nowrap"><a href="<?= e(url('/admin/orders/' . $ro['id'])) ?>"><?= e($ro['order_number']) ?></a></td>
              <td class="py-2.5 px-2"><?= e($ro['customer_name']) ?></td>
              <td class="py-2.5 px-2 tabular-nums whitespace-nowrap"><?= e(money($ro['grand_total'], $ro['currency_code'])) ?></td>
              <td class="py-2.5 px-2"><span class="rounded bg-white/10 px-2 py-0.5 text-[10px] whitespace-nowrap"><?= e(ucwords(str_replace('_', ' ', $ro['payment_status']))) ?></span></td>
              <td class="py-2.5 pl-2 whitespace-nowrap"><?= e(ucwords(str_replace('_', ' ', $ro['order_status']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="lg:col-span-5 space-y-6">
    <div class="wb-card p-6">
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-serif text-xl text-champagne">Top Campaign Links</h2>
        <a href="<?= e(url('/admin/marketing/tracking-links')) ?>" class="text-xs text-gold hover:underline">Manage Links</a>
      </div>
      <div class="space-y-2.5 text-xs">
        <?php foreach (array_slice($overview['campaign_performance'] ?? [], 0, 5) as $cp): ?>
          <div class="flex items-center justify-between rounded-lg bg-obsidian/70 px-3 py-2 border border-white/10">
            <div>
              <p class="font-semibold text-champagne"><?= e($cp['name']) ?> <span class="text-gold">(<?= e($cp['platform']) ?>)</span></p>
              <p class="text-[11px] text-silver"><?= (int) $cp['total_clicks'] ?> clicks · <?= (int) $cp['orders_placed'] ?> orders · <strong class="text-emerald-300"><?= (int) $cp['paid_orders'] ?> paid</strong></p>
            </div>
            <span class="font-semibold text-gold tabular-nums"><?= e(money($cp['net_confirmed_sales'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="wb-card p-6">
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-serif text-xl text-champagne">Low-Stock Alerts</h2>
        <a href="<?= e(url('/admin/inventory')) ?>" class="text-xs text-gold hover:underline">Inventory</a>
      </div>
      <?php if (empty($lowStockProducts)): ?>
        <p class="text-xs text-emerald-300">All active blades are above stock thresholds.</p>
      <?php else: ?>
        <div class="space-y-2 text-xs">
          <?php foreach ($lowStockProducts as $ls): $av = (int) $ls['stock_quantity'] - (int) $ls['reserved_quantity']; ?>
            <div class="flex items-center justify-between border-b border-white/10 pb-2">
              <a href="<?= e(url('/admin/products/edit/' . $ls['id'])) ?>" class="text-champagne hover:text-gold truncate max-w-[210px]"><?= e($ls['name']) ?></a>
              <span class="font-semibold text-amber-300 tabular-nums"><?= $av ?> left</span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>


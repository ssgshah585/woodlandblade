<?php
$s = $statement['summary'] ?? [];
$expBreak = $statement['expense_breakdown'] ?? [];
$qs = http_build_query(['preset' => $preset, 'start' => $range['start'], 'end' => $range['end']]);
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Financial Accounting Engine (USD Base)</span>
    <h1 class="wb-heading mt-1 text-3xl sm:text-4xl font-semibold">Profit &amp; Loss Statement</h1>
    <p class="text-xs text-silver mt-1">Period: <strong><?= e($range['start']) ?></strong> to <strong><?= e($range['end']) ?></strong> · Recognizes only verified paid orders; excludes unpaid bank transfers.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <a href="<?= e(url('/admin/finance/pnl/export/pdf?' . $qs)) ?>" class="wb-btn-primary text-xs"><?= icon('download', 'w-4 h-4') ?> Download P&amp;L PDF</a>
    <a href="<?= e(url('/admin/finance/pnl/export/csv?' . $qs)) ?>" class="wb-btn-secondary text-xs">Export CSV</a>
  </div>
</div>

<!-- Period Filter -->
<form method="get" class="wb-card p-4 mb-6 flex flex-wrap items-center gap-3">
  <select name="preset" onchange="if(this.value!=='custom')this.form.submit()" class="wb-select w-auto text-xs">
    <?php foreach ([
      'today' => 'Daily (Today)', 'yesterday' => 'Yesterday', '7d' => 'Weekly (7 Days)',
      '30d' => 'Last 30 Days', 'this_month' => 'Monthly (This Month)', 'last_month' => 'Last Month',
      'this_year' => 'Yearly (This Year)', 'custom' => 'Custom Date Range',
    ] as $pk => $pl): ?>
      <option value="<?= e($pk) ?>" <?= $preset === $pk ? 'selected' : '' ?>><?= e($pl) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="start" value="<?= e($range['start']) ?>" class="wb-input w-auto text-xs">
  <input type="date" name="end" value="<?= e($range['end']) ?>" class="wb-input w-auto text-xs">
  <button type="submit" class="wb-btn-ghost text-xs">Recalculate P&amp;L</button>
</form>

<!-- Executive Summary Strip -->
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 mb-6">
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Net Revenue</p><p class="mt-1 text-xl font-semibold text-champagne tabular-nums"><?= e(money($s['net_revenue'] ?? 0)) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Cost of Goods Sold</p><p class="mt-1 text-xl font-semibold text-amber-300 tabular-nums"><?= e(money($s['cogs'] ?? 0)) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Gross Profit (<?= $s['gross_margin_pct'] ?? 0 ?>%)</p><p class="mt-1 text-xl font-semibold text-gold tabular-nums"><?= e(money($s['gross_profit'] ?? 0)) ?></p></div>
  <div class="wb-card p-4"><p class="text-[10px] uppercase text-silver">Operating Expenses</p><p class="mt-1 text-xl font-semibold text-red-300 tabular-nums"><?= e(money($s['total_operating_expenses'] ?? 0)) ?></p></div>
  <div class="wb-card p-4 border-emerald-500/30"><p class="text-[10px] uppercase text-silver">Net Profit (<?= $s['net_margin_pct'] ?? 0 ?>%)</p><p class="mt-1 text-xl font-bold <?= ($s['net_profit'] ?? 0) >= 0 ? 'text-emerald-400' : 'text-red-400' ?> tabular-nums"><?= e(money($s['net_profit'] ?? 0)) ?></p></div>
</div>

<!-- Formal P&L Ledger + Chart -->
<div class="grid gap-6 lg:grid-cols-12 mb-8">
  <div class="lg:col-span-6 wb-card p-6">
    <h2 class="font-serif text-2xl text-gold mb-4">Formal Income Statement</h2>
    <div class="space-y-2 text-xs">
      <div class="flex justify-between py-1.5 border-b border-white/5"><span>Gross Product Sales (<?= (int) $s['verified_orders'] ?> Verified Orders)</span><span class="tabular-nums font-medium"><?= e(money($s['gross_sales'])) ?></span></div>
      <div class="flex justify-between py-1.5 border-b border-white/5 text-silver"><span>Less: Promotional Discounts</span><span class="tabular-nums">-<?= e(money($s['discounts'])) ?></span></div>
      <div class="flex justify-between py-1.5 border-b border-white/5 text-red-300"><span>Less: Returns &amp; Refunds (<?= (int) $s['refund_count'] ?>)</span><span class="tabular-nums">-<?= e(money($s['refunds'])) ?></span></div>
      <div class="flex justify-between py-2 border-b border-white/15 font-semibold text-champagne"><span>Net Product Sales</span><span class="tabular-nums"><?= e(money($s['net_product_sales'])) ?></span></div>
      <div class="flex justify-between py-1.5 border-b border-white/5 text-silver"><span>Plus: Shipping Income Collected</span><span class="tabular-nums">+<?= e(money($s['shipping_income'])) ?></span></div>
      <div class="flex justify-between py-2 border-b border-gold/25 font-bold text-sm text-champagne"><span>Total Net Revenue (Excl. Tax)</span><span class="tabular-nums"><?= e(money($s['net_revenue'])) ?></span></div>
      <div class="flex justify-between py-1.5 border-b border-white/5 text-amber-300"><span>Less: Cost of Goods Sold (Historical Snapshot)</span><span class="tabular-nums">-<?= e(money($s['cogs'])) ?></span></div>
      <div class="flex justify-between py-2.5 border-b border-gold/30 font-bold text-sm text-gold bg-obsidian/40 px-2 rounded"><span>Gross Profit (<?= $s['gross_margin_pct'] ?>%)</span><span class="tabular-nums"><?= e(money($s['gross_profit'])) ?></span></div>

      <p class="pt-3 text-[10px] uppercase tracking-widest text-silver">Operating Expenses</p>
      <?php foreach ($expBreak as $eb): ?>
        <div class="flex justify-between py-1 border-b border-white/5 text-silver"><span><?= e($eb['name']) ?></span><span class="tabular-nums">-<?= e(money($eb['amount'])) ?></span></div>
      <?php endforeach; ?>
      <div class="flex justify-between py-1 border-b border-white/5 text-silver"><span>Outbound Shipment Carrier Costs</span><span class="tabular-nums">-<?= e(money($s['shipment_carrier_costs'])) ?></span></div>
      <div class="flex justify-between py-1 border-b border-white/5 text-silver"><span>Bank &amp; Transaction Fee Adjustments</span><span class="tabular-nums">-<?= e(money($s['bank_fees_adjustment'])) ?></span></div>
      <div class="flex justify-between py-2 border-b border-white/15 font-semibold text-red-300"><span>Total Operating Expenses</span><span class="tabular-nums">-<?= e(money($s['total_operating_expenses'])) ?></span></div>
      <div class="flex justify-between py-1 text-emerald-300"><span>Plus: Other Income</span><span class="tabular-nums">+<?= e(money($s['other_income'])) ?></span></div>
      <div class="flex justify-between py-1 text-red-300"><span>Less: Other Costs / Write-Offs</span><span class="tabular-nums">-<?= e(money($s['other_costs'])) ?></span></div>
      <div class="flex justify-between py-3 mt-2 font-bold text-base bg-forest-dark/60 border border-gold/40 px-3 rounded-lg <?= $s['net_profit'] >= 0 ? 'text-emerald-300' : 'text-red-300' ?>">
        <span>NET PROFIT (<?= $s['net_margin_pct'] ?>%)</span>
        <span class="tabular-nums"><?= e(money($s['net_profit'])) ?></span>
      </div>

      <!-- Transparency Memos -->
      <div class="mt-4 rounded-xl border border-white/10 bg-obsidian/70 p-3.5 text-[11px] text-silver space-y-1">
        <p><strong>Cash Collected (Net of Refunds):</strong> <span class="text-champagne tabular-nums"><?= e(money($s['cash_collected'])) ?></span></p>
        <p><strong>Tax Collected (Pass-through, excl. from Revenue):</strong> <span class="tabular-nums"><?= e(money($s['tax_collected'])) ?></span></p>
        <p><strong>Unverified / Awaiting Payment Pipeline (Excluded):</strong> <span class="text-amber-300 tabular-nums"><?= (int) $s['awaiting_orders_count'] ?> orders (<?= e(money($s['awaiting_orders_amount'])) ?>)</span></p>
        <p><strong>Inventory Acquisition Cash Outflow (Excluded from OpEx to prevent COGS double-count):</strong> <span class="tabular-nums"><?= e(money($s['excluded_inventory_acquisition'])) ?></span></p>
      </div>
    </div>
  </div>

  <!-- Right Column: Trend Chart & Adjustments -->
  <div class="lg:col-span-6 space-y-6">
    <div class="wb-card p-6">
      <h2 class="font-serif text-xl text-champagne mb-3">Revenue, Profit &amp; Expense Trend</h2>
      <canvas data-chart-series="<?= e(json_encode($series)) ?>" data-height="250"></canvas>
    </div>

    <div class="wb-card p-6">
      <h2 class="font-serif text-xl text-gold mb-3">Record Financial Adjustment</h2>
      <form action="<?= e(url('/admin/finance/adjustments/store')) ?>" method="post" class="grid gap-3 sm:grid-cols-2 text-xs">
        <?= csrf_field() ?>
        <select name="adjustment_type" class="wb-select text-xs">
          <option value="other_income">Other Income (+)</option>
          <option value="bank_fee">Bank Fee (-)</option>
          <option value="other_cost">Other Applicable Cost (-)</option>
          <option value="write_off">Write-off (-)</option>
        </select>
        <input type="date" name="adjustment_date" value="<?= e(gmdate('Y-m-d')) ?>" required class="wb-input text-xs">
        <input type="text" name="title" required placeholder="Description" class="wb-input text-xs">
        <input type="number" step="0.01" name="amount" required placeholder="Amount (USD)" class="wb-input text-xs">
        <button type="submit" class="wb-btn-secondary text-xs sm:col-span-2">Add Financial Adjustment</button>
      </form>
    </div>
  </div>
</div>

<!-- Breakdown Tables: Product, Category, Campaign, Order -->
<div class="grid gap-6 lg:grid-cols-2">
  <div class="wb-card p-6 min-w-0">
    <h2 class="font-serif text-xl text-gold mb-3">Product-Wise Profit</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[420px]">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2 pr-2">Product</th><th class="py-2 px-2 text-right">Units</th><th class="py-2 px-2 text-right">Rev</th><th class="py-2 px-2 text-right">COGS</th><th class="py-2 pl-2 text-right">Profit</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach (array_slice($byProduct, 0, 10) as $bp): ?>
            <tr><td class="py-2 pr-2"><?= e($bp['product_name']) ?></td><td class="py-2 px-2 text-right"><?= (int) $bp['units_sold'] ?></td><td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($bp['gross_revenue'])) ?></td><td class="py-2 px-2 text-right tabular-nums text-silver whitespace-nowrap"><?= e(money($bp['total_cogs'])) ?></td><td class="py-2 pl-2 text-right tabular-nums text-emerald-400 font-semibold whitespace-nowrap"><?= e(money($bp['gross_profit'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="wb-card p-6 min-w-0">
    <h2 class="font-serif text-xl text-gold mb-3">Campaign-Wise Profit</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[420px]">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2 pr-2">Campaign Link</th><th class="py-2 px-2">Platform</th><th class="py-2 px-2 text-right">Paid Ord</th><th class="py-2 px-2 text-right">Sales</th><th class="py-2 pl-2 text-right">Est. Profit</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($byCampaign as $bc): ?>
            <tr><td class="py-2 pr-2"><?= e($bc['name']) ?></td><td class="py-2 px-2 text-silver"><?= e($bc['platform']) ?></td><td class="py-2 px-2 text-right"><?= (int) $bc['paid_orders'] ?></td><td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($bc['net_confirmed_sales'])) ?></td><td class="py-2 pl-2 text-right tabular-nums text-emerald-400 font-semibold whitespace-nowrap"><?= e(money($bc['estimated_profit'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="wb-card p-6 min-w-0">
    <h2 class="font-serif text-xl text-gold mb-3">Category-Wise Profit</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[420px]">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2 pr-2">Category</th><th class="py-2 px-2 text-right">Units</th><th class="py-2 px-2 text-right">Revenue</th><th class="py-2 px-2 text-right">COGS</th><th class="py-2 pl-2 text-right">Profit</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($byCategory as $bcat): ?>
            <tr><td class="py-2 pr-2"><?= e($bcat['category_name']) ?></td><td class="py-2 px-2 text-right"><?= (int) $bcat['units_sold'] ?></td><td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($bcat['revenue'])) ?></td><td class="py-2 px-2 text-right tabular-nums text-silver whitespace-nowrap"><?= e(money($bcat['cogs'])) ?></td><td class="py-2 pl-2 text-right tabular-nums text-emerald-400 font-semibold whitespace-nowrap"><?= e(money($bcat['gross_profit'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="wb-card p-6 min-w-0">
    <h2 class="font-serif text-xl text-gold mb-3">Order-Wise Profit</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs min-w-[420px]">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2 pr-2">Order</th><th class="py-2 px-2">Customer</th><th class="py-2 px-2 text-right">Net Rev</th><th class="py-2 px-2 text-right">COGS+Ship</th><th class="py-2 pl-2 text-right">Order Profit</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach (array_slice($byOrder, 0, 12) as $bo): ?>
            <tr><td class="py-2 pr-2 font-semibold text-gold whitespace-nowrap"><a href="<?= e(url('/admin/orders/' . $bo['id'])) ?>"><?= e($bo['order_number']) ?></a></td><td class="py-2 px-2"><?= e($bo['customer_name']) ?></td><td class="py-2 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($bo['net_revenue'])) ?></td><td class="py-2 px-2 text-right tabular-nums text-silver whitespace-nowrap"><?= e(money($bo['cogs'] + $bo['ship_cost'])) ?></td><td class="py-2 pl-2 text-right tabular-nums text-emerald-400 font-semibold whitespace-nowrap"><?= e(money($bo['order_profit'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


<div class="mb-6">
  <span class="wb-label">Financial Reporting Center</span>
  <h1 class="wb-heading text-3xl font-semibold">PDF &amp; CSV Financial Exports</h1>
</div>

<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
  <div class="wb-card p-6 flex flex-col justify-between">
    <div><h2 class="font-serif text-xl text-gold">Profit &amp; Loss Statement (PDF)</h2><p class="mt-2 text-xs text-silver">Formal executive P&amp;L report formatted for accounting review.</p></div>
    <a href="<?= e(url('/admin/finance/pnl/export/pdf')) ?>" class="wb-btn-primary mt-5 text-xs text-center">Download PDF</a>
  </div>
  <div class="wb-card p-6 flex flex-col justify-between">
    <div><h2 class="font-serif text-xl text-gold">Profit &amp; Loss Breakdown (CSV)</h2><p class="mt-2 text-xs text-silver">Spreadsheet-ready P&amp;L line items including cash &amp; COGS reconciliation.</p></div>
    <a href="<?= e(url('/admin/finance/pnl/export/csv')) ?>" class="wb-btn-secondary mt-5 text-xs text-center">Download CSV</a>
  </div>
  <div class="wb-card p-6 flex flex-col justify-between">
    <div><h2 class="font-serif text-xl text-gold">Product Profitability (CSV)</h2><p class="mt-2 text-xs text-silver">Historical COGS, revenue, and margin % per SKU.</p></div>
    <a href="<?= e(url('/admin/finance/profitability/export/csv')) ?>" class="wb-btn-secondary mt-5 text-xs text-center">Download CSV</a>
  </div>
  <div class="wb-card p-6 flex flex-col justify-between">
    <div><h2 class="font-serif text-xl text-gold">Expense Report (CSV)</h2><p class="mt-2 text-xs text-silver">Detailed expense ledger including P&amp;L classification tags.</p></div>
    <a href="<?= e(url('/admin/finance/expenses/export/csv')) ?>" class="wb-btn-secondary mt-5 text-xs text-center">Download CSV</a>
  </div>
</div>


<?php
$fs = $financeSummary;
$hasDemoFin = ((int) $fs['total_demo_financial_rows']) > 0;
$ordersList = $records['orders'] ?? [];
$expensesList = $records['expenses'] ?? [];
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div>
    <span class="wb-label">Settings &rarr; Data Management</span>
    <h1 class="wb-heading mt-1 text-3xl font-semibold">Data Management &amp; Financial Reset</h1>
    <p class="text-xs text-silver mt-1">Clear demonstration sales, orders, payments, refunds &amp; P&amp;L entries before going live while keeping your entire product catalog, categories, banners, bank accounts &amp; settings intact.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <a href="<?= e(url('/admin/settings/general')) ?>" class="wb-btn-ghost text-xs">&larr; General Settings</a>
    <a href="<?= e(url('/admin')) ?>" class="wb-btn-secondary text-xs">View Dashboard &rarr;</a>
  </div>
</div>

<!-- Top Financial Reset & Preservation KPIs -->
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
  <div class="wb-card min-w-0 p-5 <?= $hasDemoFin ? 'border-amber-500/40' : 'border-emerald-500/35' ?>">
    <p class="text-[10px] uppercase tracking-widest text-silver">Demo Orders Queued</p>
    <p class="mt-2 text-2xl font-bold tabular-nums <?= $hasDemoFin ? 'text-amber-300' : 'text-emerald-400' ?>"><?= (int) $fs['demo_orders'] ?></p>
    <p class="mt-1 text-[11px] text-silver/80">Verified Demo Rev: <strong class="text-champagne"><?= e(money($fs['demo_verified_revenue'])) ?></strong></p>
  </div>
  <div class="wb-card min-w-0 p-5 <?= ((int) $fs['demo_expenses']) > 0 ? 'border-amber-500/35' : 'border-emerald-500/35' ?>">
    <p class="text-[10px] uppercase tracking-widest text-silver">Demo P&amp;L Expenses</p>
    <p class="mt-2 text-2xl font-bold tabular-nums <?= ((int) $fs['demo_expenses']) > 0 ? 'text-amber-300' : 'text-emerald-400' ?>"><?= (int) $fs['demo_expenses'] ?></p>
    <p class="mt-1 text-[11px] text-silver/80">Total Expenses: <strong class="text-champagne"><?= e(money($fs['demo_expenses_amount'])) ?></strong></p>
  </div>
  <div class="wb-card min-w-0 p-5 border-emerald-500/30">
    <p class="text-[10px] uppercase tracking-widest text-silver">Catalog Products (Safe)</p>
    <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-400"><?= (int) $fs['preserved_products'] ?></p>
    <p class="mt-1 text-[11px] text-silver/80">Across <?= (int) $fs['preserved_categories'] ?> categories &amp; all variations</p>
  </div>
  <div class="wb-card min-w-0 p-5 border-gold/25">
    <p class="text-[10px] uppercase tracking-widest text-silver">Real Orders Protected</p>
    <p class="mt-2 text-2xl font-bold tabular-nums text-gold"><?= (int) $fs['live_orders'] ?></p>
    <p class="mt-1 text-[11px] text-silver/80">Plus <?= (int) $fs['preserved_bank_accounts'] ?> bank accounts &amp; <?= (int) $fs['preserved_tracking_links'] ?> links</p>
  </div>
</div>

<!-- Primary Card: Reset Demo Financial Data -->
<div class="grid gap-6 lg:grid-cols-12 items-start mb-8">
  <div class="lg:col-span-7 min-w-0 wb-card p-6 border-red-500/35 space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-white/10 pb-4">
      <div>
        <span class="wb-label text-red-300">Primary Financial Cleanup</span>
        <h2 class="font-serif text-2xl text-champagne mt-1">Reset Demo Financial Data</h2>
        <p class="text-xs text-silver mt-1">Clears only demonstration financial &amp; transactional records marked <code>is_demo = 1</code> and automatically creates a protected database backup beforehand.</p>
      </div>
      <button
        id="btn-open-reset-financial-modal"
        type="button"
        <?= $hasDemoFin ? '' : 'disabled' ?>
        class="inline-flex items-center gap-2 rounded-lg border border-red-500/60 bg-red-950/60 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-red-100 hover:bg-red-900/80 disabled:opacity-45 disabled:cursor-not-allowed transition shrink-0"
      >
        <?= icon('trash', 'w-4 h-4') ?>
        <span>Reset Demo Financial Data</span>
      </button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 text-xs">
      <div class="rounded-xl border border-red-500/25 bg-obsidian/70 p-4 space-y-2">
        <p class="font-semibold text-red-300 uppercase tracking-wider text-[11px]">Data That Will Be Cleared (Demo Only)</p>
        <ul class="space-y-1.5 text-silver">
          <li class="flex justify-between gap-2"><span>Demo Orders (<code>is_demo=1</code>)</span><strong class="text-champagne tabular-nums"><?= (int) $fs['demo_orders'] ?></strong></li>
          <li class="flex justify-between gap-2"><span>Demo Sales Items &amp; History</span><strong class="text-champagne tabular-nums"><?= (int) $fs['demo_order_items'] ?></strong></li>
          <li class="flex justify-between gap-2"><span>Demo Payments &amp; Proofs</span><strong class="text-champagne tabular-nums"><?= (int) $fs['demo_payments'] ?> / <?= (int) $fs['demo_payment_proofs'] ?></strong></li>
          <li class="flex justify-between gap-2"><span>Demo Refunds &amp; Returns</span><strong class="text-champagne tabular-nums"><?= (int) $fs['demo_refunds'] ?> (<?= e(money($fs['demo_refund_amount'])) ?>)</strong></li>
          <li class="flex justify-between gap-2"><span>Demo Shipments &amp; Attributions</span><strong class="text-champagne tabular-nums"><?= (int) $fs['demo_shipments'] ?> / <?= (int) $fs['demo_attributions'] ?></strong></li>
          <li class="flex justify-between gap-2"><span>Demo P&amp;L Expenses &amp; Adjustments</span><strong class="text-champagne tabular-nums"><?= (int) ($fs['demo_expenses'] + $fs['demo_adjustments']) ?></strong></li>
          <li class="flex justify-between gap-2"><span>Demo Outstanding Balances</span><strong class="text-champagne tabular-nums"><?= e(money($fs['demo_outstanding_balance'])) ?></strong></li>
        </ul>
      </div>

      <div class="rounded-xl border border-emerald-500/25 bg-obsidian/70 p-4 space-y-2">
        <p class="font-semibold text-emerald-300 uppercase tracking-wider text-[11px]">Guaranteed Preserved Data</p>
        <ul class="space-y-1.5 text-silver">
          <li class="flex justify-between gap-2"><span>All Products, Images &amp; Prices</span><strong class="text-emerald-300 tabular-nums"><?= (int) $fs['preserved_products'] ?> kept</strong></li>
          <li class="flex justify-between gap-2"><span>All Categories &amp; Subcategories</span><strong class="text-emerald-300 tabular-nums"><?= (int) $fs['preserved_categories'] ?> kept</strong></li>
          <li class="flex justify-between gap-2"><span>Bank &amp; Payment Configuration</span><strong class="text-emerald-300 tabular-nums"><?= (int) $fs['preserved_bank_accounts'] ?> kept</strong></li>
          <li class="flex justify-between gap-2"><span>Product Tracking Links &amp; Banners</span><strong class="text-emerald-300 tabular-nums"><?= (int) $fs['preserved_tracking_links'] ?> / <?= (int) $fs['preserved_banners'] ?> kept</strong></li>
          <li class="flex justify-between gap-2"><span>Real Customer Orders &amp; Expenses</span><strong class="text-emerald-300 tabular-nums"><?= (int) $fs['live_orders'] ?> / <?= (int) $fs['live_expenses'] ?> kept</strong></li>
          <li class="flex justify-between gap-2"><span>Admin Logins, Roles &amp; Settings</span><strong class="text-emerald-300">100% safe</strong></li>
        </ul>
      </div>
    </div>

    <?php if (!$hasDemoFin): ?>
      <div class="rounded-xl border border-emerald-500/35 bg-forest-dark/40 p-4 text-xs text-emerald-200 flex items-center gap-2.5">
        <?= icon('check-circle', 'w-4 h-4 text-emerald-400 shrink-0') ?>
        <span>No demo financial records remain. Financial dashboards, P&amp;L reports, and revenue graphs reflect strictly your real transactions (showing $0.00 where none exist yet).</span>
      </div>
    <?php endif; ?>
  </div>

  <!-- Right Column: Pre-Reset Backups & Optional Catalog Cleanup Link -->
  <div id="backups" class="lg:col-span-5 min-w-0 space-y-6">
    <div class="wb-card min-w-0 p-6 space-y-4 text-xs">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <span class="wb-label">Safety Snapshots</span>
          <h2 class="font-serif text-xl text-gold mt-0.5">Protected SQL Backups</h2>
        </div>
        <form action="<?= e(url('/admin/settings/data-management/backup')) ?>" method="post">
          <?= csrf_field() ?>
          <button type="submit" class="wb-btn-ghost py-1.5 px-3 text-[11px]">Create Backup Now</button>
        </form>
      </div>
      <p class="text-silver leading-relaxed">A full SQL backup is automatically saved to <code>storage/backups/</code> before <strong>Reset Demo Financial Data</strong> executes.</p>

      <?php if (empty($backups)): ?>
        <p class="rounded-lg border border-white/10 bg-obsidian/60 p-3 text-silver/70">No backup snapshots generated yet.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[380px] text-left text-[11px]">
            <thead class="border-b border-white/10 text-[10px] uppercase text-silver">
              <tr><th class="py-2 pr-2">Snapshot</th><th class="py-2 px-2 text-right">Size</th><th class="py-2 pl-2 text-right">Download</th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
              <?php foreach ($backups as $bk): ?>
                <tr>
                  <td class="py-2 pr-2 font-mono text-champagne break-all"><?= e($bk['filename']) ?><br><span class="text-[10px] text-silver/60"><?= e(format_dt($bk['modified_at'])) ?></span></td>
                  <td class="py-2 px-2 text-right tabular-nums whitespace-nowrap text-silver"><?= number_format($bk['size_bytes'] / 1024, 1) ?> KB</td>
                  <td class="py-2 pl-2 text-right whitespace-nowrap"><a href="<?= e(url('/admin/settings/data-management/backup/' . urlencode($bk['filename']))) ?>" class="text-gold hover:underline">SQL &darr;</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="wb-card min-w-0 p-5 border-white/10 text-xs space-y-2">
      <div class="flex items-center justify-between gap-2">
        <h3 class="font-serif text-lg text-champagne">Need Full Sample Asset Removal Instead?</h3>
        <span class="wb-badge bg-white/10 text-silver"><?= (int) $demoCatalogTotal ?></span>
      </div>
      <p class="text-silver leading-relaxed">The financial reset keeps all products intact. Only use the separate catalog purge tool if you also want to delete seeded sample products, reviews, or starter articles.</p>
      <a href="<?= e(url('/admin/settings/demo-data')) ?>" class="wb-btn-ghost inline-flex text-[11px]">Open Optional Catalog &amp; Asset Purge &rarr;</a>
    </div>
  </div>
</div>

<!-- Safe Demo Record Identification Tool (Requirement 5) -->
<div id="identify-records" class="wb-card min-w-0 p-6 space-y-5">
  <div class="border-b border-white/10 pb-4">
    <span class="wb-label">Distinguish Test vs. Real Records Safely</span>
    <h2 class="font-serif text-2xl text-gold mt-1">Verify &amp; Tag Financial Records Before Reset</h2>
    <p class="text-xs text-silver mt-1">Only records explicitly marked <strong class="text-amber-300">Demo Financial</strong> (<code>is_demo = 1</code>) are deleted by <strong>Reset Demo Financial Data</strong>. If you have any test orders or test expenses currently marked <em>Live</em>, mark them as Demo here first so genuine customer records stay completely safe.</p>
  </div>

  <div class="grid gap-6 lg:grid-cols-2">
    <!-- Orders Identification Table -->
    <div class="min-w-0 space-y-3">
      <h3 class="font-serif text-lg text-champagne">Orders (<?= count($ordersList) ?> shown)</h3>
      <div class="overflow-x-auto rounded-xl border border-white/10 bg-obsidian/50">
        <table class="w-full min-w-[500px] text-left text-xs">
          <thead class="border-b border-white/10 bg-obsidian/80 text-[10px] uppercase text-silver">
            <tr><th class="p-3">Order #</th><th class="p-3">Customer</th><th class="p-3 text-right">Total</th><th class="p-3">Classification</th><th class="p-3 text-right">Tag</th></tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <?php if (empty($ordersList)): ?>
              <tr><td colspan="5" class="p-4 text-center text-silver/70">No orders in database.</td></tr>
            <?php else: foreach ($ordersList as $ord): $isDemo = ((int) $ord['is_demo']) === 1; ?>
              <tr class="hover:bg-white/5">
                <td class="p-3 font-semibold text-gold whitespace-nowrap"><a href="<?= e(url('/admin/orders/' . (int) $ord['id'])) ?>" class="hover:underline"><?= e($ord['order_number']) ?></a></td>
                <td class="p-3 text-silver"><?= e($ord['customer_name']) ?></td>
                <td class="p-3 text-right tabular-nums whitespace-nowrap text-champagne"><?= e(money($ord['grand_total'], $ord['currency_code'])) ?></td>
                <td class="p-3 whitespace-nowrap">
                  <span class="wb-badge <?= $isDemo ? 'bg-amber-950 text-amber-300 border border-amber-500/30' : 'bg-emerald-950 text-emerald-300 border border-emerald-500/30' ?>">
                    <?= $isDemo ? 'Demo Financial' : 'Live Customer' ?>
                  </span>
                </td>
                <td class="p-3 text-right whitespace-nowrap">
                  <form action="<?= e(url('/admin/settings/data-management/toggle-flag')) ?>" method="post" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entity_type" value="order">
                    <input type="hidden" name="record_id" value="<?= (int) $ord['id'] ?>">
                    <button type="submit" class="wb-btn-ghost py-1 px-2 text-[10px]">
                      <?= $isDemo ? 'Mark Live' : 'Mark Demo' ?>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Expenses Identification Table -->
    <div class="min-w-0 space-y-3">
      <h3 class="font-serif text-lg text-champagne">Accounting Expenses (<?= count($expensesList) ?> shown)</h3>
      <div class="overflow-x-auto rounded-xl border border-white/10 bg-obsidian/50">
        <table class="w-full min-w-[500px] text-left text-xs">
          <thead class="border-b border-white/10 bg-obsidian/80 text-[10px] uppercase text-silver">
            <tr><th class="p-3">Expense</th><th class="p-3 text-right">Amount</th><th class="p-3">Classification</th><th class="p-3 text-right">Tag</th></tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <?php if (empty($expensesList)): ?>
              <tr><td colspan="4" class="p-4 text-center text-silver/70">No expenses in database.</td></tr>
            <?php else: foreach ($expensesList as $exp): $isDemo = ((int) $exp['is_demo']) === 1; ?>
              <tr class="hover:bg-white/5">
                <td class="p-3 text-champagne">
                  <p class="font-medium"><?= e($exp['title']) ?></p>
                  <p class="text-[10px] text-silver/70"><?= e($exp['category_name'] ?: 'General') ?> · <?= e($exp['expense_date']) ?></p>
                </td>
                <td class="p-3 text-right tabular-nums whitespace-nowrap text-champagne"><?= e(money($exp['amount'], $exp['currency_code'])) ?></td>
                <td class="p-3 whitespace-nowrap">
                  <span class="wb-badge <?= $isDemo ? 'bg-amber-950 text-amber-300 border border-amber-500/30' : 'bg-emerald-950 text-emerald-300 border border-emerald-500/30' ?>">
                    <?= $isDemo ? 'Demo Expense' : 'Live Expense' ?>
                  </span>
                </td>
                <td class="p-3 text-right whitespace-nowrap">
                  <form action="<?= e(url('/admin/settings/data-management/toggle-flag')) ?>" method="post" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entity_type" value="expense">
                    <input type="hidden" name="record_id" value="<?= (int) $exp['id'] ?>">
                    <button type="submit" class="wb-btn-ghost py-1 px-2 text-[10px]">
                      <?= $isDemo ? 'Mark Live' : 'Mark Demo' ?>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Strict Typed-Phrase Confirmation Modal for Reset Demo Financial Data -->
<div id="wb-reset-financial-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-md">
  <div class="w-full max-w-lg rounded-2xl border border-red-500/45 bg-graphite p-6 shadow-luxury space-y-4 text-xs">
    <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-3">
      <div>
        <span class="wb-label text-red-300">Mandatory Safeguard</span>
        <h3 class="font-serif text-2xl text-champagne mt-0.5">Confirm Demo Financial Data Reset</h3>
      </div>
      <button type="button" data-close-reset-modal aria-label="Close Confirmation" class="rounded-lg p-1.5 text-silver hover:text-gold"><?= icon('close', 'w-5 h-5') ?></button>
    </div>

    <div class="rounded-xl border border-red-500/25 bg-obsidian/80 p-4 space-y-2 text-silver">
      <p class="font-semibold text-red-200">This action will permanently clear:</p>
      <ul class="list-disc pl-4 space-y-1">
        <li><strong><?= (int) $fs['demo_orders'] ?></strong> Demo Orders, <strong><?= (int) $fs['demo_order_items'] ?></strong> line items &amp; sales history</li>
        <li><strong><?= (int) $fs['demo_payments'] ?></strong> Demo Payments, proofs &amp; outstanding balances</li>
        <li><strong><?= (int) $fs['demo_refunds'] ?></strong> Demo Refunds &amp; demo financial dashboard stats</li>
        <li><strong><?= (int) $fs['demo_expenses'] ?></strong> Demo Expenses &amp; P&amp;L entries</li>
      </ul>
      <p class="pt-2 border-t border-white/10 text-emerald-300">A complete SQL backup will be saved automatically in <code>storage/backups/</code> before deletion. All <?= (int) $fs['preserved_products'] ?> products, categories, banners, bank accounts, and <?= (int) $fs['live_orders'] ?> real customer order(s) remain 100% untouched.</p>
    </div>

    <form action="<?= e(url('/admin/settings/financial/reset')) ?>" method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label for="reset-confirm-phrase" class="block text-silver mb-1.5">Type <strong class="text-gold select-all">RESET FINANCIAL DATA</strong> below to authorize:</label>
        <input id="reset-confirm-phrase" type="text" name="confirm_phrase" required autocomplete="off" placeholder="RESET FINANCIAL DATA" class="wb-input text-xs font-mono tracking-wider">
      </div>
      <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
        <button type="button" data-close-reset-modal class="wb-btn-ghost text-xs">Cancel</button>
        <button id="btn-confirm-reset-financial" type="submit" disabled class="inline-flex items-center gap-2 rounded-lg border border-red-500/60 bg-red-800 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed transition">
          Confirm &amp; Backup + Reset Now
        </button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  const modal = document.getElementById('wb-reset-financial-modal');
  const openBtn = document.getElementById('btn-open-reset-financial-modal');
  const phraseInput = document.getElementById('reset-confirm-phrase');
  const submitBtn = document.getElementById('btn-confirm-reset-financial');
  if (!modal || !openBtn) return;

  const close = () => modal.classList.add('hidden');
  openBtn.addEventListener('click', () => {
    modal.classList.remove('hidden');
    if (phraseInput) {
      phraseInput.value = '';
      if (submitBtn) submitBtn.disabled = true;
      setTimeout(() => phraseInput.focus(), 40);
    }
  });
  modal.querySelectorAll('[data-close-reset-modal]').forEach((b) => b.addEventListener('click', close));
  modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });

  if (phraseInput && submitBtn) {
    phraseInput.addEventListener('input', () => {
      submitBtn.disabled = phraseInput.value.trim() !== 'RESET FINANCIAL DATA';
    });
  }
})();
</script>


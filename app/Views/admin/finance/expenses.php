<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div><span class="wb-label">Operating Cost Ledger</span><h1 class="wb-heading text-3xl font-semibold">Expense Management</h1></div>
  <a href="<?= e(url('/admin/finance/expenses/export/csv?start=' . urlencode($filters['start']) . '&end=' . urlencode($filters['end']))) ?>" class="wb-btn-secondary text-xs">Export CSV</a>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <div class="lg:col-span-4 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Record Expense</h2>
    <form action="<?= e(url('/admin/finance/expenses/store')) ?>" method="post" enctype="multipart/form-data" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div><label class="block text-silver mb-1">Expense Title *</label><input type="text" name="title" required placeholder="e.g. Instagram November Boost" class="wb-input text-xs"></div>
      <div>
        <label class="block text-silver mb-1">Category *</label>
        <select name="expense_category_id" required class="wb-select text-xs">
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?><?= $c['is_cogs_excluded'] ? ' (Excluded from OpEx vs COGS)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">Amount *</label><input type="number" step="0.01" name="amount" required class="wb-input text-xs"></div>
        <div>
          <label class="block text-silver mb-1">Currency</label>
          <select name="currency_code" class="wb-select text-xs">
            <?php foreach ($currencies as $cur): ?><option value="<?= e($cur['currency_code']) ?>"><?= e($cur['currency_code']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">Date *</label><input type="date" name="expense_date" value="<?= e(gmdate('Y-m-d')) ?>" required class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Method</label><input type="text" name="payment_method" value="Bank Transfer" class="wb-input text-xs"></div>
      </div>
      <div>
        <label class="block text-silver mb-1">Linked Marketing Campaign (Optional)</label>
        <select name="marketing_campaign_id" class="wb-select text-xs">
          <option value="">None</option>
          <?php foreach ($campaigns as $mc): ?><option value="<?= (int) $mc['id'] ?>"><?= e($mc['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label class="block text-silver mb-1">Vendor / Notes</label><input type="text" name="vendor_name" placeholder="Vendor name" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Receipt Upload (Protected)</label><input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="text-[11px] text-silver w-full"></div>
      <button type="submit" class="wb-btn-primary w-full text-xs">Save Expense Record</button>
    </form>
  </div>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <form method="get" class="p-4 border-b border-white/10 flex flex-wrap gap-2 items-center">
      <input type="date" name="start" value="<?= e($filters['start']) ?>" class="wb-input w-auto text-xs">
      <input type="date" name="end" value="<?= e($filters['end']) ?>" class="wb-input w-auto text-xs">
      <button class="wb-btn-ghost text-xs">Filter Dates</button>
    </form>
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3">Date</th><th class="p-3">Title</th><th class="p-3">Category</th><th class="p-3 text-right">Amount</th><th class="p-3 text-right">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($expenses as $e): ?>
          <tr>
            <td class="p-3 text-silver"><?= e($e['expense_date']) ?></td>
            <td class="p-3 font-medium text-champagne"><?= e($e['title']) ?><?php if ($e['campaign_name']): ?><span class="block text-[10px] text-gold">Campaign: <?= e($e['campaign_name']) ?></span><?php endif; ?></td>
            <td class="p-3 text-silver"><?= e($e['category_name']) ?><?php if ($e['is_cogs_excluded']): ?><span class="block text-[10px] text-amber-300">COGS-Safe Excluded</span><?php endif; ?></td>
            <td class="p-3 text-right tabular-nums font-semibold text-red-300"><?= e(money($e['amount'], $e['currency_code'])) ?></td>
            <td class="p-3 text-right whitespace-nowrap space-x-1">
              <?php if ($e['receipt_path']): ?><a href="<?= e(url('/admin/finance/expenses/receipt/' . $e['id'])) ?>" target="_blank" class="wb-btn-ghost py-1 px-2 text-[10px]">Receipt</a><?php endif; ?>
              <form action="<?= e(url('/admin/finance/expenses/delete/' . $e['id'])) ?>" method="post" class="inline" data-confirm="Delete expense?"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px] text-red-300">Delete</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


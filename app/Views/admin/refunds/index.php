<div class="mb-6">
  <span class="wb-label">Returns &amp; Reversals</span>
  <h1 class="wb-heading text-3xl font-semibold">Refunds Management</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <div class="lg:col-span-4 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Record Verified Refund</h2>
    <form action="<?= e(url('/admin/refunds/store')) ?>" method="post" data-confirm="Record this refund and update P&L?" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div>
        <label class="block text-silver mb-1">Paid Order *</label>
        <select name="order_id" required class="wb-select text-xs">
          <?php foreach ($eligibleOrders as $eo): ?>
            <option value="<?= (int) $eo['id'] ?>"><?= e($eo['order_number']) ?> — <?= e($eo['customer_name']) ?> (Paid: <?= e(money($eo['amount_paid'], $eo['currency_code'])) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label class="block text-silver mb-1">Refund Amount *</label><input type="number" step="0.01" name="refund_amount" required class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Bank Reversal Reference</label><input type="text" name="reference_code" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Reason *</label><textarea name="reason" rows="2" required class="wb-input text-xs"></textarea></div>
      <label class="flex items-center gap-2"><input type="checkbox" name="restock_items" value="1" checked> Restock returned items into inventory (reverses COGS in P&amp;L)</label>
      <button type="submit" class="wb-btn-primary w-full text-xs">Process Refund</button>
    </form>
  </div>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3.5">Date</th><th class="p-3.5">Order</th><th class="p-3.5">Customer</th><th class="p-3.5 text-right">Amount</th><th class="p-3.5">Restocked</th><th class="p-3.5">Reason</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($refunds as $r): ?>
          <tr>
            <td class="p-3.5 text-silver"><?= e(substr($r['refunded_at'], 0, 10)) ?></td>
            <td class="p-3.5 font-semibold text-gold"><a href="<?= e(url('/admin/orders/' . $r['order_id'])) ?>"><?= e($r['order_number']) ?></a></td>
            <td class="p-3.5"><?= e($r['customer_name']) ?></td>
            <td class="p-3.5 text-right tabular-nums text-red-300">-<?= e(money($r['refund_amount'], $r['currency_code'])) ?></td>
            <td class="p-3.5"><?= $r['restock_items'] ? 'Yes' : 'No' ?></td>
            <td class="p-3.5 text-silver"><?= e($r['reason']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


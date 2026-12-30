<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div><span class="wb-label">Advance Payment Ledger</span><h1 class="wb-heading text-3xl font-semibold">All Payment Transactions</h1></div>
  <a href="<?= e(url('/admin/payments/verification')) ?>" class="wb-btn-primary text-xs">Open Verification Queue &rarr;</a>
</div>

<div class="wb-card overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
      <tr><th class="p-3.5">Order #</th><th class="p-3.5">Customer</th><th class="p-3.5">Bank</th><th class="p-3.5">Reference</th><th class="p-3.5 text-right">Payable</th><th class="p-3.5 text-right">Verified Recv</th><th class="p-3.5">Status</th><th class="p-3.5">Verified By</th></tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($payments as $p): ?>
        <tr class="hover:bg-white/5">
          <td class="p-3.5 font-semibold text-gold"><a href="<?= e(url('/admin/orders/' . $p['order_id'])) ?>"><?= e($p['order_number']) ?></a></td>
          <td class="p-3.5"><?= e($p['customer_name']) ?></td>
          <td class="p-3.5 text-silver"><?= e($p['bank_name'] ?: '—') ?></td>
          <td class="p-3.5 font-mono text-champagne"><?= e($p['transaction_reference'] ?: 'Awaiting') ?></td>
          <td class="p-3.5 text-right tabular-nums"><?= e(money($p['amount_payable'], $p['currency_code'])) ?></td>
          <td class="p-3.5 text-right tabular-nums text-emerald-400 font-semibold"><?= e(money($p['amount_received'], $p['currency_code'])) ?></td>
          <td class="p-3.5"><span class="wb-badge bg-white/10"><?= e(ucwords(str_replace('_', ' ', $p['verification_status']))) ?></span></td>
          <td class="p-3.5 text-silver"><?= e($p['verified_by_name'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


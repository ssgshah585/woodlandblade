<div class="mb-6">
  <span class="wb-label">Manual Bank Transfer Control</span>
  <h1 class="wb-heading text-3xl font-semibold">Payment Proof Verification Queue</h1>
  <p class="text-xs text-silver mt-1">Never verify a transfer until funds are independently confirmed in your bank statement.</p>
</div>

<?php if (empty($queue)): ?>
  <div class="wb-card p-10 text-center text-sm text-emerald-300">All submitted bank transfers have been reviewed!</div>
<?php else: ?>
  <div class="space-y-4">
    <?php foreach ($queue as $q): ?>
      <div class="wb-card p-6 border-gold/25">
        <div class="flex flex-wrap justify-between gap-4 border-b border-white/10 pb-4 mb-4">
          <div>
            <a href="<?= e(url('/admin/orders/' . $q['order_id'])) ?>" class="font-serif text-2xl text-gold hover:underline"><?= e($q['order_number']) ?></a>
            <p class="text-xs text-silver"><?= e($q['customer_name']) ?> (<?= e($q['guest_email']) ?>) · Placed <?= e(format_dt($q['placed_at'])) ?></p>
          </div>
          <div class="text-right text-xs">
            <span class="wb-badge bg-amber-950/80 text-amber-200 border border-amber-500/40"><?= e(ucwords(str_replace('_', ' ', $q['verification_status']))) ?></span>
            <p class="mt-1">Order Total: <strong class="text-champagne"><?= e(money($q['grand_total'], $q['currency_code'])) ?></strong> · Required Advance: <strong class="text-gold"><?= e(money($q['required_advance_amount'], $q['currency_code'])) ?></strong></p>
          </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-12 items-end">
          <div class="lg:col-span-5 text-xs space-y-1">
            <p><span class="text-silver">Receiving Bank:</span> <?= e($q['bank_name'] ?: 'N/A') ?> (<?= e($q['account_number'] ?: '') ?>)</p>
            <p><span class="text-silver">Submitted Reference:</span> <strong class="text-gold"><?= e($q['transaction_reference'] ?: 'Not yet submitted') ?></strong></p>
            <p><span class="text-silver">Sender Name:</span> <?= e($q['sender_name'] ?: '—') ?> · Date: <?= e($q['payment_date'] ?: '—') ?></p>
            <?php if (!empty($q['proofs'])): ?>
              <div class="pt-2 flex flex-wrap gap-2">
                <?php foreach ($q['proofs'] as $pf): ?>
                  <a href="<?= e(url('/admin/payment-proofs/' . $pf['id'])) ?>" target="_blank" class="wb-btn-ghost py-1 px-2.5 text-[11px]">Inspect Uploaded Proof &nearr;</a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <form action="<?= e(url('/admin/payments/' . $q['id'] . '/verify')) ?>" method="post" class="lg:col-span-4 flex flex-col sm:flex-row gap-2">
            <?= csrf_field() ?>
            <input type="number" step="0.01" name="amount_received" value="<?= e($q['required_advance_amount']) ?>" required class="wb-input text-xs" placeholder="Confirmed Amt">
            <button type="submit" class="wb-btn-primary text-xs shrink-0">Verify Funds Received</button>
          </form>

          <form action="<?= e(url('/admin/payments/' . $q['id'] . '/reject')) ?>" method="post" class="lg:col-span-3 flex gap-2">
            <?= csrf_field() ?>
            <input type="text" name="reason" required placeholder="Rejection reason" class="wb-input text-xs">
            <button type="submit" class="wb-btn-ghost text-xs text-red-300 border-red-500/30 shrink-0">Reject</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>


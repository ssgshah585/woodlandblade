<?php
$cur = $order['currency_code'] ?? 'USD';
$payment = $order['payments'][0] ?? null;
$bank = null;
if ($payment && !empty($payment['bank_name'])) {
    $bank = $payment;
} elseif (!empty($banks[0])) {
    $bank = $banks[0];
}
$isPaidOrSubmitted = in_array($order['payment_status'], ['fully_paid', 'payment_verified', 'partially_paid'], true);
?>
<section class="py-14">
  <div class="wb-container max-w-5xl">
    <div class="wb-card p-8 border-gold/35">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-white/10 pb-6">
        <div>
          <span class="wb-label">Order Reserved · Advance Bank Transfer</span>
          <h1 class="wb-heading mt-1 text-3xl sm:text-4xl font-semibold">Order <?= e($order['order_number']) ?></h1>
          <p class="mt-1 text-xs text-silver">Placed <?= e(format_dt($order['placed_at'])) ?> · Save your secure tracking link to check status anytime.</p>
        </div>
        <div class="text-left md:text-right">
          <span class="wb-badge <?= $isPaidOrSubmitted ? 'bg-emerald-900/60 text-emerald-300 border border-emerald-500/30' : 'bg-amber-950/80 text-amber-200 border border-amber-500/40' ?> text-xs">
            Payment Status: <?= e(ucwords(str_replace('_', ' ', $order['payment_status']))) ?>
          </span>
          <p class="mt-2 text-xs text-silver">Order Status: <strong class="text-champagne"><?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?></strong></p>
        </div>
      </div>

      <div class="mt-6 grid gap-8 lg:grid-cols-12">
        <!-- Bank Instructions -->
        <div class="lg:col-span-6 space-y-5">
          <div class="rounded-xl border border-gold/30 bg-forest-dark/40 p-5">
            <p class="wb-label">Step 1 · Transfer Required Advance</p>
            <div class="mt-3 flex items-baseline justify-between">
              <span class="text-xs text-silver">Amount Required Now</span>
              <span class="text-2xl font-bold text-gold tabular-nums"><?= e(money($order['required_advance_amount'], $cur)) ?></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between text-xs">
              <span class="text-silver">Total Order Value</span>
              <span class="text-champagne tabular-nums"><?= e(money($order['grand_total'], $cur)) ?></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between text-xs">
              <span class="text-silver">Paid Verified / Balance Due</span>
              <span class="text-champagne tabular-nums"><?= e(money($order['amount_paid'], $cur)) ?> / <?= e(money($order['balance_due'], $cur)) ?></span>
            </div>
          </div>

          <?php if ($bank): ?>
          <div class="rounded-xl border border-white/15 bg-obsidian/80 p-5 text-xs space-y-2">
            <div class="flex items-center justify-between mb-2">
              <h2 class="font-serif text-xl text-gold">Receiving Bank Account</h2>
              <?php if (!empty($bank['is_demo'])): ?><span class="rounded border border-amber-500/40 px-2 py-0.5 text-[10px] text-amber-300">Demo Banking Data</span><?php endif; ?>
            </div>
            <p><span class="text-silver">Bank Name:</span> <strong class="text-champagne"><?= e($bank['bank_name']) ?></strong></p>
            <p><span class="text-silver">Account Holder:</span> <strong class="text-champagne"><?= e($bank['account_holder_name']) ?></strong></p>
            <p><span class="text-silver">Account Number:</span> <strong class="text-gold select-all"><?= e($bank['account_number']) ?></strong></p>
            <?php if (!empty($bank['iban'])): ?><p><span class="text-silver">IBAN:</span> <strong class="text-champagne select-all"><?= e($bank['iban']) ?></strong></p><?php endif; ?>
            <?php if (!empty($bank['swift_bic'])): ?><p><span class="text-silver">SWIFT / BIC:</span> <strong class="text-champagne select-all"><?= e($bank['swift_bic']) ?></strong></p><?php endif; ?>
            <?php if (!empty($bank['branch_name'])): ?><p><span class="text-silver">Branch:</span> <?= e($bank['branch_name']) ?></p><?php endif; ?>
            <p class="pt-2 border-t border-white/10 text-gold">Include Reference: <strong><?= e($order['order_number']) ?></strong></p>
            <?php if (!empty($bank['instructions'])): ?>
              <p class="text-silver/80 leading-relaxed"><?= e($bank['instructions']) ?></p>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Submit Proof Form -->
        <div class="lg:col-span-6">
          <div class="rounded-xl border border-gold/25 bg-obsidian/80 p-6">
            <p class="wb-label">Step 2 · Submit Transfer Proof</p>
            <h2 class="font-serif text-2xl text-champagne mt-1">Confirm Your Wire / Deposit</h2>
            <p class="mt-1.5 text-xs text-silver">Once transferred, enter your transaction reference and optionally upload your bank receipt (JPG, PNG, WEBP, or PDF). Our finance desk verifies funds before dispatch.</p>

            <?php if (!$isPaidOrSubmitted): ?>
            <form action="<?= e(url('/payment-proof')) ?>" method="post" enctype="multipart/form-data" class="mt-5 space-y-4">
              <?= csrf_field() ?>
              <input type="hidden" name="order_number" value="<?= e($order['order_number']) ?>">
              <input type="hidden" name="tracking_token" value="<?= e($order['tracking_token']) ?>">

              <div>
                <label class="block text-xs font-medium text-silver mb-1">Bank Account Used</label>
                <select name="bank_account_id" class="wb-select text-xs">
                  <?php foreach ($banks as $bk): ?>
                    <option value="<?= (int) $bk['id'] ?>" <?= ($payment['bank_account_id'] ?? 0) == $bk['id'] ? 'selected' : '' ?>><?= e($bk['bank_name']) ?> — <?= e($bk['account_number']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="grid gap-3 sm:grid-cols-2">
                <div>
                  <label class="block text-xs font-medium text-silver mb-1">Transaction Reference / UTR *</label>
                  <input type="text" name="transaction_reference" required value="<?= e($payment['transaction_reference'] ?? '') ?>" placeholder="e.g. TXN-984321" class="wb-input text-xs">
                </div>
                <div>
                  <label class="block text-xs font-medium text-silver mb-1">Transfer Date</label>
                  <input type="date" name="payment_date" value="<?= e($payment['payment_date'] ?? gmdate('Y-m-d')) ?>" class="wb-input text-xs">
                </div>
              </div>
              <div>
                <label class="block text-xs font-medium text-silver mb-1">Sender Account Name</label>
                <input type="text" name="sender_name" value="<?= e($payment['sender_name'] ?? $order['customer_name']) ?>" class="wb-input text-xs">
              </div>
              <div>
                <label class="block text-xs font-medium text-silver mb-1">Upload Receipt / Screenshot (Protected Storage)</label>
                <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-lg border border-white/15 bg-graphite px-3 py-2 text-xs text-silver">
              </div>
              <div>
                <label class="block text-xs font-medium text-silver mb-1">Notes</label>
                <textarea name="notes" rows="2" class="wb-input text-xs"></textarea>
              </div>
              <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Submit Reference for Verification</button>
            </form>
            <?php else: ?>
              <div class="mt-5 rounded-xl border border-emerald-500/30 bg-emerald-950/40 p-4 text-xs text-emerald-200">
                Advance payment for this order has been verified. Thank you!
              </div>
            <?php endif; ?>

            <div class="mt-5 border-t border-white/10 pt-4 text-xs flex flex-wrap justify-between gap-2">
              <a href="<?= e(url('/track-order?order=' . urlencode($order['order_number']) . '&token=' . urlencode($order['tracking_token']))) ?>" class="text-gold hover:underline">Open Live Order Tracking &rarr;</a>
              <span class="text-silver/60">Token: <?= e(substr($order['tracking_token'], 0, 12)) ?>...</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>


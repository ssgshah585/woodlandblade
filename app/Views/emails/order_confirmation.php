<p>Dear <?= e($order['customer_name']) ?>,</p>
<p>Thank you for your order with <strong>Woodland Blade</strong>. Your pieces have been reserved under order <strong><?= e($order['order_number']) ?></strong>.</p>
<p style="padding:14px;background:#10281E;border:1px solid #C4A46A;border-radius:8px;">
  <strong>Advance Payment Required:</strong> <?= e(money($order['required_advance_amount'], $order['currency_code'])) ?><br>
  <strong>Order Total:</strong> <?= e(money($order['grand_total'], $order['currency_code'])) ?>
</p>
<?php if (!empty($bank)): ?>
<p><strong>Bank Transfer Details:</strong><br>
Bank: <?= e($bank['bank_name']) ?><br>
Account Name: <?= e($bank['account_holder_name']) ?><br>
Account Number: <?= e($bank['account_number']) ?><br>
<?php if (!empty($bank['iban'])): ?>IBAN: <?= e($bank['iban']) ?><br><?php endif; ?>
<?php if (!empty($bank['swift_bic'])): ?>SWIFT/BIC: <?= e($bank['swift_bic']) ?><br><?php endif; ?>
Reference: <strong><?= e($order['order_number']) ?></strong></p>
<?php endif; ?>
<p>Submit your transaction reference or payment receipt securely here:<br>
<a href="<?= e(full_url('/track-order?order=' . urlencode($order['order_number']) . '&token=' . urlencode($order['tracking_token']))) ?>" style="color:#C4A46A;">Track Order &amp; Upload Payment Proof</a></p>


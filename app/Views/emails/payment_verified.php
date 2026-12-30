<p>Dear <?= e($order['customer_name']) ?>,</p>
<p>Your advance payment for order <strong><?= e($order['order_number']) ?></strong> has been verified by our finance desk.</p>
<p><strong>Amount Verified:</strong> <?= e(money($order['amount_paid'], $order['currency_code'])) ?><br>
<strong>Remaining Balance:</strong> <?= e(money($order['balance_due'], $order['currency_code'])) ?><br>
<strong>Current Order Status:</strong> <?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?></p>
<p>Track your order progress at:<br>
<a href="<?= e(full_url('/track-order?order=' . urlencode($order['order_number']) . '&token=' . urlencode($order['tracking_token']))) ?>" style="color:#C4A46A;">View Order Tracking</a></p>


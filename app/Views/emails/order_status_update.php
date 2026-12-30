<p>Dear <?= e($order['customer_name']) ?>,</p>
<p>Your Woodland Blade order <strong><?= e($order['order_number']) ?></strong> status has been updated to: <strong><?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?></strong>.</p>
<?php if (!empty($note)): ?><p>Note: <?= e($note) ?></p><?php endif; ?>
<?php if (!empty($shipment['tracking_number'])): ?>
<p><strong>Carrier:</strong> <?= e($shipment['carrier']) ?><br>
<strong>Tracking Number:</strong> <?= e($shipment['tracking_number']) ?></p>
<?php endif; ?>
<p><a href="<?= e(full_url('/track-order?order=' . urlencode($order['order_number']) . '&token=' . urlencode($order['tracking_token']))) ?>" style="color:#C4A46A;">View Full Order Status</a></p>


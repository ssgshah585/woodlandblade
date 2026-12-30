<p>A customer has submitted advance bank transfer proof for review.</p>
<p><strong>Order Number:</strong> <?= e($order['order_number']) ?><br>
<strong>Customer:</strong> <?= e($order['customer_name']) ?> (<?= e($order['guest_email']) ?>)<br>
<strong>Order Total:</strong> <?= e(money($order['grand_total'], $order['currency_code'])) ?><br>
<strong>Required Advance:</strong> <?= e(money($order['required_advance_amount'], $order['currency_code'])) ?></p>
<p>Please sign in to the Woodland Blade Admin Panel to independently verify receipt in your bank ledger before dispatching.</p>


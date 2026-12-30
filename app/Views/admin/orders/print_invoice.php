<?php $cur = $order['currency_code'] ?? 'USD'; ?>
<div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #C4A46A;padding-bottom:16px;">
  <div>
    <h1 style="margin:0;font-size:22px;letter-spacing:0.08em;">WOODLAND BLADE</h1>
    <p style="margin:4px 0 0;color:#555;font-size:12px;">Handcrafted Damascus Steel · woodlandblade.com</p>
  </div>
  <div style="text-align:right;">
    <h2 style="margin:0;font-size:18px;color:#183A2C;">COMMERCIAL INVOICE</h2>
    <p style="margin:4px 0 0;font-size:12px;">Order: <strong><?= e($order['order_number']) ?></strong><br>Date: <?= e(substr($order['placed_at'], 0, 10)) ?></p>
  </div>
</div>

<div style="display:flex;justify-content:space-between;margin-top:20px;font-size:12px;">
  <div>
    <strong>Bill / Ship To:</strong><br>
    <?= e($order['customer_name']) ?><br>
    <?= e($order['shipping_address']) ?><br>
    <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_postal_code']) ?><br>
    <?= e($order['shipping_country_name']) ?> · <?= e($order['customer_phone']) ?>
  </div>
  <div style="text-align:right;">
    <strong>Payment Status:</strong> <?= e(strtoupper(str_replace('_', ' ', $order['payment_status']))) ?><br>
    <strong>Order Status:</strong> <?= e(strtoupper(str_replace('_', ' ', $order['order_status']))) ?>
  </div>
</div>

<table>
  <thead>
    <tr><th>SKU</th><th>Description</th><th>Qty</th><th class="text-right">Unit Price</th><th class="text-right">Total</th></tr>
  </thead>
  <tbody>
    <?php foreach ($order['items'] as $it): ?>
      <tr>
        <td><?= e($it['sku_snapshot']) ?></td>
        <td>
          <div><?= e($it['product_name_snapshot']) ?><?= $it['variant_name_snapshot'] ? ' — ' . e($it['variant_name_snapshot']) : '' ?></div>
          <?php if (!empty($it['is_personalized'])): ?>
            <div style="font-size:11px;color:#8B6F38;margin-top:2px;">
              <strong>Custom Engraved (+<?= e(money($it['personalization_fee'] ?? 10.0, $cur)) ?>):</strong>
              <?= !empty($it['personalization_text']) ? '"' . e($it['personalization_text']) . '" (' . e($it['personalization_font'] ?? 'Cinzel Serif') . ' · ' . e($it['personalization_position'] ?? 'Blade Center') . ')' : '' ?>
              <?= !empty($it['personalization_logo']) ? ' [Logo Attached]' : '' ?>
            </div>
          <?php endif; ?>
        </td>
        <td><?= (int) $it['quantity'] ?></td>
        <td class="text-right"><?= e(money($it['unit_price_snapshot'], $cur)) ?></td>
        <td class="text-right"><?= e(money($it['line_total'], $cur)) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<div style="width:280px;margin-left:auto;margin-top:16px;font-size:12px;">
  <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Subtotal:</span><span><?= e(money($order['subtotal'], $cur)) ?></span></div>
  <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Discount:</span><span>-<?= e(money($order['discount_amount'], $cur)) ?></span></div>
  <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Shipping:</span><span><?= e(money($order['shipping_amount'], $cur)) ?></span></div>
  <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Tax:</span><span><?= e(money($order['tax_amount'], $cur)) ?></span></div>
  <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid #171A18;font-weight:bold;font-size:14px;"><span>Grand Total:</span><span><?= e(money($order['grand_total'], $cur)) ?></span></div>
  <div style="display:flex;justify-content:space-between;padding:4px 0;color:#183A2C;"><span>Verified Paid:</span><span><?= e(money($order['amount_paid'], $cur)) ?></span></div>
  <div style="display:flex;justify-content:space-between;padding:4px 0;font-weight:bold;"><span>Balance Due:</span><span><?= e(money($order['balance_due'], $cur)) ?></span></div>
</div>


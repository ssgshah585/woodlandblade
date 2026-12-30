<div style="display:flex;justify-content:space-between;border-bottom:2px solid #183A2C;padding-bottom:14px;">
  <div>
    <h1 style="margin:0;font-size:20px;">WOODLAND BLADE — PACKING SLIP</h1>
    <p style="margin:4px 0 0;font-size:12px;">Order: <strong><?= e($order['order_number']) ?></strong></p>
  </div>
  <div style="text-align:right;font-size:12px;">
    <strong>Recipient:</strong> <?= e($order['customer_name']) ?><br>
    <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?> <?= e($order['shipping_postal_code']) ?><br>
    <?= e($order['shipping_country_name']) ?> · <?= e($order['customer_phone']) ?>
  </div>
</div>

<table>
  <thead>
    <tr><th>SKU</th><th>Piece</th><th>Qty</th><th class="text-right">Weight</th><th>QC Inspected</th></tr>
  </thead>
  <tbody>
    <?php foreach ($order['items'] as $it): ?>
      <tr>
        <td><?= e($it['sku_snapshot']) ?></td>
        <td>
          <div><?= e($it['product_name_snapshot']) ?><?= $it['variant_name_snapshot'] ? ' (' . e($it['variant_name_snapshot']) . ')' : '' ?></div>
          <?php if (!empty($it['is_personalized'])): ?>
            <div style="font-size:11px;color:#8B6F38;font-weight:bold;margin-top:2px;">
              CUSTOM ENGRAVING REQUIRED:
              <?= !empty($it['personalization_text']) ? '"' . e($it['personalization_text']) . '" [' . e($it['personalization_font'] ?? 'Cinzel Serif') . ' / ' . e($it['personalization_position'] ?? 'Blade Center') . ']' : '' ?>
              <?= !empty($it['personalization_logo']) ? ' [Custom Logo File Attached]' : '' ?>
            </div>
          <?php endif; ?>
        </td>
        <td><?= (int) $it['quantity'] ?></td>
        <td class="text-right"><?= ((int) $it['weight_grams_snapshot'] * (int) $it['quantity']) ?> g</td>
        <td>[  ] Verified</td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php if (!empty($order['order_notes'])): ?>
  <p style="margin-top:16px;padding:10px;border:1px solid #ccc;font-size:12px;"><strong>Customer Notes:</strong> <?= e($order['order_notes']) ?></p>
<?php endif; ?>


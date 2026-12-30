<?php $cur = $req['quoted_currency_code'] ?? 'USD'; ?>
<p>Dear <?= e($req['customer_name']) ?>,</p>
<p>Our master bladesmith desk has reviewed your reference design for <strong><?= e($req['title']) ?></strong> (Request <strong><?= e($req['request_number']) ?></strong>) and prepared an official custom forging quotation.</p>
<p style="padding:14px;background:#10281E;border:1px solid #C4A46A;border-radius:8px;">
  <strong>Quantity:</strong> <?= (int) $req['quantity'] ?><br>
  <strong>Unit Price:</strong> <?= e(money($req['quoted_unit_price'], $cur)) ?><br>
  <strong>Shipping &amp; Tax:</strong> <?= e(money((float) $req['quoted_shipping_amount'] + (float) $req['quoted_tax_amount'], $cur)) ?><br>
  <strong>Total Quoted Value:</strong> <?= e(money($req['quoted_total'], $cur)) ?><br>
  <strong>Advance Due Upon Acceptance:</strong> <?= e(money($req['quoted_advance_amount'], $cur)) ?><br>
  <strong>Estimated Forging Lead Time:</strong> <?= e($req['quoted_lead_time'] ?: '3–4 weeks') ?>
</p>
<?php if (!empty($req['admin_quote_notes'])): ?>
<p><strong>Bladesmith Specifications &amp; Notes:</strong><br><?= nl2br(e($req['admin_quote_notes'])) ?></p>
<?php endif; ?>
<p>Review your custom quotation and click <strong>Accept &amp; Place Order</strong> securely here:<br>
<a href="<?= e(full_url('/custom-made/status/' . urlencode($req['access_token']))) ?>" style="color:#C4A46A;">Review Quotation &amp; Accept Order &rarr;</a></p>


<?php $cur = $order['currency_code'] ?? 'USD'; ?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Order Inspection</span>
    <h1 class="wb-heading text-3xl font-semibold"><?= e($order['order_number']) ?></h1>
    <p class="text-xs text-silver">Placed <?= e(format_dt($order['placed_at'])) ?> · Token protected access</p>
  </div>
  <div class="flex flex-wrap gap-2 text-xs">
    <a href="<?= e(url('/admin/orders/' . $order['id'] . '/invoice')) ?>" target="_blank" class="wb-btn-ghost"><?= icon('printer', 'w-4 h-4') ?> Print Invoice</a>
    <a href="<?= e(url('/admin/orders/' . $order['id'] . '/invoice.pdf')) ?>" class="wb-btn-ghost"><?= icon('download', 'w-4 h-4') ?> Invoice PDF</a>
    <a href="<?= e(url('/admin/orders/' . $order['id'] . '/packing-slip')) ?>" target="_blank" class="wb-btn-ghost">Packing Slip</a>
    <a href="<?= e(url('/admin/orders/' . $order['id'] . '/packing-slip.pdf')) ?>" class="wb-btn-ghost">Packing PDF</a>
    <?php if (!empty($canDelete)): ?>
      <button type="button" data-delete-order="<?= e(url('/admin/orders/' . $order['id'] . '/delete')) ?>" data-number="<?= e($order['order_number']) ?>">Delete Order</button>
    <?php endif; ?>
  </div>
</div>

<div class="grid gap-6 lg:grid-cols-12">
  <div class="lg:col-span-8 space-y-6">
    <!-- Line Items -->
    <div class="wb-card p-6 min-w-0">
      <h2 class="font-serif text-xl text-gold mb-4">Ordered Pieces (Cost &amp; Price Snapshots)</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs min-w-[520px]">
          <thead class="border-b border-white/10 text-silver uppercase text-[10px]">
            <tr><th class="py-2 pr-3">SKU</th><th class="py-2 pr-3">Item</th><th class="py-2 px-2 text-center">Qty</th><th class="py-2 px-2 text-right">Unit Price</th><th class="py-2 px-2 text-right">Unit Cost</th><th class="py-2 pl-2 text-right">Line Total</th></tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <?php foreach ($order['items'] as $it): ?>
              <tr>
                <td class="py-2.5 pr-3 text-silver whitespace-nowrap"><?= e($it['sku_snapshot']) ?></td>
                <td class="py-2.5 pr-3 font-medium text-champagne">
                  <div><?= e($it['product_name_snapshot']) ?><?= $it['variant_name_snapshot'] ? ' (' . e($it['variant_name_snapshot']) . ')' : '' ?></div>
                  <?php if (!empty($it['is_personalized'])): ?>
                    <div class="mt-1 inline-flex flex-wrap items-center gap-1.5 rounded bg-gold/15 border border-gold/40 px-2 py-0.5 text-[11px] text-gold font-medium">
                      <span>✨ Custom Engraving (+<?= e(money($it['personalization_fee'] ?? 10.00, $cur)) ?>):</span>
                      <?php if (!empty($it['personalization_text'])): ?>
                        <strong class="text-white italic">"<?= e($it['personalization_text']) ?>"</strong>
                        <span class="text-silver/90 text-[10px]">[Font: <?= e($it['personalization_font'] ?? 'Cinzel Serif') ?> | Pos: <?= e($it['personalization_position'] ?? 'Blade Center') ?>]</span>
                      <?php endif; ?>
                      <?php if (!empty($it['personalization_logo'])): ?>
                        <a href="<?= e(asset($it['personalization_logo'])) ?>" target="_blank" class="underline text-gold hover:text-white ml-1">
                          [View Uploaded Logo/Crest]
                        </a>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="py-2.5 px-2 text-center"><?= (int) $it['quantity'] ?></td>
                <td class="py-2.5 px-2 text-right tabular-nums whitespace-nowrap"><?= e(money($it['unit_price_snapshot'], $cur)) ?></td>
                <td class="py-2.5 px-2 text-right tabular-nums text-silver whitespace-nowrap"><?= e(money($it['unit_cost_snapshot'], $cur)) ?></td>
                <td class="py-2.5 pl-2 text-right tabular-nums font-semibold whitespace-nowrap"><?= e(money($it['line_total'], $cur)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mt-4 border-t border-white/10 pt-4 text-xs space-y-1 max-w-xs ml-auto">
        <div class="flex justify-between"><span class="text-silver">Subtotal:</span><span><?= e(money($order['subtotal'], $cur)) ?></span></div>
        <div class="flex justify-between"><span class="text-silver">Discount:</span><span>-<?= e(money($order['discount_amount'], $cur)) ?></span></div>
        <div class="flex justify-between"><span class="text-silver">Shipping Charged:</span><span><?= e(money($order['shipping_amount'], $cur)) ?></span></div>
        <div class="flex justify-between"><span class="text-silver">Tax:</span><span><?= e(money($order['tax_amount'], $cur)) ?></span></div>
        <div class="flex justify-between font-bold text-sm text-gold border-t border-white/10 pt-2"><span>Grand Total:</span><span><?= e(money($order['grand_total'], $cur)) ?></span></div>
        <div class="flex justify-between text-emerald-400"><span>Verified Paid:</span><span><?= e(money($order['amount_paid'], $cur)) ?></span></div>
        <div class="flex justify-between text-amber-300"><span>Balance Due:</span><span><?= e(money($order['balance_due'], $cur)) ?></span></div>
      </div>
    </div>

    <!-- Payments & Proofs -->
    <div class="wb-card p-6 space-y-4">
      <h2 class="font-serif text-xl text-gold">Advance Payment Records &amp; Proofs</h2>
      <?php foreach ($order['payments'] as $pay): ?>
        <div class="rounded-xl border border-white/15 bg-obsidian/70 p-4 text-xs space-y-3">
          <div class="flex flex-wrap justify-between gap-2">
            <div>
              <p class="font-semibold text-champagne"><?= e($pay['bank_name'] ?: 'Bank Transfer') ?> · Ref: <span class="text-gold"><?= e($pay['transaction_reference'] ?: 'Pending') ?></span></p>
              <p class="text-silver">Payable: <?= e(money($pay['amount_payable'], $cur)) ?> · Verified Received: <strong class="text-emerald-400"><?= e(money($pay['amount_received'], $cur)) ?></strong></p>
            </div>
            <span class="wb-badge bg-white/10"><?= e(ucwords(str_replace('_', ' ', $pay['verification_status']))) ?></span>
          </div>

          <?php if (!empty($order['proofs'])): ?>
            <div class="flex flex-wrap gap-2">
              <?php foreach ($order['proofs'] as $pf): if ((int) $pf['payment_id'] === (int) $pay['id']): ?>
                <a href="<?= e(url('/admin/payment-proofs/' . $pf['id'])) ?>" target="_blank" class="wb-btn-ghost py-1 px-2.5 text-[11px]">View Protected Proof (<?= e($pf['original_filename']) ?>)</a>
              <?php endif; endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (!in_array($pay['verification_status'], ['verified', 'refunded'], true)): ?>
          <div class="grid gap-3 sm:grid-cols-2 border-t border-white/10 pt-3">
            <form action="<?= e(url('/admin/payments/' . $pay['id'] . '/verify')) ?>" method="post" class="flex gap-2">
              <?= csrf_field() ?>
              <input type="number" step="0.01" name="amount_received" value="<?= e($order['balance_due'] > 0 ? $order['balance_due'] : $order['grand_total']) ?>" required class="wb-input text-xs w-28">
              <button type="submit" class="wb-btn-primary py-1.5 px-3 text-[11px]">Verify Receipt</button>
            </form>
            <form action="<?= e(url('/admin/payments/' . $pay['id'] . '/reject')) ?>" method="post" class="flex gap-2">
              <?= csrf_field() ?>
              <input type="text" name="reason" required placeholder="Rejection reason" class="wb-input text-xs">
              <button type="submit" class="wb-btn-ghost py-1.5 px-3 text-[11px] text-red-300">Reject</button>
            </form>
          </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Fulfillment, Tracking & Notes Sidebar -->
  <div class="lg:col-span-4 space-y-6">
    <div class="wb-card p-5 text-xs space-y-2">
      <h2 class="font-serif text-xl text-gold mb-2">Customer &amp; Shipping</h2>
      <p><strong>Name:</strong> <?= e($order['customer_name']) ?></p>
      <p><strong>Email:</strong> <?= e($order['guest_email']) ?></p>
      <p><strong>Phone:</strong> <?= e($order['customer_phone']) ?></p>
      <p><strong>Address:</strong> <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_postal_code']) ?>, <?= e($order['shipping_country_name']) ?></p>
      <?php if (!empty($order['attribution'])): ?>
        <p class="pt-2 text-gold"><strong>Campaign Source:</strong> <?= e($order['attribution']['campaign_name_snapshot']) ?> (<?= e($order['attribution']['platform']) ?> / /r/<?= e($order['attribution']['link_slug_snapshot']) ?>)</p>
      <?php endif; ?>
    </div>

    <div class="wb-card p-5 space-y-3 text-xs">
      <h2 class="font-serif text-xl text-gold">Update Fulfillment Status</h2>
      <form action="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" method="post" class="space-y-3">
        <?= csrf_field() ?>
        <select name="order_status" class="wb-select text-xs">
          <?php foreach (['new','awaiting_payment','payment_under_review','payment_confirmed','processing','packed','shipped','delivered','cancelled'] as $st): ?>
            <option value="<?= $st ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="note" placeholder="Status update note" class="wb-input text-xs">
        <button type="submit" class="wb-btn-secondary w-full text-xs">Update Order Status</button>
      </form>
    </div>

    <div class="wb-card p-5 space-y-3 text-xs">
      <h2 class="font-serif text-xl text-gold">Add Shipment &amp; Carrier Cost</h2>
      <form action="<?= e(url('/admin/orders/' . $order['id'] . '/shipment')) ?>" method="post" class="space-y-2.5">
        <?= csrf_field() ?>
        <input type="text" name="carrier" value="DHL Express Priority" required placeholder="Carrier Name" class="wb-input text-xs">
        <input type="text" name="tracking_number" required placeholder="Tracking Number" class="wb-input text-xs">
        <input type="url" name="tracking_url" placeholder="Carrier Tracking URL (Optional)" class="wb-input text-xs">
        <input type="number" step="0.01" name="shipping_cost_actual" value="<?= e($order['shipping_cost_actual']) ?>" placeholder="Actual Carrier Cost Borne (P&L)" class="wb-input text-xs">
        <button type="submit" class="wb-btn-primary w-full text-xs">Dispatch &amp; Save Tracking</button>
      </form>
    </div>

    <div class="wb-card p-5 space-y-3 text-xs">
      <h2 class="font-serif text-xl text-gold">Admin Internal Notes</h2>
      <form action="<?= e(url('/admin/orders/' . $order['id'] . '/notes')) ?>" method="post" class="space-y-2.5">
        <?= csrf_field() ?>
        <textarea name="admin_notes" rows="3" class="wb-input text-xs"><?= e($order['admin_notes'] ?? '') ?></textarea>
        <button type="submit" class="wb-btn-ghost w-full text-xs">Save Notes</button>
      </form>
    </div>
  </div>
</div>


<?php if (!empty($canDelete)) require __DIR__ . '/delete_dialog.php'; ?>

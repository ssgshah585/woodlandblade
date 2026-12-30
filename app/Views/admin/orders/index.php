<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div><span class="wb-label">Fulfillment &amp; Receivables</span><h1 class="wb-heading text-3xl font-semibold">Orders Management</h1></div>
  <a href="<?= e(url('/admin/orders/export/csv')) ?>" class="wb-btn-secondary text-xs"><?= icon('download', 'w-4 h-4') ?> Export CSV</a>
</div>

<form method="get" class="wb-card p-4 mb-6 flex flex-wrap gap-3 items-end">
  <div class="flex-1 min-w-[180px]"><label class="block text-[10px] uppercase text-silver mb-1">Search Order / Customer</label><input type="text" name="q" value="<?= e($filters['q']) ?>" class="wb-input text-xs"></div>
  <div>
    <label class="block text-[10px] uppercase text-silver mb-1">Payment Status</label>
    <select name="payment_status" class="wb-select text-xs">
      <option value="">All</option>
      <?php foreach (['awaiting_payment','payment_proof_submitted','verification_pending','partially_paid','payment_verified','payment_rejected','fully_paid','refunded'] as $ps): ?>
        <option value="<?= $ps ?>" <?= $filters['payment_status'] === $ps ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $ps))) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="block text-[10px] uppercase text-silver mb-1">Order Status</label>
    <select name="order_status" class="wb-select text-xs">
      <option value="">All</option>
      <?php foreach (['new','awaiting_payment','payment_under_review','payment_confirmed','processing','packed','shipped','delivered','cancelled','refunded'] as $os): ?>
        <option value="<?= $os ?>" <?= $filters['order_status'] === $os ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $os))) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div><label class="block text-[10px] uppercase text-silver mb-1">From</label><input type="date" name="start" value="<?= e($filters['start']) ?>" class="wb-input text-xs"></div>
  <div><label class="block text-[10px] uppercase text-silver mb-1">To</label><input type="date" name="end" value="<?= e($filters['end']) ?>" class="wb-input text-xs"></div>
  <button type="submit" class="wb-btn-primary text-xs py-2.5">Filter</button>
</form>

<div class="wb-card overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
      <tr><th class="p-3.5">Order #</th><th class="p-3.5">Customer</th><th class="p-3.5">Destination</th><th class="p-3.5 text-right">Total</th><th class="p-3.5 text-right">Paid</th><th class="p-3.5">Payment</th><th class="p-3.5">Fulfillment</th><th class="p-3.5">Campaign</th><th class="p-3.5 text-right">Action</th></tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($orders as $o): ?>
        <tr class="hover:bg-white/5">
          <td class="p-3.5 font-semibold text-gold"><a href="<?= e(url('/admin/orders/' . $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
          <td class="p-3.5"><span class="text-champagne block"><?= e($o['customer_name']) ?></span><span class="text-[11px] text-silver"><?= e($o['guest_email']) ?></span></td>
          <td class="p-3.5 text-silver"><?= e($o['shipping_city']) ?>, <?= e($o['shipping_country']) ?></td>
          <td class="p-3.5 text-right tabular-nums"><?= e(money($o['grand_total'], $o['currency_code'])) ?></td>
          <td class="p-3.5 text-right tabular-nums text-emerald-400"><?= e(money($o['amount_paid'], $o['currency_code'])) ?></td>
          <td class="p-3.5"><span class="wb-badge bg-white/10"><?= e(ucwords(str_replace('_', ' ', $o['payment_status']))) ?></span></td>
          <td class="p-3.5"><?= e(ucwords(str_replace('_', ' ', $o['order_status']))) ?></td>
          <td class="p-3.5 text-silver"><?= $o['attr_slug'] ? e($o['attr_platform'] . ' (' . $o['attr_slug'] . ')') : 'Direct' ?></td>
          <td class="p-3.5 text-right"><a href="<?= e(url('/admin/orders/' . $o['id'])) ?>" class="wb-btn-ghost py-1 px-2.5 text-[11px]">Inspect</a>
            <?php if (!empty($o['can_delete'])): ?>
              <button type="button" data-delete-order="<?= e(url('/admin/orders/' . $o['id'] . '/delete')) ?>" data-number="<?= e($o['order_number']) ?>">Delete Order</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


<?php if (!empty($canDelete)) require __DIR__ . '/delete_dialog.php'; ?>

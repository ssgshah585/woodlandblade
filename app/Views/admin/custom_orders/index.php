<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div>
    <span class="wb-label">Bespoke Commissions</span>
    <h1 class="wb-heading text-3xl font-semibold">Custom Made Orders &amp; Quotations</h1>
    <p class="text-xs text-silver mt-1">Inspect customer-attached blade pictures, issue custom forging quotations, and track converted orders.</p>
  </div>
  <div class="flex flex-wrap gap-2 text-xs">
    <?php foreach (['' => 'All', 'pending_review' => 'Pending Review (' . (int) $pendingCount . ')', 'quoted' => 'Quoted', 'accepted' => 'Accepted / Orders', 'declined' => 'Declined'] as $stVal => $stLbl): ?>
      <a href="<?= e(url('/admin/custom-orders' . ($stVal !== '' ? '?status=' . urlencode($stVal) : ''))) ?>" class="rounded-lg border px-3 py-1.5 <?= ($statusFilter ?? '') === $stVal ? 'border-gold bg-forest/60 text-gold font-semibold' : 'border-white/15 text-silver hover:border-gold/40' ?>">
        <?= e($stLbl) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="wb-card p-6">
  <?php if (empty($requests)): ?>
    <p class="text-xs text-silver">No custom commission requests matched the current filter.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="border-b border-white/10 text-[10px] uppercase tracking-wider text-gold">
          <tr>
            <th class="py-2.5 pr-3">Picture</th>
            <th class="py-2.5 pr-3">Request / Piece</th>
            <th class="py-2.5 pr-3">Customer</th>
            <th class="py-2.5 pr-3">Qty</th>
            <th class="py-2.5 pr-3">Quoted Total</th>
            <th class="py-2.5 pr-3">Status</th>
            <th class="py-2.5 text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/10">
          <?php foreach ($requests as $r): ?>
            <tr>
              <td class="py-3 pr-3">
                <img src="<?= e(asset($r['reference_image_path'])) ?>" alt="" class="h-12 w-16 rounded-lg object-cover border border-white/15 bg-obsidian">
              </td>
              <td class="py-3 pr-3">
                <p class="font-semibold text-champagne"><?= e($r['title']) ?></p>
                <p class="text-[11px] text-silver"><?= e($r['request_number']) ?> · <?= e($r['blade_category']) ?></p>
              </td>
              <td class="py-3 pr-3">
                <p class="text-champagne"><?= e($r['customer_name']) ?></p>
                <p class="text-[11px] text-silver"><?= e($r['email']) ?> · <?= e($r['shipping_country']) ?></p>
              </td>
              <td class="py-3 pr-3 tabular-nums"><?= (int) $r['quantity'] ?></td>
              <td class="py-3 pr-3 tabular-nums font-semibold text-gold">
                <?= !empty($r['quoted_total']) ? e(money($r['quoted_total'], $r['quoted_currency_code'])) : '<span class="text-silver/60">Unquoted</span>' ?>
              </td>
              <td class="py-3 pr-3">
                <span class="wb-badge bg-white/10"><?= e(ucwords(str_replace('_', ' ', $r['status']))) ?></span>
                <?php if (!empty($r['order_number'])): ?>
                  <p class="mt-1 text-[10px] text-emerald-300"><?= e($r['order_number']) ?></p>
                <?php endif; ?>
              </td>
              <td class="py-3 text-right">
                <a href="<?= e(url('/admin/custom-orders/' . (int) $r['id'])) ?>" class="wb-btn-secondary py-1.5 px-3 text-[11px]">
                  <?= $r['status'] === 'pending_review' ? 'Inspect & Quote' : 'View Details' ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>


<?php
$cur = $req['quoted_currency_code'] ?? 'USD';
$qty = max(1, (int) $req['quantity']);
$unitPriceVal = $req['quoted_unit_price'] !== null ? (string) $req['quoted_unit_price'] : '';
$costEstVal = (string) ($req['quoted_cost_estimate'] ?? '0');
$shipVal = (string) ($req['quoted_shipping_amount'] ?? '25.00');
$taxVal = (string) ($req['quoted_tax_amount'] ?? '0.00');
$payModeVal = $req['quoted_payment_mode'] ?? 'full_advance';
$advVal = $req['quoted_advance_amount'] !== null ? (string) $req['quoted_advance_amount'] : '';
$isLocked = ($req['status'] === 'accepted' && !empty($req['order_id']));
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div>
    <a href="<?= e(url('/admin/custom-orders')) ?>" class="text-xs text-gold hover:underline">&larr; All Custom Requests</a>
    <h1 class="wb-heading mt-1 text-3xl font-semibold"><?= e($req['title']) ?></h1>
    <p class="text-xs text-silver"><?= e($req['request_number']) ?> · Status: <strong class="text-gold"><?= e(ucwords(str_replace('_', ' ', $req['status']))) ?></strong></p>
  </div>
  <div class="flex flex-wrap items-center gap-2 text-xs">
    <a href="<?= e(url('/custom-made/status/' . urlencode($req['access_token']))) ?>" target="_blank" class="wb-btn-ghost">Open Customer Quote Link &nearr;</a>
    <?php if ($isLocked): ?>
      <a href="<?= e(url('/admin/orders/' . (int) $req['order_id'])) ?>" class="wb-btn-primary text-xs">Manage Placed Order (<?= e($req['order_number']) ?>) &rarr;</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Customer Picture & Design Brief (6 cols) -->
  <div class="lg:col-span-6 space-y-6">
    <div class="wb-card p-6">
      <h2 class="font-serif text-xl text-gold mb-3">Customer Reference Picture(s)</h2>
      <a href="<?= e(asset($req['reference_image_path'])) ?>" target="_blank" class="block overflow-hidden rounded-2xl border border-gold/30 bg-obsidian aspect-[4/3]">
        <img src="<?= e(asset($req['reference_image_path'])) ?>" alt="<?= e($req['title']) ?>" class="h-full w-full object-cover">
      </a>
      <?php if (!empty($req['extra_images'])): ?>
        <div class="mt-3 grid grid-cols-3 gap-2.5">
          <?php foreach ($req['extra_images'] as $exImg): ?>
            <a href="<?= e(asset($exImg)) ?>" target="_blank" class="overflow-hidden rounded-xl border border-white/15 bg-obsidian aspect-square">
              <img src="<?= e(asset($exImg)) ?>" alt="Detail Angle" class="h-full w-full object-cover">
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="wb-card p-6 text-xs space-y-3">
      <h2 class="font-serif text-xl text-gold">Design &amp; Customer Specifications</h2>
      <div class="grid grid-cols-2 gap-2.5">
        <p><strong class="text-gold">Category:</strong> <?= e($req['blade_category']) ?></p>
        <p><strong class="text-gold">Quantity:</strong> <?= $qty ?> pc(s)</p>
        <p><strong class="text-gold">Steel:</strong> <?= e($req['desired_steel'] ?: 'Atelier recommendation') ?></p>
        <p><strong class="text-gold">Handle:</strong> <?= e($req['desired_handle'] ?: 'Atelier recommendation') ?></p>
        <p><strong class="text-gold">Blade Len:</strong> <?= e($req['blade_length'] ?: 'Unspecified') ?></p>
        <p><strong class="text-gold">Overall Len:</strong> <?= e($req['overall_length'] ?: 'Unspecified') ?></p>
        <?php if (!empty($req['customer_budget_note'])): ?>
          <p class="col-span-2"><strong class="text-gold">Customer Budget Hint:</strong> <?= e($req['customer_budget_note']) ?></p>
        <?php endif; ?>
      </div>
      <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3.5 text-silver leading-relaxed">
        <?= nl2br(e($req['design_notes'])) ?>
      </div>
      <div class="border-t border-white/10 pt-3 space-y-1 text-silver">
        <p><strong class="text-champagne">Customer:</strong> <?= e($req['customer_name']) ?> (<?= e($req['email']) ?>, <?= e($req['phone']) ?>)</p>
        <p><strong class="text-champagne">Destination:</strong> <?= e($req['shipping_address']) ?>, <?= e($req['shipping_city']) ?>, <?= e($req['shipping_state'] ?? '') ?> <?= e($req['shipping_postal_code'] ?? '') ?>, <?= e($req['shipping_country_name']) ?></p>
      </div>
    </div>
  </div>

  <!-- Admin Quotation Composer (6 cols) -->
  <div class="lg:col-span-6 wb-card p-6 border-gold/30">
    <h2 class="font-serif text-xl text-gold mb-1"><?= $req['status'] === 'quoted' ? 'Update Official Quotation' : 'Prepare & Issue Quotation' ?></h2>
    <p class="text-xs text-silver mb-5">Set your bespoke unit price, internal cost snapshot (used for P&amp;L when ordered), shipping, and lead time. Submitting updates status to Quoted and emails the customer an acceptance link.</p>

    <?php if ($isLocked): ?>
      <div class="rounded-xl border border-emerald-500/40 bg-forest-dark/40 p-5 text-xs space-y-2">
        <p class="font-semibold text-emerald-200 text-sm">Quotation Accepted on <?= e(format_dt($req['accepted_at'])) ?></p>
        <p class="text-silver">Converted into Order <strong class="text-gold"><?= e($req['order_number']) ?></strong> for <?= e(money($req['order_grand_total'], $cur)) ?>.</p>
        <a href="<?= e(url('/admin/orders/' . (int) $req['order_id'])) ?>" class="wb-btn-primary mt-2 inline-flex text-xs">Open Order <?= e($req['order_number']) ?></a>
      </div>
    <?php else: ?>
      <form id="admin-custom-quote-form" action="<?= e(url('/admin/custom-orders/' . (int) $req['id'] . '/quote')) ?>" method="post" class="space-y-4 text-xs">
        <?= csrf_field() ?>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-silver mb-1">Unit Selling Price (× <?= $qty ?>) *</label>
            <input type="number" step="0.01" min="1" name="quoted_unit_price" required value="<?= e($unitPriceVal) ?>" placeholder="e.g. 420.00" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-silver mb-1">Est. Forging Unit Cost (for P&amp;L COGS)</label>
            <input type="number" step="0.01" min="0" name="quoted_cost_estimate" value="<?= e($costEstVal) ?>" placeholder="e.g. 165.00" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-silver mb-1">Insured Shipping Charge</label>
            <input type="number" step="0.01" min="0" name="quoted_shipping_amount" value="<?= e($shipVal) ?>" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-silver mb-1">Tax / Handling</label>
            <input type="number" step="0.01" min="0" name="quoted_tax_amount" value="<?= e($taxVal) ?>" class="wb-input text-xs">
          </div>
        </div>

        <div class="rounded-xl border border-gold/25 bg-obsidian/70 p-3.5 flex items-center justify-between">
          <span class="text-silver">Computed Quotation Grand Total:</span>
          <span id="quote-live-total" class="text-lg font-bold text-gold tabular-nums">$0.00</span>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-silver mb-1">Quote Currency</label>
            <select name="quoted_currency_code" class="wb-select text-xs">
              <?php foreach ($currencies as $cOpt): ?>
                <option value="<?= e($cOpt['currency_code']) ?>" <?= $cur === $cOpt['currency_code'] ? 'selected' : '' ?>><?= e($cOpt['currency_code']) ?> (<?= e($cOpt['symbol']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-silver mb-1">Quote Valid Until (Optional)</label>
            <input type="date" name="quote_valid_until" value="<?= e($req['quote_valid_until'] ?: gmdate('Y-m-d', strtotime('+14 days'))) ?>" class="wb-input text-xs">
          </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-silver mb-1">Payment Requirement *</label>
            <select id="quote-pay-mode" name="quoted_payment_mode" class="wb-select text-xs">
              <option value="full_advance" <?= $payModeVal === 'full_advance' ? 'selected' : '' ?>>100% Full Advance Transfer</option>
              <option value="partial_deposit" <?= $payModeVal === 'partial_deposit' ? 'selected' : '' ?>>Partial Advance Deposit</option>
            </select>
          </div>
          <div id="quote-advance-wrap" class="<?= $payModeVal === 'partial_deposit' ? '' : 'hidden' ?>">
            <label class="block text-silver mb-1">Required Advance Deposit Amount *</label>
            <input type="number" step="0.01" min="1" name="quoted_advance_amount" value="<?= e($advVal) ?>" placeholder="e.g. 200.00" class="wb-input text-xs">
          </div>
        </div>

        <div>
          <label class="block text-silver mb-1">Estimated Forging &amp; Dispatch Lead Time *</label>
          <input type="text" name="quoted_lead_time" required value="<?= e($req['quoted_lead_time'] ?: '3–4 weeks hand forging & heat treat') ?>" class="wb-input text-xs">
        </div>

        <div>
          <label class="block text-silver mb-1">Atelier Quotation Notes (Visible to Customer)</label>
          <textarea name="admin_quote_notes" rows="4" placeholder="Confirm Damascus layer count, handle wood grain, leather sheath included, and milestones..." class="wb-input text-xs"><?= e($req['admin_quote_notes'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">
          <?= $req['status'] === 'quoted' ? 'Update & Re-Send Quotation Email' : 'Send Official Quotation to Customer' ?>
        </button>
      </form>

      <?php if ($req['status'] !== 'cancelled'): ?>
        <form action="<?= e(url('/admin/custom-orders/' . (int) $req['id'] . '/cancel')) ?>" method="post" onsubmit="return confirm('Cancel this custom order request?');" class="mt-4 pt-4 border-t border-white/10">
          <?= csrf_field() ?>
          <button type="submit" class="wb-btn-ghost w-full text-xs text-red-300 border-red-500/30">Cancel Commission Request</button>
        </form>
      <?php endif; ?>

      <script>
      (function(){
        const f = document.getElementById('admin-custom-quote-form');
        const out = document.getElementById('quote-live-total');
        const pm = document.getElementById('quote-pay-mode');
        const aw = document.getElementById('quote-advance-wrap');
        const qty = <?= $qty ?>;
        const recalc = () => {
          const u = parseFloat(f.querySelector('[name="quoted_unit_price"]').value || '0') || 0;
          const s = parseFloat(f.querySelector('[name="quoted_shipping_amount"]').value || '0') || 0;
          const t = parseFloat(f.querySelector('[name="quoted_tax_amount"]').value || '0') || 0;
          const cur = f.querySelector('[name="quoted_currency_code"]').value || 'USD';
          out.textContent = cur + ' ' + ((u * qty) + s + t).toFixed(2);
          if (aw && pm) aw.classList.toggle('hidden', pm.value !== 'partial_deposit');
        };
        f.addEventListener('input', recalc);
        f.addEventListener('change', recalc);
        recalc();
      })();
      </script>
    <?php endif; ?>
  </div>
</div>


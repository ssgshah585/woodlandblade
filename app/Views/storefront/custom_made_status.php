<?php
$cur = $req['quoted_currency_code'] ?? 'USD';
$status = (string) ($req['status'] ?? 'pending_review');
$badgeCls = match ($status) {
    'quoted' => 'bg-gold text-obsidian font-bold',
    'accepted' => 'bg-emerald-900/70 text-emerald-200 border border-emerald-500/40',
    'declined', 'cancelled' => 'bg-red-950/80 text-red-200 border border-red-500/40',
    default => 'bg-forest-dark/80 text-gold border border-gold/40',
};
?>
<section class="py-12">
  <div class="wb-container max-w-5xl">
    <!-- Top Header -->
    <div class="wb-card p-6 sm:p-8 border-gold/30 mb-8">
      <div class="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-5">
        <div>
          <span class="wb-label">Custom Commission Dossier</span>
          <h1 class="wb-heading mt-1 text-3xl sm:text-4xl font-semibold"><?= e($req['title']) ?></h1>
          <p class="mt-1 text-xs text-silver">Request Number: <strong class="text-gold select-all"><?= e($req['request_number']) ?></strong> · Submitted <?= e(format_dt($req['created_at'])) ?></p>
        </div>
        <span class="wb-badge <?= e($badgeCls) ?> text-xs">
          <?= e(ucwords(str_replace('_', ' ', $status))) ?>
        </span>
      </div>

      <div class="mt-6 grid gap-8 lg:grid-cols-12 items-start">
        <!-- Uploaded Reference Picture(s) -->
        <div class="lg:col-span-5 space-y-3">
          <p class="wb-label">Your Attached Reference Picture</p>
          <a href="<?= e(asset($req['reference_image_path'])) ?>" target="_blank" class="block overflow-hidden rounded-2xl border border-gold/30 bg-obsidian aspect-[4/3]">
            <img src="<?= e(asset($req['reference_image_path'])) ?>" alt="<?= e($req['title']) ?>" class="h-full w-full object-cover hover:scale-105 transition duration-500">
          </a>
          <?php if (!empty($req['extra_images'])): ?>
            <div class="grid grid-cols-3 gap-2.5">
              <?php foreach ($req['extra_images'] as $exImg): ?>
                <a href="<?= e(asset($exImg)) ?>" target="_blank" class="overflow-hidden rounded-xl border border-white/15 bg-obsidian aspect-square">
                  <img src="<?= e(asset($exImg)) ?>" alt="Additional Angle" class="h-full w-full object-cover">
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Requested Design Summary -->
        <div class="lg:col-span-7 space-y-4 text-xs">
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase text-silver/70">Discipline</p>
              <p class="mt-1 font-semibold text-champagne"><?= e($req['blade_category']) ?></p>
            </div>
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase text-silver/70">Quantity</p>
              <p class="mt-1 font-semibold text-champagne"><?= (int) $req['quantity'] ?> pc(s)</p>
            </div>
            <?php if (!empty($req['desired_steel'])): ?>
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase text-silver/70">Preferred Steel</p>
              <p class="mt-1 font-semibold text-champagne"><?= e($req['desired_steel']) ?></p>
            </div>
            <?php endif; ?>
            <?php if (!empty($req['desired_handle'])): ?>
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase text-silver/70">Preferred Handle</p>
              <p class="mt-1 font-semibold text-champagne"><?= e($req['desired_handle']) ?></p>
            </div>
            <?php endif; ?>
            <?php if (!empty($req['blade_length'])): ?>
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase text-silver/70">Blade Length</p>
              <p class="mt-1 font-semibold text-champagne"><?= e($req['blade_length']) ?></p>
            </div>
            <?php endif; ?>
            <?php if (!empty($req['overall_length'])): ?>
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase text-silver/70">Overall Length</p>
              <p class="mt-1 font-semibold text-champagne"><?= e($req['overall_length']) ?></p>
            </div>
            <?php endif; ?>
          </div>

          <div class="rounded-xl border border-white/10 bg-obsidian/70 p-4">
            <p class="text-[10px] uppercase tracking-wider text-gold mb-1.5">Submitted Craftsmanship Brief</p>
            <p class="text-silver leading-relaxed"><?= nl2br(e($req['design_notes'])) ?></p>
          </div>

          <div class="rounded-xl border border-white/10 bg-obsidian/70 p-4 flex flex-wrap justify-between gap-2 text-silver">
            <div>
              <span class="text-gold font-semibold">Delivery Destination:</span>
              <?= e($req['shipping_address']) ?>, <?= e($req['shipping_city']) ?>, <?= e($req['shipping_country_name']) ?>
            </div>
            <div>
              <span class="text-gold font-semibold">Contact:</span> <?= e($req['email']) ?> · <?= e($req['phone']) ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- STATUS BRANCHES -->
    <?php if ($status === 'pending_review'): ?>
      <div class="wb-card p-8 text-center border-gold/25">
        <span class="wb-label">Under Master Bladesmith Review</span>
        <h2 class="font-serif text-3xl text-champagne mt-2">Awaiting Your Custom Quotation</h2>
        <p class="mt-2 max-w-xl mx-auto text-sm text-silver">Our forge team is inspecting your attached picture and material requirements. Once priced, you will receive an email notification and can approve and place your order directly on this page.</p>
      </div>

    <?php elseif ($status === 'accepted' && !empty($req['order_number'])): ?>
      <div class="wb-card p-8 border-emerald-500/40 bg-forest-dark/30 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div>
          <span class="wb-label text-emerald-300">Quotation Accepted · Order Active</span>
          <h2 class="font-serif text-3xl text-champagne mt-1">Order <?= e($req['order_number']) ?> Placed</h2>
          <p class="mt-1 text-xs text-silver">Total Value: <strong class="text-gold"><?= e(money($req['quoted_total'], $cur)) ?></strong> · Status: <?= e(ucwords(str_replace('_', ' ', $req['order_status'] ?? 'awaiting_payment'))) ?> / <?= e(ucwords(str_replace('_', ' ', $req['payment_status'] ?? 'awaiting_payment'))) ?></p>
        </div>
        <a href="<?= e(url('/order-confirmation/' . urlencode($req['order_number']) . '?token=' . urlencode((string) $req['order_tracking_token']))) ?>" class="wb-btn-primary wb-sheen text-xs shrink-0">
          View Payment Instructions &amp; Order Status &rarr;
        </a>
      </div>

    <?php elseif ($status === 'quoted'): ?>
      <div class="grid gap-8 lg:grid-cols-12 items-start">
        <!-- Official Quotation Breakdown -->
        <div class="lg:col-span-5 wb-card p-6 border-gold/40 space-y-4">
          <span class="wb-label">Official Atelier Quotation</span>
          <h2 class="font-serif text-2xl text-champagne">Forging &amp; Pricing Offer</h2>

          <div class="space-y-2 border-y border-white/10 py-4 text-xs">
            <div class="flex justify-between"><span class="text-silver">Unit Price (× <?= (int) $req['quantity'] ?>):</span><span class="font-semibold text-champagne tabular-nums"><?= e(money($req['quoted_unit_price'], $cur)) ?></span></div>
            <div class="flex justify-between"><span class="text-silver">Subtotal:</span><span class="tabular-nums"><?= e(money((float) $req['quoted_unit_price'] * (int) $req['quantity'], $cur)) ?></span></div>
            <div class="flex justify-between"><span class="text-silver">Insured Courier Shipping:</span><span class="tabular-nums"><?= e(money($req['quoted_shipping_amount'], $cur)) ?></span></div>
            <?php if ((float) $req['quoted_tax_amount'] > 0): ?>
              <div class="flex justify-between"><span class="text-silver">Tax / Duties:</span><span class="tabular-nums"><?= e(money($req['quoted_tax_amount'], $cur)) ?></span></div>
            <?php endif; ?>
            <div class="flex justify-between text-base font-bold text-gold pt-2 border-t border-white/10">
              <span>Quoted Grand Total:</span>
              <span class="tabular-nums"><?= e(money($req['quoted_total'], $cur)) ?></span>
            </div>
            <div class="flex justify-between text-emerald-300 font-semibold">
              <span>Advance Payment Required Now:</span>
              <span class="tabular-nums"><?= e(money($req['quoted_advance_amount'], $cur)) ?></span>
            </div>
          </div>

          <div class="text-xs space-y-1.5 text-silver">
            <p><strong class="text-gold">Forging Lead Time:</strong> <?= e($req['quoted_lead_time'] ?: '3–4 weeks custom forging') ?></p>
            <p><strong class="text-gold">Payment Terms:</strong> <?= $req['quoted_payment_mode'] === 'partial_deposit' ? 'Advance Deposit Required to Begin Forging' : 'Full Advance Bank Transfer' ?> (No COD)</p>
            <?php if (!empty($req['quote_valid_until'])): ?>
              <p><strong class="text-gold">Offer Valid Through:</strong> <?= e($req['quote_valid_until']) ?></p>
            <?php endif; ?>
            <?php if (!empty($req['admin_quote_notes'])): ?>
              <div class="mt-2 rounded-xl border border-gold/25 bg-obsidian/70 p-3">
                <p class="text-[10px] uppercase text-gold mb-1">Bladesmith Specification Notes</p>
                <p class="leading-relaxed text-silver"><?= nl2br(e($req['admin_quote_notes'])) ?></p>
              </div>
            <?php endif; ?>
          </div>

          <form action="<?= e(url('/custom-made/status/' . urlencode($req['access_token']) . '/decline')) ?>" method="post" onsubmit="return confirm('Decline this quotation?');" class="pt-3 border-t border-white/10 space-y-2">
            <?= csrf_field() ?>
            <input type="text" name="reason" placeholder="Optional feedback if declining quote" class="wb-input text-xs">
            <button type="submit" class="wb-btn-ghost w-full text-xs text-red-300 border-red-500/30">Decline Quotation</button>
          </form>
        </div>

        <!-- Accept & Place Order Checkout Conversion Form -->
        <div class="lg:col-span-7 wb-card p-6 sm:p-8 border-gold/30">
          <span class="wb-label">Confirm &amp; Convert to Order</span>
          <h2 class="font-serif text-2xl sm:text-3xl text-champagne mt-1">Accept Quotation &amp; Place Order</h2>
          <p class="text-xs text-silver mt-1 mb-5">Confirm your delivery address and advance bank transfer account. Submitting converts this quotation immediately into your active Woodland Blade order.</p>

          <form action="<?= e(url('/custom-made/status/' . urlencode($req['access_token']) . '/accept')) ?>" method="post" class="space-y-4 text-xs">
            <?= csrf_field() ?>
            <div class="grid gap-3 sm:grid-cols-2">
              <div>
                <label class="block text-silver mb-1">Phone *</label>
                <input type="text" name="phone" required value="<?= e(old('phone', $req['phone'])) ?>" class="wb-input text-xs">
              </div>
              <div>
                <label class="block text-silver mb-1">Shipping Country *</label>
                <select name="shipping_country" required class="wb-select text-xs">
                  <?php foreach ($countries as $code => $cName): ?>
                    <option value="<?= e($code) ?>" <?= old('shipping_country', $req['shipping_country']) === $code ? 'selected' : '' ?>><?= e($cName) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block text-silver mb-1">City *</label>
                <input type="text" name="shipping_city" required value="<?= e(old('shipping_city', $req['shipping_city'])) ?>" class="wb-input text-xs">
              </div>
              <div>
                <label class="block text-silver mb-1">Postal Code</label>
                <input type="text" name="shipping_postal_code" value="<?= e(old('shipping_postal_code', $req['shipping_postal_code'] ?? '')) ?>" class="wb-input text-xs">
              </div>
            </div>

            <div>
              <label class="block text-silver mb-1">Street Address *</label>
              <input type="text" name="shipping_address" required value="<?= e(old('shipping_address', $req['shipping_address'])) ?>" class="wb-input text-xs">
            </div>

            <div>
              <label class="block text-silver mb-1">Advance Bank Transfer Method (No COD) *</label>
              <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex items-center gap-2 rounded-xl border border-gold/30 bg-obsidian/70 p-3 cursor-pointer">
                  <input type="radio" name="payment_method" value="bank_transfer" checked class="accent-gold">
                  <span>Bank Wire / IBAN Transfer</span>
                </label>
                <label class="flex items-center gap-2 rounded-xl border border-white/15 bg-obsidian/70 p-3 cursor-pointer">
                  <input type="radio" name="payment_method" value="direct_deposit" class="accent-gold">
                  <span>Direct Bank Deposit</span>
                </label>
              </div>
            </div>

            <div>
              <label class="block text-silver mb-1">Select Receiving Bank Account *</label>
              <select name="bank_account_id" required class="wb-select text-xs">
                <?php foreach ($banks as $bk): ?>
                  <option value="<?= (int) $bk['id'] ?>"><?= e($bk['bank_name']) ?> (<?= e($bk['currency_code']) ?>) — <?= e($bk['account_number']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label class="block text-silver mb-1">Additional Confirmation Note (Optional)</label>
              <input type="text" name="customer_decision_notes" placeholder="Any final note for the forge team" class="wb-input text-xs">
            </div>

            <label class="flex items-start gap-2.5 rounded-xl border border-gold/25 bg-forest-dark/30 p-3 cursor-pointer">
              <input type="checkbox" name="age_confirmed" value="1" required class="mt-0.5 accent-gold">
              <span class="text-silver leading-relaxed">I confirm I am <strong>18+ years old</strong>, comply with local blade ownership laws, and accept the official quotation above under advance bank transfer terms.</span>
            </label>

            <button type="submit" class="wb-btn-primary wb-sheen wb-magnetic w-full text-xs">
              Accept Quotation &amp; Place Custom Order (<?= e(money($req['quoted_advance_amount'], $cur)) ?> Advance)
            </button>
          </form>
        </div>
      </div>

    <?php else: ?>
      <div class="wb-card p-8 text-center">
        <h2 class="font-serif text-2xl text-champagne">Request <?= e(ucwords($status)) ?></h2>
        <p class="text-xs text-silver mt-2">If you would like to revise specifications or attach a new design picture, please open a fresh request below.</p>
        <a href="<?= e(url('/custom-made')) ?>" class="wb-btn-secondary mt-5 text-xs">Start New Custom Request</a>
      </div>
    <?php endif; ?>
  </div>
</section>


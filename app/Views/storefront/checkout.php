<?php
$cur = active_currency();
$errors = flash('form_errors') ?: [];
$cust = $currentCustomer ?? [];
$defaultAddr = $addresses[0] ?? [];
$selCountry = (string) \App\Core\Session::getOld('shipping_country', $selectedCountry ?? 'US');
$selBankId = (string) \App\Core\Session::getOld('bank_account_id', (string) ($banks[0]['id'] ?? ''));
$ageOld = \App\Core\Session::getOld('age_confirmed', '');
$errCls = static fn (string $f): string => !empty($errors[$f]) ? ' border-red-500/70' : '';
?>
<section class="py-12">
  <div class="wb-container">
    <div class="mb-8">
      <span class="wb-label">Step 1 of 2 · Order &amp; Advance Bank Selection</span>
      <h1 class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold">Secure Advance-Payment Checkout</h1>
      <p class="mt-2 text-xs text-silver">All Woodland Blade orders require verified advance payment prior to dispatch. Cash on Delivery is not offered.</p>
    </div>

    <form action="<?= e(url('/checkout')) ?>" method="post" class="grid gap-8 lg:grid-cols-12 items-start">
      <?= csrf_field() ?>

      <div class="lg:col-span-7 space-y-6">
        <!-- Customer Contact -->
        <div class="wb-card p-6 space-y-4">
          <h2 class="font-serif text-2xl text-gold border-b border-white/10 pb-3">1. Contact &amp; Recipient Details</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-medium text-silver mb-1.5">Full Name *</label>
              <input type="text" name="full_name" required minlength="2" value="<?= old('full_name', $defaultAddr['full_name'] ?? ($cust['full_name'] ?? '')) ?>" class="wb-input<?= $errCls('full_name') ?>">
              <?php if (!empty($errors['full_name'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['full_name']) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="block text-xs font-medium text-silver mb-1.5">Email Address *</label>
              <input type="email" name="email" required value="<?= old('email', $cust['email'] ?? '') ?>" class="wb-input<?= $errCls('email') ?>">
              <?php if (!empty($errors['email'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-medium text-silver mb-1.5">Phone / WhatsApp Number (for Courier Delivery) *</label>
              <input type="text" name="phone" required minlength="5" value="<?= old('phone', $defaultAddr['phone'] ?? ($cust['phone'] ?? '')) ?>" class="wb-input<?= $errCls('phone') ?>">
              <?php if (!empty($errors['phone'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['phone']) ?></p><?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Shipping Destination -->
        <div class="wb-card p-6 space-y-4">
          <h2 class="font-serif text-2xl text-gold border-b border-white/10 pb-3">2. Shipping Destination</h2>

          <div id="checkout-shipping-alert" class="hidden rounded-xl border border-red-500/40 bg-red-950/70 p-3.5 text-xs text-red-200"></div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="checkout-country" class="block text-xs font-medium text-silver mb-1.5">Destination Country *</label>
              <select id="checkout-country" name="shipping_country" required class="wb-select<?= $errCls('shipping_country') ?>">
                <?php foreach ($countries as $code => $cName): ?>
                  <option value="<?= e($code) ?>" <?= $selCountry === $code ? 'selected' : '' ?>><?= e($cName) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!empty($errors['shipping_country'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['shipping_country']) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="block text-xs font-medium text-silver mb-1.5">State / Province</label>
              <input type="text" name="shipping_state" value="<?= old('shipping_state', $defaultAddr['state_province'] ?? '') ?>" class="wb-input">
            </div>
            <div>
              <label class="block text-xs font-medium text-silver mb-1.5">City *</label>
              <input type="text" name="shipping_city" required minlength="2" value="<?= old('shipping_city', $defaultAddr['city'] ?? '') ?>" class="wb-input<?= $errCls('shipping_city') ?>">
              <?php if (!empty($errors['shipping_city'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['shipping_city']) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="block text-xs font-medium text-silver mb-1.5">Postal / ZIP Code</label>
              <input type="text" name="shipping_postal_code" value="<?= old('shipping_postal_code', $defaultAddr['postal_code'] ?? '') ?>" class="wb-input">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-medium text-silver mb-1.5">Complete Delivery Address *</label>
              <input type="text" name="shipping_address" required minlength="3" value="<?= old('shipping_address', $defaultAddr['address_line1'] ?? '') ?>" placeholder="Street address, apartment/suite" class="wb-input<?= $errCls('shipping_address') ?>">
              <?php if (!empty($errors['shipping_address'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['shipping_address']) ?></p><?php endif; ?>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-medium text-silver mb-1.5">Order / Engraving Notes (Optional)</label>
              <textarea name="order_notes" rows="2" class="wb-input text-xs"><?= old('order_notes', '') ?></textarea>
            </div>
            <?php if ($currentCustomer): ?>
            <label class="sm:col-span-2 flex items-center gap-2 text-xs text-silver">
              <input type="checkbox" name="save_address" value="1" <?= \App\Core\Session::getOld('save_address') === '1' ? 'checked' : '' ?> class="rounded border-white/20 bg-obsidian text-gold">
              <span>Save this shipping address to my account</span>
            </label>
            <?php endif; ?>
          </div>
        </div>

        <!-- Advance Payment Method & Bank Selector -->
        <div class="wb-card p-6 space-y-4">
          <div class="flex items-center justify-between border-b border-white/10 pb-3">
            <h2 class="font-serif text-2xl text-gold">3. Advance Bank Transfer Selection</h2>
            <span class="wb-badge bg-forest text-champagne border border-gold/30"><?= e($cart['advance']['label']) ?></span>
          </div>

          <input type="hidden" name="payment_method" value="bank_transfer">

          <?php if (empty($banks)): ?>
            <div class="rounded-xl border border-amber-500/40 bg-amber-950/60 p-4 text-xs text-amber-200">
              No active bank accounts are currently configured by the store administrator. Please add a bank account in Admin &rarr; Bank Accounts before placing orders.
            </div>
          <?php else: ?>
            <p class="text-xs text-silver">Select the receiving bank account you will transfer to after placing your order. Exact bank details &amp; transfer reference instructions appear on the next screen.</p>
            <?php if (!empty($errors['bank_account_id'])): ?><p class="text-xs text-red-400"><?= e($errors['bank_account_id']) ?></p><?php endif; ?>
            <div class="space-y-3">
              <?php foreach ($banks as $idx => $b): $isChecked = $selBankId !== '' ? ((string) $b['id'] === $selBankId) : ($idx === 0); ?>
                <label class="flex items-start gap-3 rounded-xl border <?= $isChecked ? 'border-gold/60' : 'border-white/15' ?> bg-obsidian/70 p-4 cursor-pointer hover:border-gold transition">
                  <input type="radio" name="bank_account_id" value="<?= (int) $b['id'] ?>" <?= $isChecked ? 'checked' : '' ?> required class="mt-1 text-gold">
                  <div class="flex-1 text-xs">
                    <div class="flex items-center justify-between">
                      <span class="font-semibold text-sm text-champagne"><?= e($b['bank_name']) ?> (<?= e($b['currency_code']) ?>)</span>
                      <?php if ((int) $b['is_demo'] === 1): ?><span class="text-[10px] text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded">Demo Account</span><?php endif; ?>
                    </div>
                    <p class="mt-1 text-silver">Account Name: <?= e($b['account_holder_name']) ?> · Acc #: <?= e($b['account_number']) ?></p>
                    <?php if (!empty($b['iban'])): ?><p class="text-silver/80">IBAN: <?= e($b['iban']) ?> <?= !empty($b['swift_bic']) ? '· SWIFT: ' . e($b['swift_bic']) : '' ?></p><?php endif; ?>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Legal Compliance Checkbox -->
          <div class="rounded-xl border <?= !empty($errors['age_confirmed']) ? 'border-red-500/70' : 'border-gold/25' ?> bg-forest-dark/40 p-4 mt-4">
            <label class="flex items-start gap-3 text-xs text-champagne cursor-pointer">
              <input type="checkbox" name="age_confirmed" value="1" <?= $ageOld === '1' ? 'checked' : '' ?> required class="mt-0.5 rounded border-gold bg-obsidian text-gold">
              <span>
                I confirm that I am at least <strong>18 years of age</strong>, that purchasing and importing these bladed items complies with laws in my destination jurisdiction, and I understand shipment occurs only after advance bank payment verification.
              </span>
            </label>
            <?php if (!empty($errors['age_confirmed'])): ?><p class="mt-1.5 text-xs text-red-400"><?= e($errors['age_confirmed']) ?></p><?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Sticky Order Summary -->
      <aside class="lg:col-span-5 wb-card p-6 space-y-5 sticky top-24">
        <h2 class="font-serif text-2xl text-champagne border-b border-white/10 pb-3">Order &amp; Advance Summary</h2>
        <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
          <?php foreach ($cart['items'] as $it): ?>
            <div class="flex items-center gap-3 text-xs">
              <img src="<?= e(asset($it['image_path'])) ?>" alt="<?= e($it['name']) ?>" class="h-12 w-12 rounded-lg object-cover border border-white/10">
              <div class="flex-1 min-w-0">
                <p class="truncate font-medium text-champagne"><?= e($it['name']) ?></p>
                <p class="text-silver">Qty <?= (int) $it['quantity'] ?></p>
                <?php if (!empty($it['is_personalized'])): ?>
                  <span class="inline-flex items-center gap-1 text-[10px] text-gold font-medium bg-gold/10 px-1.5 py-0.5 rounded border border-gold/30 mt-0.5">
                    ✨ Engraved (+<?= e(money($it['personalization_fee'] ?? 10.00, $cur, true)) ?>): <?= !empty($it['personalization_text']) ? e($it['personalization_text']) : 'Custom Logo' ?>
                  </span>
                <?php endif; ?>
              </div>
              <span class="font-semibold text-champagne tabular-nums"><?= e(money($it['line_total'], $cur, true)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <dl class="space-y-2.5 border-t border-white/10 pt-4 text-sm">
          <div class="flex justify-between"><dt class="text-silver">Subtotal</dt><dd class="tabular-nums"><?= e(money($cart['subtotal'], $cur, true)) ?></dd></div>
          <?php if ($cart['discount_amount'] > 0): ?>
            <div class="flex justify-between text-emerald-400"><dt>Coupon (<?= e($cart['coupon_code']) ?>)</dt><dd class="tabular-nums">-<?= e(money($cart['discount_amount'], $cur, true)) ?></dd></div>
          <?php endif; ?>
          <div class="flex justify-between text-xs"><dt class="text-silver">Shipping (<span id="co-carrier">Calculating...</span>)</dt><dd id="co-shipping" class="tabular-nums"><?= e(money($cart['shipping_amount'], $cur, true)) ?></dd></div>
          <div class="flex justify-between text-xs"><dt class="text-silver">Tax</dt><dd id="co-tax" class="tabular-nums"><?= e(money($cart['tax_amount'], $cur, true)) ?></dd></div>
          <div class="flex justify-between border-t border-white/10 pt-3 text-base font-semibold">
            <dt class="text-champagne">Order Grand Total</dt>
            <dd id="co-grand-total" class="text-champagne tabular-nums"><?= e(money($cart['grand_total'], $cur, true)) ?></dd>
          </div>
          <div class="flex justify-between rounded-lg border border-gold/40 bg-forest-dark/60 p-3 text-sm font-semibold">
            <dt class="text-gold">Advance Transfer Payable Now</dt>
            <dd id="co-required-advance" class="text-gold tabular-nums"><?= e(money($cart['advance']['required_amount'], $cur, true)) ?></dd>
          </div>
        </dl>

        <button id="checkout-submit-btn" type="submit" data-no-banks="<?= empty($banks) ? '1' : '0' ?>" <?= empty($banks) ? 'disabled' : '' ?> class="wb-btn-primary wb-sheen w-full py-3.5 text-xs">
          Place Order &amp; View Bank Transfer Instructions
        </button>
      </aside>
    </form>
  </div>
</section>


<?php
$eb = $editBank ?? [];
$isEditBank = !empty($eb);
?>
<div class="mb-6">
  <span class="wb-label">Advance Payment System (No COD)</span>
  <h1 class="wb-heading text-3xl font-semibold">Bank Accounts &amp; Advance Deposit Rules</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Advance Payment Mode Settings -->
  <div class="lg:col-span-5 space-y-6">
    <form action="<?= e(url('/admin/settings/payment-mode/save')) ?>" method="post" class="wb-card p-6 space-y-4 text-xs">
      <?= csrf_field() ?>
      <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Checkout Payment Mode</h2>
      <div>
        <label class="block text-silver mb-1">Active Advance Mode</label>
        <select name="payment_mode" class="wb-select text-xs">
          <option value="full_advance" <?= ($settings['payment_mode'] ?? 'full_advance') === 'full_advance' ? 'selected' : '' ?>>Mode 1: Full Advance Payment (100% Required — Default)</option>
          <option value="partial_deposit" <?= ($settings['payment_mode'] ?? '') === 'partial_deposit' ? 'selected' : '' ?>>Mode 2: Partial Advance Deposit</option>
        </select>
      </div>
      <div class="grid grid-cols-3 gap-2">
        <div>
          <label class="block text-silver mb-1">Deposit Type</label>
          <select name="deposit_type" class="wb-select text-xs">
            <option value="percentage" <?= ($settings['deposit_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' ?>>Percent (%)</option>
            <option value="fixed" <?= ($settings['deposit_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed ($)</option>
          </select>
        </div>
        <div><label class="block text-silver mb-1">Value</label><input type="number" step="0.01" name="deposit_value" value="<?= e($settings['deposit_value'] ?? '50') ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Min Deposit</label><input type="number" step="0.01" name="deposit_min_amount" value="<?= e($settings['deposit_min_amount'] ?? '50') ?>" class="wb-input text-xs"></div>
      </div>
      <label class="flex items-center gap-2"><input type="checkbox" name="deposit_full_before_dispatch" value="1" <?= ($settings['deposit_full_before_dispatch'] ?? '1') === '1' ? 'checked' : '' ?>> Require 100% full balance payment before dispatch</label>
      <button type="submit" class="wb-btn-secondary w-full text-xs">Save Advance Policy</button>
    </form>

    <!-- Add / Edit Bank Account -->
    <form action="<?= e(url('/admin/settings/bank-accounts/save')) ?>" method="post" class="wb-card p-6 space-y-3 text-xs">
      <?= csrf_field() ?>
      <?php if ($isEditBank): ?><input type="hidden" name="id" value="<?= (int) $eb['id'] ?>"><?php endif; ?>
      <div class="flex items-center justify-between border-b border-white/10 pb-2">
        <h2 class="font-serif text-xl text-gold"><?= $isEditBank ? 'Edit Bank Account' : 'Add Bank Transfer Account' ?></h2>
        <?php if ($isEditBank): ?><a href="<?= e(url('/admin/settings/bank-accounts')) ?>" class="text-silver hover:text-gold">Cancel Edit</a><?php endif; ?>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">Bank Name *</label><input type="text" name="bank_name" required value="<?= e($eb['bank_name'] ?? '') ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Currency *</label><input type="text" name="currency_code" value="<?= e($eb['currency_code'] ?? 'USD') ?>" maxlength="3" required class="wb-input text-xs uppercase"></div>
      </div>
      <div><label class="block text-silver mb-1">Account Holder Name *</label><input type="text" name="account_holder_name" required value="<?= e($eb['account_holder_name'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Account Number *</label><input type="text" name="account_number" required value="<?= e($eb['account_number'] ?? '') ?>" class="wb-input text-xs"></div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">IBAN</label><input type="text" name="iban" value="<?= e($eb['iban'] ?? '') ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">SWIFT / BIC</label><input type="text" name="swift_bic" value="<?= e($eb['swift_bic'] ?? '') ?>" class="wb-input text-xs"></div>
      </div>
      <div><label class="block text-silver mb-1">Branch Name</label><input type="text" name="branch_name" value="<?= e($eb['branch_name'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Transfer Instructions</label><textarea name="instructions" rows="2" class="wb-input text-xs"><?= e($eb['instructions'] ?? '') ?></textarea></div>
      <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" <?= !isset($eb['is_active']) || $eb['is_active'] ? 'checked' : '' ?>> Active at Checkout</label>
      <button type="submit" class="wb-btn-primary w-full text-xs"><?= $isEditBank ? 'Save Bank Updates' : 'Save Bank Account' ?></button>
    </form>
  </div>

  <!-- Configured Bank Accounts -->
  <div class="lg:col-span-7 space-y-4">
    <?php foreach ($banks as $b): ?>
      <div class="wb-card p-5 text-xs space-y-2">
        <div class="flex items-center justify-between border-b border-white/10 pb-2">
          <div>
            <strong class="text-sm text-gold"><?= e($b['bank_name']) ?> (<?= e($b['currency_code']) ?>)</strong>
            <?php if ($b['is_demo']): ?><span class="ml-2 rounded border border-amber-500/40 px-1.5 py-0.5 text-[10px] text-amber-300">Demo Placeholder Account</span><?php endif; ?>
          </div>
          <span class="<?= $b['is_active'] ? 'text-emerald-400' : 'text-silver' ?>"><?= $b['is_active'] ? 'Active' : 'Inactive' ?></span>
        </div>
        <p><strong>Holder:</strong> <?= e($b['account_holder_name']) ?> · <strong>Acc #:</strong> <?= e($b['account_number']) ?></p>
        <p class="text-silver">IBAN: <?= e($b['iban'] ?: '—') ?> · SWIFT: <?= e($b['swift_bic'] ?: '—') ?> · Branch: <?= e($b['branch_name'] ?: '—') ?></p>
        <?php if (!empty($b['instructions'])): ?><p class="text-silver/80"><?= e($b['instructions']) ?></p><?php endif; ?>
        <div class="pt-2 flex gap-2">
          <a href="<?= e(url('/admin/settings/bank-accounts?edit_bank=' . $b['id'])) ?>" class="wb-btn-ghost py-1 px-2 text-[10px] text-gold">Edit</a>
          <form action="<?= e(url('/admin/settings/bank-accounts/toggle/' . $b['id'])) ?>" method="post"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px]"><?= $b['is_active'] ? 'Disable' : 'Enable' ?></button></form>
          <form action="<?= e(url('/admin/settings/bank-accounts/delete/' . $b['id'])) ?>" method="post" data-confirm="Remove bank account?"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px] text-red-300">Remove</button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

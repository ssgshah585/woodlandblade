<div class="mb-6"><span class="wb-label">Fiscal Configuration</span><h1 class="wb-heading text-3xl font-semibold">Sales Tax / VAT Settings</h1></div>
<form action="<?= e(url('/admin/settings/tax/save')) ?>" method="post" class="wb-card p-6 max-w-lg space-y-4 text-xs">
  <?= csrf_field() ?>
  <label class="flex items-center gap-2 font-semibold text-champagne">
    <input type="checkbox" name="tax_enabled" value="1" <?= ($settings['tax_enabled'] ?? '0') === '1' ? 'checked' : '' ?>> Enable Tax Calculation at Checkout
  </label>
  <div><label class="block text-silver mb-1">Tax Label</label><input type="text" name="tax_label" value="<?= e($settings['tax_label'] ?? 'Sales Tax / VAT') ?>" class="wb-input text-xs"></div>
  <div><label class="block text-silver mb-1">Tax Percentage (%)</label><input type="number" step="0.01" name="tax_rate_percent" value="<?= e($settings['tax_rate_percent'] ?? '0') ?>" class="wb-input text-xs"></div>
  <p class="text-[11px] text-silver">Note: Collected tax is isolated as pass-through liability and excluded from Net Profit in P&amp;L statements.</p>
  <button type="submit" class="wb-btn-primary text-xs">Save Tax Settings</button>
</form>


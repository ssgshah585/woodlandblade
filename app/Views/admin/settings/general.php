<div class="mb-6">
  <span class="wb-label">Store Configuration</span>
  <h1 class="wb-heading text-3xl font-semibold">General, Brand, SMTP &amp; Launch Controls</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <form action="<?= e(url('/admin/settings/general/save')) ?>" method="post" enctype="multipart/form-data" class="lg:col-span-8 wb-card p-6 space-y-5 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Brand Identity &amp; Contact</h2>
    <div class="grid gap-4 sm:grid-cols-2">
      <div><label class="block text-silver mb-1">Website Name</label><input type="text" name="site_name" value="<?= e($settings['site_name'] ?? 'Woodland Blade') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Display Timezone</label><input type="text" name="timezone" value="<?= e($settings['timezone'] ?? 'America/New_York') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Contact Email</label><input type="email" name="contact_email" value="<?= e($settings['contact_email'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Contact Phone</label><input type="text" name="contact_phone" value="<?= e($settings['contact_phone'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">WhatsApp Contact</label><input type="text" name="whatsapp_number" value="<?= e($settings['whatsapp_number'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Business Address</label><input type="text" name="business_address" value="<?= e($settings['business_address'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Replace Logo</label><input type="file" name="logo_file" accept="image/*" class="text-silver w-full"></div>
      <div><label class="block text-silver mb-1">Replace Favicon</label><input type="file" name="favicon_file" accept="image/*" class="text-silver w-full"></div>
      <div class="sm:col-span-2"><label class="block text-silver mb-1">Footer Tagline</label><textarea name="footer_text" rows="2" class="wb-input text-xs"><?= e($settings['footer_text'] ?? '') ?></textarea></div>
    </div>

    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2 pt-3">SMTP Transactional Email</h2>
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="smtp_enabled" value="1" <?= ($settings['smtp_enabled'] ?? '0') === '1' ? 'checked' : '' ?>> Enable Live SMTP Email Sending</label>
    <div class="grid gap-3 sm:grid-cols-3">
      <div><label class="block text-silver mb-1">SMTP Host</label><input type="text" name="smtp_host" value="<?= e($settings['smtp_host'] ?? '') ?>" placeholder="mail.woodlandblade.com" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Port</label><input type="number" name="smtp_port" value="<?= e($settings['smtp_port'] ?? '587') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Encryption</label><select name="smtp_encryption" class="wb-select text-xs"><option value="tls" <?= ($settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option><option value="ssl" <?= ($settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option><option value="none" <?= ($settings['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None</option></select></div>
      <div><label class="block text-silver mb-1">SMTP Username</label><input type="text" name="smtp_username" value="<?= e($settings['smtp_username'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">SMTP Password (leave blank to keep)</label><input type="password" name="smtp_password" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">From Email</label><input type="email" name="smtp_from_email" value="<?= e($settings['smtp_from_email'] ?? 'no-reply@woodlandblade.com') ?>" class="wb-input text-xs"></div>
    </div>

    <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-4">
      <label class="flex items-center gap-2 text-amber-300 font-semibold"><input type="checkbox" name="maintenance_mode" value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>> Enable Storefront Maintenance Mode</label>
      <button type="submit" class="wb-btn-primary text-xs">Save General &amp; SMTP Settings</button>
    </div>
  </form>

  <!-- Pre-Launch Data Management & Financial Reset Card -->
  <div class="lg:col-span-4 min-w-0 wb-card p-6 border-red-500/30 space-y-4 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-serif text-xl text-red-300">Data Management</h2>
      <span class="wb-badge <?= ($demoFinanceTotal ?? 0) > 0 ? 'bg-amber-950 text-amber-300' : 'bg-emerald-950 text-emerald-300' ?>"><?= (int) ($demoFinanceTotal ?? 0) ?> demo finance</span>
    </div>
    <p class="text-silver leading-relaxed">Safely reset demo orders, sales, payments, refunds, and P&amp;L expenses with automatic SQL backup while preserving all products, categories, banners, bank accounts &amp; settings.</p>
    <a href="<?= e(url('/admin/settings/data-management')) ?>" class="wb-btn-primary w-full text-center text-xs">Settings &rarr; Data Management</a>
    <a href="<?= e(url('/admin/settings/demo-data')) ?>" class="wb-btn-ghost w-full text-center text-[11px]">Optional Full Sample Purge (<?= (int) ($demoTotal ?? 0) ?> total)</a>
  </div>
</div>


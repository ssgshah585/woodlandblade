<div class="mb-6">
  <span class="wb-label">Brand Identity &amp; Crest</span>
  <h1 class="wb-heading text-3xl font-semibold">Monogram, Crest &amp; Site Logo</h1>
  <p class="text-xs text-silver mt-1">Customize the Woodland Blade monogram emblem displayed across the storefront header, footer, invoices, and admin console.</p>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Live Monogram Preview -->
  <div class="lg:col-span-4 wb-card p-6 space-y-5">
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Active Header Preview</h2>
    <div class="rounded-xl border border-gold/25 bg-obsidian p-5 flex items-center gap-3">
      <?= brand_monogram_html($settings, 'h-12 w-12') ?>
      <div>
        <span class="block font-serif text-xl font-semibold tracking-[0.14em] text-champagne uppercase"><?= e($settings['site_name'] ?? 'Woodland Blade') ?></span>
        <span class="block text-[10px] tracking-[0.26em] text-gold uppercase"><?= e($settings['monogram_tagline'] ?? 'Damascus Steel Atelier') ?></span>
      </div>
    </div>
    <div class="text-xs text-silver space-y-1.5">
      <p><strong>Current Mode:</strong> <span class="text-gold"><?= e($settings['monogram_mode'] ?? 'svg_crest') ?></span></p>
      <p><strong>Monogram Initials:</strong> <?= e($settings['monogram_initials'] ?? 'WB') ?></p>
      <p><strong>Tagline:</strong> <?= e($settings['monogram_tagline'] ?? 'Damascus Steel Atelier') ?></p>
    </div>
  </div>

  <!-- Configuration Form -->
  <form action="<?= e(url('/admin/website/brand/save')) ?>" method="post" enctype="multipart/form-data" class="lg:col-span-8 wb-card p-6 space-y-5 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Monogram Style &amp; Assets</h2>

    <div>
      <label class="block text-silver mb-2 font-semibold">Select Monogram Display Mode</label>
      <div class="grid gap-3 sm:grid-cols-3">
        <?php $mode = $settings['monogram_mode'] ?? 'svg_crest'; ?>
        <label class="rounded-xl border <?= $mode === 'svg_crest' ? 'border-gold bg-forest/30' : 'border-white/15 bg-obsidian/70' ?> p-3.5 cursor-pointer">
          <input type="radio" name="monogram_mode" value="svg_crest" <?= $mode === 'svg_crest' ? 'checked' : '' ?> class="mr-1.5">
          <strong class="text-champagne">Default Atelier Crest</strong>
          <p class="text-[11px] text-silver mt-1">Signature gold-and-forest Woodland Blade SVG crest.</p>
        </label>
        <label class="rounded-xl border <?= $mode === 'initials_badge' ? 'border-gold bg-forest/30' : 'border-white/15 bg-obsidian/70' ?> p-3.5 cursor-pointer">
          <input type="radio" name="monogram_mode" value="initials_badge" <?= $mode === 'initials_badge' ? 'checked' : '' ?> class="mr-1.5">
          <strong class="text-champagne">Custom Initials Monogram</strong>
          <p class="text-[11px] text-silver mt-1">Luxury gold serif emblem displaying your chosen letters (e.g. WB).</p>
        </label>
        <label class="rounded-xl border <?= $mode === 'uploaded_image' ? 'border-gold bg-forest/30' : 'border-white/15 bg-obsidian/70' ?> p-3.5 cursor-pointer">
          <input type="radio" name="monogram_mode" value="uploaded_image" <?= $mode === 'uploaded_image' ? 'checked' : '' ?> class="mr-1.5">
          <strong class="text-champagne">Uploaded Monogram Image</strong>
          <p class="text-[11px] text-silver mt-1">Custom uploaded PNG/JPG/WEBP crest or monogram graphic.</p>
        </label>
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
      <div>
        <label class="block text-silver mb-1">Brand Name *</label>
        <input type="text" name="site_name" required value="<?= e($settings['site_name'] ?? 'Woodland Blade') ?>" class="wb-input text-xs">
      </div>
      <div>
        <label class="block text-silver mb-1">Monogram Letters (1–4 chars)</label>
        <input type="text" name="monogram_initials" maxlength="4" value="<?= e($settings['monogram_initials'] ?? 'WB') ?>" class="wb-input text-xs uppercase font-serif tracking-widest">
      </div>
      <div>
        <label class="block text-silver mb-1">Header Sub-Tagline</label>
        <input type="text" name="monogram_tagline" value="<?= e($settings['monogram_tagline'] ?? 'Damascus Steel Atelier') ?>" class="wb-input text-xs">
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3 border-t border-white/10 pt-4">
      <div>
        <label class="block text-silver mb-1">Upload Custom Monogram Graphic</label>
        <input type="file" name="monogram_file" accept="image/jpeg,image/png,image/webp" class="w-full rounded border border-white/15 bg-obsidian p-2 text-[11px] text-silver">
      </div>
      <div>
        <label class="block text-silver mb-1">Upload Site Logo (Fallback)</label>
        <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="w-full rounded border border-white/15 bg-obsidian p-2 text-[11px] text-silver">
      </div>
      <div>
        <label class="block text-silver mb-1">Upload Browser Favicon</label>
        <input type="file" name="favicon_file" accept="image/jpeg,image/png,image/webp" class="w-full rounded border border-white/15 bg-obsidian p-2 text-[11px] text-silver">
      </div>
    </div>

    <button type="submit" class="wb-btn-primary wb-sheen text-xs">Save Monogram &amp; Brand Identity</button>
  </form>
</div>


<div class="mb-6">
  <span class="wb-label">Dynamic Content Control</span>
  <h1 class="wb-heading text-3xl font-semibold">Homepage Sections Editor</h1>
  <p class="text-xs text-silver mt-1">Updates appear immediately on the live storefront without modifying PHP templates.</p>
</div>

<div class="space-y-6">
  <?php foreach ($sections as $sec): ?>
    <form action="<?= e(url('/admin/website/homepage/save/' . $sec['id'])) ?>" method="post" enctype="multipart/form-data" data-warn-unsaved class="wb-card p-6 space-y-4">
      <?= csrf_field() ?>
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h2 class="font-serif text-xl text-gold uppercase tracking-wider">Section: <?= e(str_replace('_', ' ', $sec['section_key'])) ?></h2>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_active" value="1" <?= $sec['is_active'] ? 'checked' : '' ?>> Active</label>
      </div>
      <div class="grid gap-4 sm:grid-cols-2 text-xs">
        <div><label class="block text-silver mb-1">Heading / Title</label><input type="text" name="title" value="<?= e($sec['title']) ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Replace Photo (Optional)</label><input type="file" name="image" accept="image/*" class="text-[11px] text-silver w-full"></div>
        <div class="sm:col-span-2"><label class="block text-silver mb-1">Subtitle / Copy</label><textarea name="subtitle" rows="2" class="wb-input text-xs"><?= e($sec['subtitle']) ?></textarea></div>
        <div><label class="block text-silver mb-1">Primary CTA Text</label><input type="text" name="cta_text" value="<?= e($sec['cta_text']) ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Primary CTA URL</label><input type="text" name="cta_url" value="<?= e($sec['cta_url']) ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Secondary CTA Text</label><input type="text" name="secondary_cta_text" value="<?= e($sec['secondary_cta_text']) ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Secondary CTA URL</label><input type="text" name="secondary_cta_url" value="<?= e($sec['secondary_cta_url']) ?>" class="wb-input text-xs"></div>
      </div>
      <button type="submit" class="wb-btn-primary text-xs">Save Section Changes</button>
    </form>
  <?php endforeach; ?>
</div>


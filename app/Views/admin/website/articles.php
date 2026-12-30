<?php
$isEdit = !empty($editArticle);
$ea = $editArticle ?? [];
$formAction = $isEdit ? url('/admin/website/articles/update/' . $ea['id']) : url('/admin/website/articles/store');
$speed = (int) ($settings['articles_animation_speed_pps'] ?? 45);
?>
<div class="mb-6">
  <span class="wb-label">Running Editorial Stream</span>
  <h1 class="wb-heading text-3xl font-semibold">Homepage Running Articles &amp; Animation Speed</h1>
  <p class="text-xs text-silver mt-1">Manage smooth running articles on the homepage, adjust scroll speed (pixels/sec), direction, and pause-on-hover behavior.</p>
</div>

<!-- Animation Speed & Motion Controls -->
<form action="<?= e(url('/admin/website/articles/settings')) ?>" method="post" class="wb-card p-6 mb-6 space-y-4 text-xs">
  <?= csrf_field() ?>
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 pb-3">
    <h2 class="font-serif text-xl text-gold">Running Article Stream Motion Settings</h2>
    <label class="flex items-center gap-2 font-semibold text-champagne">
      <input type="checkbox" name="articles_marquee_enabled" value="1" <?= ($settings['articles_marquee_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
      Enable Running Articles on Homepage
    </label>
  </div>

  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <label class="block text-silver mb-1">Section Title</label>
      <input type="text" name="articles_section_title" value="<?= e($settings['articles_section_title'] ?? 'Forge Journal & Steel Chronicles') ?>" class="wb-input text-xs">
    </div>
    <div>
      <label class="block text-silver mb-1">Section Subtitle</label>
      <input type="text" name="articles_section_subtitle" value="<?= e($settings['articles_section_subtitle'] ?? '') ?>" class="wb-input text-xs">
    </div>
    <div>
      <label class="block text-silver mb-1">Animation Speed: <strong id="art-speed-readout" class="text-gold"><?= $speed ?> px/sec</strong></label>
      <input type="range" name="articles_animation_speed_pps" min="15" max="180" value="<?= $speed ?>" oninput="document.getElementById('art-speed-readout').textContent=this.value+' px/sec'" class="w-full accent-gold mt-2">
    </div>
    <div class="flex flex-col justify-between gap-2">
      <div>
        <label class="block text-silver mb-1">Scroll Direction</label>
        <select name="articles_animation_direction" class="wb-select text-xs">
          <option value="left" <?= ($settings['articles_animation_direction'] ?? 'left') === 'left' ? 'selected' : '' ?>>Right to Left (Standard)</option>
          <option value="right" <?= ($settings['articles_animation_direction'] ?? '') === 'right' ? 'selected' : '' ?>>Left to Right</option>
        </select>
      </div>
      <label class="flex items-center gap-2"><input type="checkbox" name="articles_pause_on_hover" value="1" <?= ($settings['articles_pause_on_hover'] ?? '1') === '1' ? 'checked' : '' ?>> Pause on Hover</label>
    </div>
  </div>
  <button type="submit" class="wb-btn-secondary text-xs">Save Animation &amp; Speed Settings</button>
</form>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Add / Edit Article Form -->
  <form action="<?= e($formAction) ?>" method="post" enctype="multipart/form-data" class="lg:col-span-5 wb-card p-6 space-y-3 text-xs">
    <?= csrf_field() ?>
    <div class="flex items-center justify-between border-b border-white/10 pb-2">
      <h2 class="font-serif text-xl text-gold"><?= $isEdit ? 'Edit Running Article' : 'Add New Homepage Article' ?></h2>
      <?php if ($isEdit): ?><a href="<?= e(url('/admin/website/articles')) ?>" class="text-silver hover:text-gold">Cancel Edit</a><?php endif; ?>
    </div>
    <div><label class="block text-silver mb-1">Article Title *</label><input type="text" name="title" required value="<?= e($ea['title'] ?? '') ?>" class="wb-input text-xs"></div>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="block text-silver mb-1">Category Badge</label><input type="text" name="category_label" value="<?= e($ea['category_label'] ?? 'Craftsmanship') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Display Order</label><input type="number" name="display_order" value="<?= (int) ($ea['display_order'] ?? 0) ?>" class="wb-input text-xs"></div>
    </div>
    <div><label class="block text-silver mb-1">Short Excerpt (Shown on Running Card) *</label><textarea name="excerpt" rows="2" required class="wb-input text-xs"><?= e($ea['excerpt'] ?? '') ?></textarea></div>
    <div><label class="block text-silver mb-1">Full Article Body (HTML)</label><textarea name="body_html" rows="4" class="wb-input text-xs"><?= e($ea['body_html'] ?? '') ?></textarea></div>
    <div><label class="block text-silver mb-1">Custom Click URL (Optional — defaults to /article/slug)</label><input type="text" name="link_url" value="<?= e($ea['link_url'] ?? '') ?>" placeholder="/about or https://..." class="wb-input text-xs"></div>
    <div>
      <label class="block text-silver mb-1">Article Thumbnail Image</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full rounded border border-white/15 bg-obsidian p-2 text-silver mb-2">
      <input type="text" name="existing_image_path" value="<?= e($ea['image_path'] ?? 'assets/images/craft/craft-forge.jpg') ?>" placeholder="Or asset path" class="wb-input text-xs">
    </div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" <?= !isset($ea['is_active']) || $ea['is_active'] ? 'checked' : '' ?>> Active in Running Stream</label>
    <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs"><?= $isEdit ? 'Save Article Changes' : 'Add Running Article' ?></button>
  </form>

  <!-- Existing Articles List -->
  <div class="lg:col-span-7 space-y-3">
    <?php foreach ($articles as $art): ?>
      <div class="wb-card p-4 flex flex-col sm:flex-row gap-4 items-start sm:items-center text-xs">
        <img src="<?= e(asset($art['image_path'] ?: 'assets/images/craft/craft-forge.jpg')) ?>" alt="" class="h-20 w-28 rounded-lg object-cover border border-white/10 shrink-0">
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2">
            <span class="wb-badge bg-forest/70 text-gold border border-gold/30"><?= e($art['category_label']) ?></span>
            <span class="<?= $art['is_active'] ? 'text-emerald-400' : 'text-silver' ?>"><?= $art['is_active'] ? 'Running' : 'Paused' ?></span>
            <span class="text-silver/60">#<?= (int) $art['display_order'] ?></span>
          </div>
          <h3 class="mt-1 font-serif text-lg text-champagne truncate"><?= e($art['title']) ?></h3>
          <p class="mt-0.5 text-silver line-clamp-2"><?= e($art['excerpt']) ?></p>
        </div>
        <div class="flex flex-wrap sm:flex-col gap-1.5 shrink-0">
          <a href="<?= e(url('/admin/website/articles?edit=' . $art['id'])) ?>" class="wb-btn-ghost py-1 px-2.5 text-[11px] text-center">Edit</a>
          <form action="<?= e(url('/admin/website/articles/' . $art['id'] . '/toggle')) ?>" method="post"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2.5 text-[11px] w-full"><?= $art['is_active'] ? 'Disable' : 'Enable' ?></button></form>
          <form action="<?= e(url('/admin/website/articles/' . $art['id'] . '/delete')) ?>" method="post" data-confirm="Remove this homepage article?"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2.5 text-[11px] text-red-300 w-full">Remove</button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>


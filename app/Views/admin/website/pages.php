<div class="mb-6">
  <span class="wb-label">Legal &amp; Brand Pages</span>
  <h1 class="wb-heading text-3xl font-semibold">Content Pages Manager</h1>
</div>

<div class="space-y-6">
  <?php foreach ($pages as $pg): ?>
    <form action="<?= e(url('/admin/website/pages/save')) ?>" method="post" data-warn-unsaved class="wb-card p-6 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $pg['id'] ?>">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-3">
        <div>
          <span class="text-xs font-mono text-gold">/page/<?= e($pg['slug']) ?></span>
          <h2 class="font-serif text-xl text-champagne"><?= e($pg['title']) ?></h2>
        </div>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_active" value="1" <?= $pg['is_active'] ? 'checked' : '' ?>> Published</label>
      </div>
      <div class="grid gap-3 sm:grid-cols-2 text-xs">
        <div><label class="block text-silver mb-1">Title</label><input type="text" name="title" value="<?= e($pg['title']) ?>" required class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Subtitle</label><input type="text" name="subtitle" value="<?= e($pg['subtitle']) ?>" class="wb-input text-xs"></div>
        <div class="sm:col-span-2"><label class="block text-silver mb-1">HTML Content</label><textarea name="body_html" rows="5" class="wb-input text-xs font-mono"><?= e($pg['body_html']) ?></textarea></div>
        <div><label class="block text-silver mb-1">SEO Title</label><input type="text" name="seo_title" value="<?= e($pg['seo_title']) ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">SEO Meta Description</label><input type="text" name="seo_description" value="<?= e($pg['seo_description']) ?>" class="wb-input text-xs"></div>
      </div>
      <button type="submit" class="wb-btn-secondary text-xs">Save Page</button>
    </form>
  <?php endforeach; ?>
</div>


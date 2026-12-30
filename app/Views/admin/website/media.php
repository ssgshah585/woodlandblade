<div class="mb-6">
  <span class="wb-label">Visual Assets</span>
  <h1 class="wb-heading text-3xl font-semibold">Media Library</h1>
</div>

<form action="<?= e(url('/admin/website/media/upload')) ?>" method="post" enctype="multipart/form-data" class="wb-card p-6 mb-6 flex flex-wrap items-end gap-4 text-xs">
  <?= csrf_field() ?>
  <div class="flex-1 min-w-[200px]">
    <label class="block text-silver mb-1">Upload Image (JPG, PNG, WEBP)</label>
    <input type="file" name="file" required accept="image/jpeg,image/png,image/webp" class="w-full rounded border border-white/15 bg-obsidian p-2 text-silver">
  </div>
  <div class="flex-1 min-w-[180px]">
    <label class="block text-silver mb-1">Alt Text / Caption</label>
    <input type="text" name="alt_text" placeholder="Descriptive alt text" class="wb-input text-xs">
  </div>
  <button type="submit" class="wb-btn-primary text-xs">Upload Asset</button>
</form>

<div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
  <?php foreach ($media as $m): ?>
    <div class="wb-card p-3 space-y-2 text-xs">
      <img src="<?= e(asset($m['thumbnail_path'] ?: $m['file_path'])) ?>" alt="<?= e($m['alt_text']) ?>" class="aspect-square w-full rounded object-cover bg-obsidian">
      <p class="truncate text-champagne" title="<?= e($m['original_name']) ?>"><?= e($m['original_name']) ?></p>
      <div class="flex justify-between items-center text-[10px]">
        <button type="button" data-copy-text="<?= e(asset($m['file_path'])) ?>" class="text-gold hover:underline">Copy URL</button>
        <form action="<?= e(url('/admin/website/media/delete/' . $m['id'])) ?>" method="post"><?= csrf_field() ?><button class="text-red-400 hover:underline">Delete</button></form>
      </div>
    </div>
  <?php endforeach; ?>
</div>


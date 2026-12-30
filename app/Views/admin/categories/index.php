<?php
$isEdit = !empty($editCategory);
$ec = $editCategory ?? [];
$action = $isEdit ? url('/admin/categories/update/' . $ec['id']) : url('/admin/categories/store');
?>
<div class="mb-6">
  <span class="wb-label">Catalog Hierarchy</span>
  <h1 class="wb-heading text-3xl font-semibold">Category &amp; Subcategory Management</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <div class="lg:col-span-4 wb-card p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-serif text-xl text-gold"><?= $isEdit ? 'Edit Category' : 'Add Category / Subcategory' ?></h2>
      <?php if ($isEdit): ?><a href="<?= e(url('/admin/categories')) ?>" class="text-xs text-silver hover:text-gold">Cancel Edit</a><?php endif; ?>
    </div>
    <form action="<?= e($action) ?>" method="post" enctype="multipart/form-data" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div><label class="block text-silver mb-1">Name *</label><input type="text" name="name" required value="<?= e($ec['name'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Slug (Optional)</label><input type="text" name="slug" value="<?= e($ec['slug'] ?? '') ?>" class="wb-input text-xs"></div>
      <div>
        <label class="block text-silver mb-1">Parent Category</label>
        <select name="parent_id" class="wb-select text-xs">
          <option value="">None (Top-Level Category)</option>
          <?php foreach ($categories as $c): if ($c['parent_id'] === null && !$c['is_archived'] && (int) $c['id'] !== (int) ($ec['id'] ?? 0)): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) ($ec['parent_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <div><label class="block text-silver mb-1">Description</label><textarea name="description" rows="2" class="wb-input text-xs"><?= e($ec['description'] ?? '') ?></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="block text-silver mb-1">Thumbnail</label><input type="file" name="thumbnail" accept="image/*" class="text-[11px] text-silver w-full"></div>
        <div><label class="block text-silver mb-1">Order</label><input type="number" name="display_order" value="<?= (int) ($ec['display_order'] ?? 0) ?>" class="wb-input text-xs"></div>
      </div>
      <div><label class="block text-silver mb-1">Banner Photo (Optional)</label><input type="file" name="banner" accept="image/*" class="text-[11px] text-silver w-full"></div>
      <div><label class="block text-silver mb-1">SEO Title</label><input type="text" name="seo_title" value="<?= e($ec['seo_title'] ?? '') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">SEO Description</label><input type="text" name="seo_description" value="<?= e($ec['seo_description'] ?? '') ?>" class="wb-input text-xs"></div>
      <div class="flex gap-4 pt-1">
        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" <?= !isset($ec['is_active']) || $ec['is_active'] ? 'checked' : '' ?>> Active</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" <?= !isset($ec['is_featured']) || $ec['is_featured'] ? 'checked' : '' ?>> Featured</label>
      </div>
      <button type="submit" class="wb-btn-primary w-full text-xs"><?= $isEdit ? 'Save Category Changes' : 'Create Category' ?></button>
    </form>
  </div>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3.5">Category</th><th class="p-3.5">Slug</th><th class="p-3.5 text-center">Products</th><th class="p-3.5">Status</th><th class="p-3.5 text-right">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($categories as $cat): ?>
          <tr>
            <td class="p-3.5">
              <span class="font-semibold text-champagne"><?= $cat['parent_name'] ? e($cat['parent_name']) . ' &rarr; ' : '' ?><?= e($cat['name']) ?></span>
            </td>
            <td class="p-3.5 text-silver"><?= e($cat['slug']) ?></td>
            <td class="p-3.5 text-center tabular-nums"><?= (int) $cat['product_count'] ?></td>
            <td class="p-3.5"><?= $cat['is_archived'] ? '<span class="text-red-300">Archived</span>' : ($cat['is_active'] ? '<span class="text-emerald-300">Active</span>' : '<span class="text-silver">Disabled</span>') ?></td>
            <td class="p-3.5 text-right whitespace-nowrap space-x-1">
              <a href="<?= e(url('/admin/categories?edit=' . $cat['id'])) ?>" class="wb-btn-ghost py-1 px-2 text-[11px] text-gold">Edit</a>
              <form action="<?= e(url('/admin/categories/toggle/' . $cat['id'])) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px]"><?= $cat['is_active'] ? 'Disable' : 'Enable' ?></button></form>
              <form action="<?= e(url('/admin/categories/delete/' . $cat['id'])) ?>" method="post" data-confirm="Delete or safely archive this category?" class="inline">
                <?= csrf_field() ?>
                <button class="wb-btn-ghost py-1 px-2 text-[11px] text-red-300">Archive</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

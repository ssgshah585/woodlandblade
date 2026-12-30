<?php
$isEdit = !empty($product);
$p = $product ?? [];
$action = $isEdit ? url('/admin/products/update/' . $p['id']) : url('/admin/products/store');
$restrictedCsv = implode(', ', (array) (json_decode((string) ($p['restricted_countries_json'] ?? '[]'), true) ?: []));
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label"><?= $isEdit ? 'Edit Product' : 'Create Product' ?></span>
    <h1 class="wb-heading text-3xl font-semibold"><?= e($isEdit ? $p['name'] : 'New Damascus Product') ?></h1>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <?php if ($isEdit): ?>
      <a href="<?= e(url('/product/' . $p['slug'])) ?>" target="_blank" class="wb-btn-ghost text-xs">View Live &nearr;</a>
      <form action="<?= e(url('/admin/products/delete/' . $p['id'])) ?>" method="post" data-confirm="Permanently delete &quot;<?= e($p['name']) ?>&quot;? Existing order records will remain safely intact." class="inline">
        <?= csrf_field() ?>
        <button type="submit" class="wb-btn-ghost text-xs border-red-500/35 text-red-400 hover:bg-red-950/50 hover:border-red-400">Delete Product</button>
      </form>
    <?php endif; ?>
    <a href="<?= e(url('/admin/products')) ?>" class="wb-btn-ghost text-xs">&larr; Back to Catalog</a>
  </div>
</div>

<form action="<?= e($action) ?>" method="post" enctype="multipart/form-data" data-warn-unsaved class="space-y-6">
  <?= csrf_field() ?>
  <input type="hidden" name="variants_submitted" value="1">

  <div class="grid gap-6 lg:grid-cols-12">
    <!-- Main Details -->
    <div class="lg:col-span-8 space-y-6">
      <div class="wb-card p-6 space-y-4">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Core Identity &amp; Description</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="block text-xs text-silver mb-1">Product Name *</label>
            <input type="text" name="name" required value="<?= e(old('name', $p['name'] ?? '')) ?>" class="wb-input">
          </div>
          <div>
            <label class="block text-xs text-silver mb-1">SKU (Unique) *</label>
            <input type="text" name="sku" required value="<?= e(old('sku', $p['sku'] ?? '')) ?>" class="wb-input uppercase">
          </div>
          <div>
            <label class="block text-xs text-silver mb-1">URL Slug (Auto-generated if blank)</label>
            <input type="text" name="slug" value="<?= e(old('slug', $p['slug'] ?? '')) ?>" class="wb-input">
          </div>
          <div>
            <label class="block text-xs text-silver mb-1">Primary Category *</label>
            <select name="category_id" required class="wb-select">
              <?php foreach ($categories as $c): if ($c['parent_id'] === null): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) old('category_id', $p['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endif; endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs text-silver mb-1">Subcategory (Optional)</label>
            <select name="subcategory_id" class="wb-select">
              <option value="">None</option>
              <?php foreach ($categories as $c): if ($c['parent_id'] !== null): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) old('subcategory_id', $p['subcategory_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['parent_name'] . ' -> ' . $c['name']) ?></option>
              <?php endif; endforeach; ?>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Short Description</label>
          <textarea name="short_description" rows="2" class="wb-input text-xs"><?= e(old('short_description', $p['short_description'] ?? '')) ?></textarea>
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Full Editorial Description (HTML supported)</label>
          <textarea name="description" rows="5" class="wb-input text-xs"><?= e(old('description', $p['description'] ?? '')) ?></textarea>
        </div>
      </div>

      <!-- Technical Specifications -->
      <div class="wb-card p-6 space-y-4">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Blade &amp; Craft Specifications</h2>
        <div class="grid gap-4 sm:grid-cols-3">
          <div><label class="block text-xs text-silver mb-1">Blade Material</label><input type="text" name="blade_material" value="<?= e($p['blade_material'] ?? '1095 / 15N20 Damascus Steel') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Handle Material</label><input type="text" name="handle_material" value="<?= e($p['handle_material'] ?? 'Stabilized Walnut') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Blade Length</label><input type="text" name="blade_length" value="<?= e($p['blade_length'] ?? '5.0 in') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Overall Length</label><input type="text" name="overall_length" value="<?= e($p['overall_length'] ?? '9.5 in') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Blade Thickness</label><input type="text" name="blade_thickness" value="<?= e($p['blade_thickness'] ?? '4.0 mm') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Weight (Grams)</label><input type="number" name="weight_grams" value="<?= (int) ($p['weight_grams'] ?? 450) ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Sheath / Cover</label><input type="text" name="sheath_info" value="<?= e($p['sheath_info'] ?? 'Hand-Stitched Full-Grain Leather') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Finish</label><input type="text" name="finish_info" value="<?= e($p['finish_info'] ?? 'Deep Acid-Etched Raindrop') ?>" class="wb-input text-xs"></div>
          <div><label class="block text-xs text-silver mb-1">Product Type</label><input type="text" name="product_type" value="<?= e($p['product_type'] ?? 'Damascus Blade') ?>" class="wb-input text-xs"></div>
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Care Instructions</label>
          <textarea name="care_instructions" rows="2" class="wb-input text-xs"><?= e($p['care_instructions'] ?? '') ?></textarea>
        </div>
      </div>

      <!-- Product Variants & Images -->
      <div class="wb-card p-6 space-y-4">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Product Images, Video &amp; Gallery</h2>
        <div>
          <label class="block text-xs text-silver mb-2">Upload Multiple Images (JPG, PNG, WEBP — Drag &amp; drop or choose files)</label>
          <input id="prod-img-upload" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" onchange="const prev=document.getElementById('prod-img-preview');prev.innerHTML='';Array.from(this.files).forEach(f=>{const r=new FileReader();r.onload=e=>{const im=document.createElement('img');im.src=e.target.result;im.className='h-16 w-16 rounded object-cover border border-gold/40';prev.appendChild(im);};r.readAsDataURL(f);});" class="w-full rounded-xl border border-dashed border-gold/40 bg-obsidian/70 p-4 text-xs text-silver">
          <div id="prod-img-preview" class="mt-2 flex flex-wrap gap-2"></div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 border-t border-white/10 pt-3">
          <div><label class="block text-xs text-silver mb-1">Optional Product Video File (MP4/WebM)</label><input type="file" name="video_file" accept="video/mp4,video/webm" class="w-full rounded border border-white/15 bg-obsidian p-2 text-[11px] text-silver"></div>
          <div><label class="block text-xs text-silver mb-1">Or Video URL</label><input type="text" name="video_url" value="<?= e($p['video_url'] ?? '') ?>" placeholder="https://... or uploads/videos/..." class="wb-input text-xs"></div>
        </div>
        <?php if (!empty($p['images'])): ?>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <?php foreach ($p['images'] as $img): ?>
              <div class="rounded-xl border <?= $img['is_primary'] ? 'border-gold' : 'border-white/15' ?> bg-obsidian p-2 text-[11px]">
                <img src="<?= e(asset($img['image_path'])) ?>" alt="" class="aspect-square w-full rounded object-cover">
                <div class="mt-2 flex justify-between items-center gap-1">
                  <?php if ($img['is_primary']): ?>
                    <span class="text-gold font-semibold">Primary</span>
                  <?php else: ?>
                    <button formaction="<?= e(url('/admin/products/image/primary/' . $img['id'])) ?>" formmethod="post" class="text-silver hover:text-gold">Primary</button>
                  <?php endif; ?>
                  <div class="flex gap-1">
                    <button formaction="<?= e(url('/admin/products/image/move/' . $img['id'])) ?>" formmethod="post" name="dir" value="up" title="Move Earlier" class="px-1 text-silver hover:text-gold">&larr;</button>
                    <button formaction="<?= e(url('/admin/products/image/move/' . $img['id'])) ?>" formmethod="post" name="dir" value="down" title="Move Later" class="px-1 text-silver hover:text-gold">&rarr;</button>
                  </div>
                  <button formaction="<?= e(url('/admin/products/image/delete/' . $img['id'])) ?>" formmethod="post" class="text-red-400 hover:underline">Del</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="wb-card p-6 space-y-3">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Variants / Options</h2>
        <?php $variants = $p['variants'] ?? [[]]; if (empty($variants)) $variants = [[]]; foreach ([0,1,2] as $vi): $v = $variants[$vi] ?? []; ?>
          <div class="grid grid-cols-4 gap-2">
            <input type="text" name="variant_name[]" value="<?= e($v['variant_name'] ?? '') ?>" placeholder="Option (e.g. Left-Hand Sheath)" class="wb-input text-xs">
            <input type="text" name="variant_sku[]" value="<?= e($v['sku'] ?? '') ?>" placeholder="Variant SKU" class="wb-input text-xs uppercase">
            <input type="number" step="0.01" name="variant_price_adj[]" value="<?= e($v['price_adjustment'] ?? '0') ?>" placeholder="+/- Price" class="wb-input text-xs">
            <input type="number" name="variant_stock[]" value="<?= e($v['stock_quantity'] ?? '5') ?>" placeholder="Stock" class="wb-input text-xs">
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Pricing, Cost, Stock, Compliance & SEO -->
    <div class="lg:col-span-4 space-y-6">
      <div class="wb-card p-6 space-y-4">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Pricing &amp; P&amp;L Cost</h2>
        <div>
          <label class="block text-xs text-silver mb-1">Selling Price (USD) *</label>
          <input type="number" step="0.01" name="selling_price" required value="<?= e(old('selling_price', $p['selling_price'] ?? '195.00')) ?>" class="wb-input">
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Unit Cost Price (USD — Used for COGS) *</label>
          <input type="number" step="0.01" name="cost_price" required value="<?= e(old('cost_price', $p['cost_price'] ?? '75.00')) ?>" class="wb-input">
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Sale Price (Optional)</label>
          <input type="number" step="0.01" name="sale_price" value="<?= e(old('sale_price', $p['sale_price'] ?? '')) ?>" class="wb-input">
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="block text-[11px] text-silver mb-1">Sale Starts</label><input type="datetime-local" name="sale_starts_at" value="<?= !empty($p['sale_starts_at']) ? e(str_replace(' ', 'T', substr($p['sale_starts_at'], 0, 16))) : '' ?>" class="wb-input text-[11px]"></div>
          <div><label class="block text-[11px] text-silver mb-1">Sale Ends</label><input type="datetime-local" name="sale_ends_at" value="<?= !empty($p['sale_ends_at']) ? e(str_replace(' ', 'T', substr($p['sale_ends_at'], 0, 16))) : '' ?>" class="wb-input text-[11px]"></div>
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Wholesale Price (Optional)</label>
          <input type="number" step="0.01" name="wholesale_price" value="<?= e(old('wholesale_price', $p['wholesale_price'] ?? '')) ?>" class="wb-input">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs text-silver mb-1">Stock Qty *</label>
            <input type="number" name="stock_quantity" required value="<?= (int) old('stock_quantity', $p['stock_quantity'] ?? 10) ?>" class="wb-input">
          </div>
          <div>
            <label class="block text-xs text-silver mb-1">Low-Stock Alert</label>
            <input type="number" name="low_stock_threshold" value="<?= (int) old('low_stock_threshold', $p['low_stock_threshold'] ?? 5) ?>" class="wb-input">
          </div>
        </div>
      </div>

      <div class="wb-card p-6 space-y-3 text-xs">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Visibility &amp; Compliance</h2>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" <?= !isset($p['is_active']) || $p['is_active'] ? 'checked' : '' ?>> Active on Storefront</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" <?= !empty($p['is_featured']) ? 'checked' : '' ?>> Featured Collection</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_best_seller" value="1" <?= !empty($p['is_best_seller']) ? 'checked' : '' ?>> Marked Best Seller</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="age_restricted" value="1" <?= !isset($p['age_restricted']) || $p['age_restricted'] ? 'checked' : '' ?>> 18+ Age Confirmation Required</label>
        <div class="pt-2">
          <label class="block text-silver mb-1">Restricted Countries (ISO codes, e.g. GB, AU)</label>
          <input type="text" name="restricted_countries" value="<?= e($restrictedCsv) ?>" placeholder="Optional comma-separated codes" class="wb-input text-xs uppercase">
        </div>
      </div>

      <div class="wb-card p-6 space-y-3 text-xs">
        <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">SEO Metadata</h2>
        <div><label class="block text-silver mb-1">SEO Title</label><input type="text" name="seo_title" value="<?= e($p['seo_title'] ?? '') ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">SEO Description</label><textarea name="seo_description" rows="2" class="wb-input text-xs"><?= e($p['seo_description'] ?? '') ?></textarea></div>
        <div><label class="block text-silver mb-1">Tags</label><input type="text" name="tags" value="<?= e($p['tags'] ?? '') ?>" class="wb-input text-xs"></div>
      </div>

      <button type="submit" class="wb-btn-primary wb-sheen w-full py-3.5 text-xs"><?= $isEdit ? 'Save Product Changes' : 'Create Product' ?></button>
    </div>
  </div>
</form>


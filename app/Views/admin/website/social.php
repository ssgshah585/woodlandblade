<?php
$barEnabled = ($settings['social_bar_enabled'] ?? '1') === '1';
$barShowLabels = ($settings['social_bar_show_labels'] ?? '1') === '1';
$barHeading = trim((string) ($settings['social_bar_heading'] ?? 'Explore Our Stores')) ?: 'Explore Our Stores';
$selectedBarKeys = is_array($barKeys ?? null) ? $barKeys : ['instagram', 'facebook', 'pinterest', 'etsy'];
?>
<div class="mb-6">
  <span class="wb-label">Brand Channels &amp; Marketplaces</span>
  <h1 class="wb-heading text-3xl font-semibold">Social Media, Etsy Store &amp; External Platforms</h1>
  <p class="text-xs text-silver mt-1">Manage your official Instagram, Facebook, Pinterest, Etsy Store, and marketplace URLs displayed below the website navigation menu, footer, and contact page.</p>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Bulk Update Existing Platforms & Below-Navigation Strip Controls -->
  <form action="<?= e(url('/admin/website/social/save')) ?>" method="post" class="lg:col-span-8 wb-card p-6 space-y-5 text-xs">
    <?= csrf_field() ?>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 pb-3">
      <div>
        <h2 class="font-serif text-xl text-gold">Configured Channels &amp; Header Strip</h2>
        <p class="text-[11px] text-silver/80 mt-0.5">Enable platforms, set display order, and choose whether they appear in the luxury strip directly beneath the navigation bar.</p>
      </div>
      <button type="submit" class="wb-btn-primary text-xs">Save All Platforms</button>
    </div>

    <!-- Below-Navigation Strip Appearance Settings -->
    <div class="rounded-xl border border-gold/25 bg-forest-dark/25 p-4 space-y-3">
      <p class="wb-label text-[10px]">Below-Navigation Strip Controls</p>
      <div class="grid gap-3 sm:grid-cols-2">
        <label class="flex items-center gap-2.5 rounded-lg border border-white/10 bg-obsidian/60 px-3 py-2.5 cursor-pointer">
          <input type="checkbox" name="social_bar_enabled" value="1" <?= $barEnabled ? 'checked' : '' ?> class="rounded border-gold text-gold">
          <div>
            <span class="block font-semibold text-champagne">Show Strip Below Menu Bar</span>
            <span class="block text-[10px] text-silver/75">Displays featured social &amp; Etsy strip under main nav</span>
          </div>
        </label>
        <label class="flex items-center gap-2.5 rounded-lg border border-white/10 bg-obsidian/60 px-3 py-2.5 cursor-pointer">
          <input type="checkbox" name="social_bar_show_labels" value="1" <?= $barShowLabels ? 'checked' : '' ?> class="rounded border-gold text-gold">
          <div>
            <span class="block font-semibold text-champagne">Show Names Next to Icons</span>
            <span class="block text-[10px] text-silver/75">Uncheck for minimalist icons with hover tooltips</span>
          </div>
        </label>
      </div>
      <div>
        <label class="block text-[11px] text-silver mb-1">Strip Heading Text (e.g. Explore Our Stores / Connect With Us)</label>
        <input type="text" name="social_bar_heading" value="<?= e($barHeading) ?>" maxlength="80" placeholder="Explore Our Stores" class="wb-input text-xs">
      </div>
    </div>

    <div class="space-y-3">
      <?php foreach ($platforms as $pl):
          $pKey = (string) ($pl['platform_key'] ?? '');
          $inHeaderBar = in_array($pKey, $selectedBarKeys, true);
      ?>
        <div class="rounded-xl border <?= $pl['is_enabled'] ? 'border-gold/30 bg-obsidian/70' : 'border-white/10 bg-obsidian/40 opacity-70' ?> p-4 space-y-2.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-3">
              <label class="flex items-center gap-2 shrink-0 cursor-pointer">
                <input type="checkbox" name="enabled[]" value="<?= (int) $pl['id'] ?>" <?= $pl['is_enabled'] ? 'checked' : '' ?> class="rounded border-gold text-gold">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full border border-gold/30 bg-graphite text-gold">
                  <?= social_brand_icon($pKey, 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-semibold text-champagne"><?= e($pl['name']) ?></span>
              </label>
              <span class="wb-badge <?= $pl['platform_type'] === 'marketplace' ? 'bg-forest text-gold border border-gold/40' : 'bg-white/10 text-silver' ?> shrink-0">
                <?= e(ucfirst($pl['platform_type'])) ?>
              </span>
            </div>
            <div class="flex items-center gap-3">
              <label class="inline-flex items-center gap-1.5 rounded-full border border-gold/25 bg-obsidian/80 px-2.5 py-1 text-[10px] text-gold cursor-pointer" title="Include in luxury strip right below the website menu bar">
                <input type="checkbox" name="bar_keys[]" value="<?= e($pKey) ?>" <?= $inHeaderBar ? 'checked' : '' ?> class="rounded border-gold text-gold">
                <span>Show Below Nav</span>
              </label>
              <?php if (!$pl['is_system']): ?>
                <button type="submit" formaction="<?= e(url('/admin/website/social/platform/' . $pl['id'] . '/delete')) ?>" formmethod="post" class="text-red-300 hover:underline px-1 shrink-0">Delete</button>
              <?php endif; ?>
            </div>
          </div>
          <div class="grid gap-2 sm:grid-cols-12 items-center">
            <div class="sm:col-span-3">
              <label class="block text-[10px] uppercase text-silver/70 mb-0.5">Display Name</label>
              <input type="text" name="names[<?= (int) $pl['id'] ?>]" value="<?= e($pl['name']) ?>" class="wb-input text-xs" placeholder="Label">
            </div>
            <div class="sm:col-span-7">
              <label class="block text-[10px] uppercase text-silver/70 mb-0.5">Official Store / Profile URL</label>
              <input type="url" name="urls[<?= (int) $pl['id'] ?>]" value="<?= e($pl['url']) ?>" placeholder="https://..." class="wb-input text-xs">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[10px] uppercase text-silver/70 mb-0.5">Order</label>
              <input type="number" name="orders[<?= (int) $pl['id'] ?>]" value="<?= (int) $pl['display_order'] ?>" class="wb-input text-xs text-center" title="Display Order">
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="wb-btn-primary wb-sheen text-xs">Save Platform Changes</button>
  </form>

  <!-- Add New Platform (Etsy, Amazon, eBay, Custom) -->
  <form action="<?= e(url('/admin/website/social/platform/add')) ?>" method="post" class="lg:col-span-4 wb-card p-6 space-y-3 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Add Other Platform</h2>
    <div><label class="block text-silver mb-1">Platform Name *</label><input type="text" name="name" required placeholder="e.g. Etsy Store, Amazon, X, Threads" class="wb-input text-xs"></div>
    <div>
      <label class="block text-silver mb-1">Platform Type</label>
      <select name="platform_type" class="wb-select text-xs">
        <option value="marketplace">Online Marketplace (Etsy, Amazon, eBay)</option>
        <option value="social">Social Media</option>
        <option value="messaging">Messaging / Community</option>
        <option value="other">Other Platform</option>
      </select>
    </div>
    <div><label class="block text-silver mb-1">Profile / Storefront URL</label><input type="url" name="url" placeholder="https://www.etsy.com/shop/..." class="wb-input text-xs"></div>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="block text-silver mb-1">Short Badge</label><input type="text" name="badge_text" placeholder="Etsy" maxlength="10" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Order</label><input type="number" name="display_order" value="10" class="wb-input text-xs"></div>
    </div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_enabled" value="1" checked> Enabled Immediately</label>
    <button type="submit" class="wb-btn-secondary w-full text-xs">Add Platform</button>
  </form>
</div>

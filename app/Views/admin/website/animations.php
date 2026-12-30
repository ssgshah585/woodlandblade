<?php
$s = $settings ?? [];
$speedVal = max(10, min(100, (int) ($s['showcase_speed_factor'] ?? 48)));
$styleVal = $s['showcase_style'] ?? 'orbital_mirror';
$intensityVal = $s['anim_intensity'] ?? 'luxury';

$previewConfig = [
    'style' => $styleVal,
    'speedFactor' => $speedVal,
    'autoRotate' => ($s['showcase_auto_rotate'] ?? '1') === '1',
    'reflection' => ($s['showcase_reflection'] ?? '1') === '1',
    'floatMotion' => ($s['showcase_float_motion'] ?? '1') === '1',
    'rotation3d' => ($s['showcase_rotation_3d'] ?? '1') === '1',
    'intensity' => $intensityVal,
];
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div>
    <span class="wb-label">Luxury Motion &amp; Showroom Studio</span>
    <h1 class="wb-heading text-3xl font-semibold">3D Mirror Showcase &amp; Website Animations</h1>
    <p class="text-xs text-silver mt-1">Configure the floating 3D obsidian mirror showcase, curated showcase blades, animation physics, and whole-website entrance transitions with live pre-publish preview.</p>
  </div>
  <div class="flex items-center gap-3">
    <a id="anim-draft-preview-link" href="<?= e(url('/?anim_draft=1')) ?>" target="_blank" rel="noopener noreferrer" class="wb-btn-secondary text-xs">
      <?= icon('eye', 'w-4 h-4') ?> Preview Live Homepage Draft &nearr;
    </a>
  </div>
</div>

<!-- LIVE INTERACTIVE PREVIEW STAGE + CONTROL SETTINGS -->
<div class="grid gap-6 lg:grid-cols-12 items-start mb-8">
  <!-- Settings Panel (5 cols) -->
  <div class="lg:col-span-5 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Animation &amp; Showcase Controls</h2>
    <form id="anim-studio-form" action="<?= e(url('/admin/website/animations/save')) ?>" method="post" class="space-y-4 text-xs">
      <?= csrf_field() ?>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="flex items-center gap-2.5 rounded-xl border border-gold/25 bg-obsidian/70 p-3 cursor-pointer">
          <input type="checkbox" name="showcase_enabled" value="1" <?= ($s['showcase_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
          <div>
            <span class="block font-semibold text-champagne">3D Hero Showcase</span>
            <span class="text-[10px] text-silver">Show on hero right side</span>
          </div>
        </label>

        <label class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-obsidian/70 p-3 cursor-pointer">
          <input type="checkbox" name="showcase_reflection" value="1" <?= ($s['showcase_reflection'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
          <div>
            <span class="block font-semibold text-champagne">Mirror Reflections</span>
            <span class="text-[10px] text-silver">Glossy optical floor</span>
          </div>
        </label>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-silver mb-1">Showcase Style</label>
          <select name="showcase_style" class="wb-select text-xs">
            <option value="orbital_mirror" <?= $styleVal === 'orbital_mirror' ? 'selected' : '' ?>>Orbital 3D Mirror Ring</option>
            <option value="floating_arc" <?= $styleVal === 'floating_arc' ? 'selected' : '' ?>>Amphitheater Floating Arc</option>
            <option value="royal_pedestal" <?= $styleVal === 'royal_pedestal' ? 'selected' : '' ?>>Royal Pedestal Turntable</option>
          </select>
        </div>
        <div>
          <label class="block text-silver mb-1">Animation Intensity</label>
          <select name="anim_intensity" class="wb-select text-xs">
            <option value="subtle" <?= $intensityVal === 'subtle' ? 'selected' : '' ?>>Subtle (Ultra-Minimal)</option>
            <option value="luxury" <?= $intensityVal === 'luxury' ? 'selected' : '' ?>>Luxury (Recommended)</option>
            <option value="dramatic" <?= $intensityVal === 'dramatic' ? 'selected' : '' ?>>Dramatic Showroom</option>
          </select>
        </div>
      </div>

      <div class="rounded-xl border border-white/10 bg-obsidian/60 p-3.5">
        <div class="flex items-center justify-between mb-1.5">
          <label for="showcase-speed-range" class="font-medium text-champagne">Carousel Rotation Speed</label>
          <span id="showcase-speed-readout" class="rounded bg-gold/15 px-2 py-0.5 text-[11px] font-bold text-gold tabular-nums"><?= $speedVal ?>%</span>
        </div>
        <input id="showcase-speed-range" type="range" name="showcase_speed_factor" min="10" max="100" step="2" value="<?= $speedVal ?>" class="w-full accent-gold cursor-pointer">
        <div class="flex justify-between text-[10px] text-silver/70 mt-1">
          <span>Museum Drift (10%)</span>
          <span>Showroom (48%)</span>
          <span>Dynamic (100%)</span>
        </div>
      </div>

      <div class="space-y-2 border-t border-white/10 pt-3">
        <p class="wb-label mb-1">Motion Effects &amp; Interactions</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="showcase_auto_rotate" value="1" <?= ($s['showcase_auto_rotate'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            Auto-Rotate 3D Carousel
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="showcase_float_motion" value="1" <?= ($s['showcase_float_motion'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            Slow Levitation Float
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="showcase_rotation_3d" value="1" <?= ($s['showcase_rotation_3d'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            3D Perspective Breathing
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="anim_entrances_enabled" value="1" <?= ($s['anim_entrances_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            Section &amp; Word Reveals
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="anim_parallax" value="1" <?= ($s['anim_parallax'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            Scroll Depth Parallax
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="anim_card_tilt" value="1" <?= ($s['anim_card_tilt'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            3D Card Hover Tilt
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="anim_magnetic_buttons" value="1" <?= ($s['anim_magnetic_buttons'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            Magnetic Hover Buttons
          </label>
          <label class="flex items-center gap-2 text-silver cursor-pointer">
            <input type="checkbox" name="anim_cursor_glow" value="1" <?= ($s['anim_cursor_glow'] ?? '1') === '1' ? 'checked' : '' ?> class="accent-gold">
            Ambient Cursor Spotlight
          </label>
        </div>
      </div>

      <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Publish Animation Settings</button>
    </form>
  </div>

  <!-- Live Interactive 3D Mirror Stage Preview (7 cols) -->
  <div class="lg:col-span-7 wb-card p-5 sm:p-6 bg-obsidian border-gold/30 overflow-hidden">
    <div class="flex items-center justify-between gap-3 mb-2">
      <div>
        <span class="wb-label">Live Real-Time Showroom Preview</span>
        <p class="text-[11px] text-silver mt-0.5">Adjust sliders or checkboxes on the left to inspect motion before publishing.</p>
      </div>
      <span id="anim-preview-status-pill" class="rounded-full border border-emerald-500/40 bg-forest-dark/70 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-300">
        Live Sync
      </span>
    </div>

    <div id="admin-showcase-preview-box" class="relative rounded-2xl border border-white/10 bg-obsidian/95 px-3 py-6 overflow-hidden">
      <div class="damascus-pattern pointer-events-none absolute inset-0 opacity-50"></div>
      <?= \App\Core\View::partial('partials/hero_mirror_showcase', [
          'showcaseProducts' => $previewProducts,
          'animConfig' => $previewConfig,
          'isAdminPreview' => true,
      ]) ?>
    </div>
  </div>
</div>

<!-- HERO SHOWCASE PRODUCT SELECTOR & ORDERING -->
<div class="grid gap-6 lg:grid-cols-12 items-start mb-8">
  <div class="lg:col-span-4 wb-card p-6">
    <h2 class="font-serif text-xl text-gold mb-2">Add Blade to 3D Showcase</h2>
    <p class="text-[11px] text-silver mb-4">Choose swords, daggers, axes, pocket knives, or hunting knives to rotate inside the homepage 3D mirror stage.</p>
    <form action="<?= e(url('/admin/website/animations/showcase/add')) ?>" method="post" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div>
        <label class="block text-silver mb-1">Select Product *</label>
        <select name="product_id" required class="wb-select text-xs">
          <option value="">-- Choose Damascus Blade --</option>
          <?php foreach ($candidates as $cp): ?>
            <option value="<?= (int) $cp['id'] ?>">
              [<?= e($cp['category_name']) ?>] <?= e($cp['name']) ?> ($<?= number_format((float) $cp['selling_price'], 0) ?>)<?= (int) $cp['in_showcase'] > 0 ? ' ✓ In Showcase' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-silver mb-1">Custom Showcase Badge Label (Optional)</label>
        <input type="text" name="custom_label" maxlength="80" placeholder="e.g. Signature Broadsword" class="wb-input text-xs">
      </div>
      <div>
        <label class="block text-silver mb-1">Display Order</label>
        <input type="number" name="display_order" min="0" value="<?= count($showcaseItems) + 1 ?>" class="wb-input text-xs">
      </div>
      <button type="submit" class="wb-btn-primary w-full text-xs">Add to 3D Mirror Stage</button>
    </form>
  </div>

  <div class="lg:col-span-8 wb-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <h2 class="font-serif text-xl text-gold">Hero 3D Mirror Showcase Sequence (<?= count($showcaseItems) ?>)</h2>
        <p class="text-[11px] text-silver">Uncheck Active to temporarily hide a blade, adjust numeric order, or customize its stage badge.</p>
      </div>
    </div>

    <?php if (empty($showcaseItems)): ?>
      <p class="text-xs text-silver">No showcase items added yet (storefront automatically falls back to top featured products).</p>
    <?php else: ?>
      <form id="showcase-order-form" action="<?= e(url('/admin/website/animations/showcase/order')) ?>" method="post" class="space-y-3">
        <?= csrf_field() ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-[10px] uppercase tracking-wider text-gold border-b border-white/10">
              <tr>
                <th class="py-2 pr-3">Blade</th>
                <th class="py-2 pr-3">Custom Badge</th>
                <th class="py-2 pr-3 w-20">Order</th>
                <th class="py-2 pr-3 w-16 text-center">Active</th>
                <th class="py-2 text-right">Remove</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
              <?php foreach ($showcaseItems as $si): ?>
                <tr>
                  <td class="py-2.5 pr-3">
                    <div class="flex items-center gap-2.5">
                      <img src="<?= e(asset($si['primary_image'] ?: 'assets/images/products/hunting-knife.jpg')) ?>" alt="" class="h-10 w-12 rounded object-cover border border-white/10 shrink-0">
                      <div>
                        <p class="font-semibold text-champagne"><?= e($si['name']) ?></p>
                        <p class="text-[10px] text-silver"><?= e($si['category_name']) ?> · <?= e(money($si['selling_price'])) ?></p>
                      </div>
                    </div>
                  </td>
                  <td class="py-2.5 pr-3">
                    <input type="text" name="labels[<?= (int) $si['id'] ?>]" value="<?= e($si['custom_label'] ?? '') ?>" placeholder="<?= e($si['category_name']) ?>" class="wb-input py-1.5 text-xs">
                  </td>
                  <td class="py-2.5 pr-3">
                    <input type="number" name="orders[<?= (int) $si['id'] ?>]" value="<?= (int) $si['display_order'] ?>" class="wb-input py-1.5 text-xs text-center tabular-nums">
                  </td>
                  <td class="py-2.5 pr-3 text-center">
                    <input type="checkbox" name="active_ids[]" value="<?= (int) $si['id'] ?>" <?= (int) $si['is_active'] === 1 ? 'checked' : '' ?> class="accent-gold">
                  </td>
                  <td class="py-2.5 text-right">
                    <button
                      type="button"
                      onclick="if(confirm('Remove from 3D Showcase?')){const f=document.getElementById('rm-sc-<?= (int) $si['id'] ?>'); if(f) f.submit();}"
                      class="rounded border border-red-500/30 px-2.5 py-1 text-[11px] text-red-300 hover:bg-red-950/50"
                    >
                      Remove
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="pt-2 flex justify-end">
          <button type="submit" class="wb-btn-secondary text-xs">Save Showcase Order &amp; Labels</button>
        </div>
      </form>

      <?php foreach ($showcaseItems as $si): ?>
        <form id="rm-sc-<?= (int) $si['id'] ?>" action="<?= e(url('/admin/website/animations/showcase/remove/' . (int) $si['id'])) ?>" method="post" class="hidden">
          <?= csrf_field() ?>
        </form>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- HOMEPAGE FEATURED PRODUCTS ORDERING & SELECTION -->
<div class="wb-card p-6">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
      <h2 class="font-serif text-xl text-gold">Homepage Featured Damascus Collection Order</h2>
      <p class="text-[11px] text-silver">Select which blades appear in the Featured Damascus Collection section and set their exact display order (lower number = appears first).</p>
    </div>
  </div>
  <form action="<?= e(url('/admin/website/animations/featured/save')) ?>" method="post">
    <?= csrf_field() ?>
    <div class="overflow-x-auto max-h-[420px] overflow-y-auto border border-white/10 rounded-xl">
      <table class="w-full text-xs text-left">
        <thead class="sticky top-0 bg-graphite text-[10px] uppercase tracking-wider text-gold border-b border-white/10 z-10">
          <tr>
            <th class="py-2.5 px-3">Product</th>
            <th class="py-2.5 px-3">Category</th>
            <th class="py-2.5 px-3">Price</th>
            <th class="py-2.5 px-3 w-24 text-center">Featured</th>
            <th class="py-2.5 px-3 w-28">Order Priority</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/10">
          <?php foreach ($featuredList as $fp): ?>
            <tr class="<?= (int) $fp['is_featured'] === 1 ? 'bg-forest-dark/20' : '' ?>">
              <td class="py-2 px-3">
                <div class="flex items-center gap-2.5">
                  <img src="<?= e(asset($fp['primary_image'] ?: 'assets/images/products/hunting-knife.jpg')) ?>" alt="" class="h-8 w-10 rounded object-cover border border-white/10 shrink-0">
                  <span class="font-medium text-champagne"><?= e($fp['name']) ?></span>
                </div>
              </td>
              <td class="py-2 px-3 text-silver"><?= e($fp['category_name']) ?></td>
              <td class="py-2 px-3 text-champagne tabular-nums"><?= e(money($fp['selling_price'])) ?></td>
              <td class="py-2 px-3 text-center">
                <input type="checkbox" name="featured_ids[]" value="<?= (int) $fp['id'] ?>" <?= (int) $fp['is_featured'] === 1 ? 'checked' : '' ?> class="accent-gold">
              </td>
              <td class="py-2 px-3">
                <input type="number" name="featured_orders[<?= (int) $fp['id'] ?>]" min="0" value="<?= (int) $fp['featured_order'] ?>" class="wb-input py-1 text-xs text-center tabular-nums">
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="mt-4 flex justify-end">
      <button type="submit" class="wb-btn-primary text-xs">Save Featured Ordering</button>
    </div>
  </form>
</div>

<script src="<?= e(asset('assets/js/showcase.min.js')) ?>" defer></script>


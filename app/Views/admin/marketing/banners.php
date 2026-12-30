<?php
$isEdit = !empty($editBanner);
$eb = $editBanner ?? [];
$action = $isEdit ? url('/admin/marketing/banners/update/' . $eb['id']) : url('/admin/marketing/banners/store');
$msgsText = "BLACK FRIDAY SALE — UP TO 25% OFF SELECTED PRODUCTS\nNEW DAMASCUS SWORD COLLECTION NOW AVAILABLE\nEXCLUSIVE HANDCRAFTED COLLECTION — EXPLORE NOW";
if ($isEdit && !empty($eb['messages_json'])) {
    $decoded = json_decode((string) $eb['messages_json'], true);
    if (is_array($decoded)) {
        $msgsText = implode("\n", $decoded);
    }
}
$speedVal = (int) ($eb['scroll_speed_pps'] ?? 65);
?>
<div class="mb-6">
  <span class="wb-label">Header Ticker &amp; Promotional Banners</span>
  <h1 class="wb-heading text-3xl font-semibold">Running Header Banners &amp; Sale Promotions</h1>
  <p class="text-xs text-silver mt-1">Manage the running announcement banner inside your site header (text, scroll speed in px/sec, colors, scheduling) as well as homepage promotional hero banners.</p>
  <p class="mt-2 inline-flex items-center gap-2 rounded-lg border border-gold/25 bg-forest-dark/40 px-3 py-1.5 text-[11px] text-champagne">
    Only one active banner renders per storefront position (prioritized by display order, then newest updated) so stacked tickers never clutter the header.
  </p>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <div class="lg:col-span-5 wb-card p-6">
    <div class="flex items-center justify-between mb-3">
      <h2 class="font-serif text-xl text-gold"><?= $isEdit ? 'Edit Running Banner' : 'Create Running Banner' ?></h2>
      <?php if ($isEdit): ?><a href="<?= e(url('/admin/marketing/banners')) ?>" class="text-xs text-silver hover:text-gold">Cancel Edit</a><?php endif; ?>
    </div>
    <div id="banner-live-preview" class="mb-4 rounded-lg px-4 py-2.5 text-center uppercase tracking-[0.18em] truncate border border-gold/25"></div>
    <form id="banner-creator-form" action="<?= e($action) ?>" method="post" class="space-y-3 text-xs">
      <?= csrf_field() ?>
      <div><label class="block text-silver mb-1">Banner Label *</label><input type="text" name="title" required value="<?= e($eb['title'] ?? 'Header Running Banner') ?>" class="wb-input text-xs"></div>
      <div>
        <label class="block text-silver mb-1">Banner Text Lines (One message per line) *</label>
        <textarea name="messages_text" rows="3" required class="wb-input text-xs"><?= e($msgsText) ?></textarea>
      </div>
      <div class="grid grid-cols-3 gap-2">
        <div><label class="block text-silver mb-1">Separator</label><input type="text" name="separator_symbol" value="<?= e($eb['separator_symbol'] ?? '•') ?>" class="wb-input text-xs text-center"></div>
        <div><label class="block text-silver mb-1">Text Color</label><input type="color" name="text_color" value="<?= e($eb['text_color'] ?? '#F2EDE4') ?>" class="h-9 w-full rounded border border-white/15 bg-obsidian"></div>
        <div><label class="block text-silver mb-1">Background</label><input type="color" name="bg_color" value="<?= e($eb['bg_color'] ?? '#183A2C') ?>" class="h-9 w-full rounded border border-white/15 bg-obsidian"></div>
      </div>
      <div class="grid grid-cols-3 gap-2">
        <div><label class="block text-silver mb-1">Font Size (px)</label><input type="number" name="font_size_px" value="<?= (int) ($eb['font_size_px'] ?? 12) ?>" min="10" max="22" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Weight</label><select name="font_weight" class="wb-select text-xs"><?php foreach (['500','600','700'] as $fw): ?><option value="<?= $fw ?>" <?= ($eb['font_weight'] ?? '600') === $fw ? 'selected' : '' ?>><?= $fw ?></option><?php endforeach; ?></select></div>
        <div><label class="block text-silver mb-1">Direction</label><select name="scroll_direction" class="wb-select text-xs"><option value="left" <?= ($eb['scroll_direction'] ?? 'left') === 'left' ? 'selected' : '' ?>>Left</option><option value="right" <?= ($eb['scroll_direction'] ?? '') === 'right' ? 'selected' : '' ?>>Right</option></select></div>
      </div>
      <div>
        <label class="block text-silver mb-1">Scrolling Speed: <strong id="speed-readout" class="text-gold"><?= $speedVal ?> px/sec</strong></label>
        <input type="range" name="scroll_speed_pps" min="20" max="220" value="<?= $speedVal ?>" oninput="document.getElementById('speed-readout').textContent=this.value+' px/sec'" class="w-full accent-gold">
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div>
          <label class="block text-silver mb-1">Banner Position</label>
          <select name="position" class="wb-select text-xs">
            <option value="above_header" <?= ($eb['position'] ?? 'above_header') === 'above_header' ? 'selected' : '' ?>>Top of Header Bar (Default)</option>
            <option value="below_hero" <?= ($eb['position'] ?? '') === 'below_hero' ? 'selected' : '' ?>>Below Hero</option>
            <option value="both" <?= ($eb['position'] ?? '') === 'both' ? 'selected' : '' ?>>Both Header &amp; Below Hero</option>
          </select>
        </div>
        <div>
          <label class="block text-silver mb-1">Link To</label>
          <select name="link_type" class="wb-select text-xs">
            <option value="shop" <?= ($eb['link_type'] ?? 'shop') === 'shop' ? 'selected' : '' ?>>Shop Collection</option>
            <option value="none" <?= ($eb['link_type'] ?? '') === 'none' ? 'selected' : '' ?>>No Link</option>
            <option value="custom" <?= ($eb['link_type'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom URL</option>
          </select>
        </div>
      </div>
      <input type="text" name="link_target" value="<?= e($eb['link_target'] ?? '') ?>" placeholder="Custom URL (if selected)" class="wb-input text-xs">
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block text-silver mb-1">Schedule Start</label><input type="datetime-local" name="starts_at" value="<?= !empty($eb['starts_at']) ? e(str_replace(' ', 'T', substr($eb['starts_at'], 0, 16))) : '' ?>" class="wb-input text-xs"></div>
        <div><label class="block text-silver mb-1">Schedule End</label><input type="datetime-local" name="ends_at" value="<?= !empty($eb['ends_at']) ? e(str_replace(' ', 'T', substr($eb['ends_at'], 0, 16))) : '' ?>" class="wb-input text-xs"></div>
      </div>
      <div class="flex gap-4">
        <label class="flex items-center gap-1.5"><input type="checkbox" name="pause_on_hover" value="1" <?= !isset($eb['pause_on_hover']) || $eb['pause_on_hover'] ? 'checked' : '' ?>> Pause on Hover</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" <?= !isset($eb['is_active']) || $eb['is_active'] ? 'checked' : '' ?>> Active Now</label>
      </div>
      <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs"><?= $isEdit ? 'Save Banner Updates' : 'Publish Animated Banner' ?></button>
    </form>
  </div>

  <div class="lg:col-span-7 space-y-6">
    <div class="space-y-4">
      <h2 class="font-serif text-xl text-champagne">Running Header &amp; Sale Tickers</h2>
      <?php foreach ($banners as $b): $msgs = json_decode((string) $b['messages_json'], true) ?: []; ?>
        <div class="wb-card p-5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="font-semibold text-champagne"><?= e($b['title']) ?></h3>
              <p class="text-[11px] text-silver">Position: <strong class="text-gold"><?= e($b['position']) ?></strong> · Speed: <?= (int) $b['scroll_speed_pps'] ?> px/s · Dir: <?= e($b['scroll_direction']) ?></p>
            </div>
            <div class="flex gap-2">
              <a href="<?= e(url('/admin/marketing/banners?edit=' . $b['id'])) ?>" class="wb-btn-ghost py-1 px-2.5 text-[11px] text-gold">Edit Text &amp; Speed</a>
              <form action="<?= e(url('/admin/marketing/banners/' . $b['id'] . '/toggle')) ?>" method="post"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px]"><?= $b['is_active'] ? 'Disable' : 'Enable' ?></button></form>
              <form action="<?= e(url('/admin/marketing/banners/' . $b['id'] . '/delete')) ?>" method="post" data-confirm="Delete banner?"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px] text-red-300">Delete</button></form>
            </div>
          </div>
          <div class="rounded-lg px-3 py-2 text-xs uppercase tracking-widest border border-white/10 overflow-hidden break-words" style="background:<?= e($b['bg_color']) ?>;color:<?= e($b['text_color']) ?>;">
            <?= e(implode(' ' . $b['separator_symbol'] . ' ', $msgs)) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Homepage Promotional Image Banners Quick-Editor -->
    <div class="wb-card p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-2">
        <h2 class="font-serif text-xl text-gold">Homepage Promotional &amp; Hero Visual Banners</h2>
        <a href="<?= e(url('/admin/website/homepage')) ?>" class="text-xs text-gold hover:underline">Full Homepage Editor &rarr;</a>
      </div>
      <?php foreach ($promoSections ?? [] as $ps): ?>
        <div class="flex items-center gap-4 rounded-xl border border-white/10 bg-obsidian/70 p-3 text-xs">
          <img src="<?= e(asset($ps['image_path'] ?: 'assets/images/hero/hero-damascus.jpg')) ?>" alt="" class="h-14 w-24 rounded object-cover border border-white/10">
          <div class="flex-1 min-w-0">
            <p class="font-semibold text-champagne uppercase"><?= e(str_replace('_', ' ', $ps['section_key'])) ?>: <?= e($ps['title']) ?></p>
            <p class="text-silver truncate"><?= e($ps['subtitle']) ?></p>
          </div>
          <a href="<?= e(url('/admin/website/homepage')) ?>" class="wb-btn-ghost py-1 px-2.5 text-[11px]">Edit Banner</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

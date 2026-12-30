<?php
$settings = $siteSettings ?? [];
$barPlatforms = header_social_platforms($enabledPlatforms ?? [], $settings);
if (empty($barPlatforms)) {
    return;
}

$showLabels = ($settings['social_bar_show_labels'] ?? '1') === '1';
$headingText = trim((string) ($settings['social_bar_heading'] ?? 'Explore Our Stores')) ?: 'Explore Our Stores';
$isEmbedded = !empty($isHeroEmbedded);
$tag = $isEmbedded ? 'div' : 'section';

$subtitles = [
    'instagram' => 'Official Instagram Store',
    'facebook' => 'Official Facebook Page',
    'pinterest' => 'Official Pinterest Profile',
    'etsy' => 'Official Etsy Store',
    'tiktok' => 'Official TikTok Channel',
    'youtube' => 'Official YouTube Channel',
    'amazon_handmade' => 'Amazon Handmade Storefront',
    'ebay' => 'Official eBay Storefront',
];
?>
<<?= $tag ?>
  id="wb-social-strip"
  class="wb-social-strip <?= $isEmbedded ? 'wb-keep-dark wb-social-strip--hero' : 'wb-social-strip--page' ?> wb-social-enter"
  aria-label="<?= e($headingText) ?> — Official Social &amp; Storefront Channels"
>
  <div class="wb-container flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-4 py-2 sm:py-2.5">
    <div class="flex items-center justify-center sm:justify-start gap-2 shrink-0">
      <span class="h-1.5 w-1.5 rounded-full bg-gold shadow-[0_0_8px_rgba(196,164,106,0.85)]" aria-hidden="true"></span>
      <span class="wb-social-heading text-[10px] font-semibold uppercase tracking-[0.22em] text-gold/95"><?= e($headingText) ?></span>
    </div>

    <nav aria-label="Official Social Media and Etsy Stores" class="<?= $showLabels ? 'grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center sm:justify-end gap-1.5 sm:gap-2' : 'flex flex-wrap items-center justify-center sm:justify-end gap-2' ?>">
      <?php foreach ($barPlatforms as $idx => $pl):
          $pKey = strtolower((string) ($pl['platform_key'] ?? 'other'));
          $pKeyCss = preg_replace('/[^a-z0-9_-]/', '', $pKey) ?: 'other';
          $pName = trim((string) ($pl['name'] ?? ucfirst($pKey)));
          $pSub = $subtitles[$pKey] ?? ($pl['platform_type'] === 'marketplace' ? 'Official Marketplace Store' : 'Official Social Profile');
          $pUrl = trim((string) ($pl['url'] ?? ''));
          if ($pUrl === '') {
              continue;
          }
      ?>
        <a
          href="<?= e($pUrl) ?>"
          target="_blank"
          rel="noopener noreferrer"
          aria-label="<?= e($pName . ' — ' . $pSub) ?> (opens in new tab)"
          title="<?= e($pName . ' — ' . $pSub) ?>"
          style="--wb-delay: <?= (int) $idx * 55 ?>ms"
          class="wb-social-pill wb-social-pill--<?= e($pKeyCss) ?> <?= $showLabels ? 'wb-social-pill--labeled' : 'wb-social-pill--compact' ?> group"
        >
          <span class="wb-social-icon" aria-hidden="true">
            <?= social_brand_icon($pKey, 'w-3.5 h-3.5') ?>
          </span>
          <?php if ($showLabels): ?>
            <span class="wb-social-name truncate"><?= e($pName) ?></span>
            <svg class="wb-social-ext w-2.5 h-2.5 shrink-0 opacity-50 transition-all duration-300 group-hover:opacity-100 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
          <?php endif; ?>
          <span class="wb-social-tooltip" role="tooltip">
            <strong class="block font-semibold text-gold"><?= e($pName) ?></strong>
            <span class="block text-[9px] text-silver/90"><?= e($pSub) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</<?= $tag ?>>


<?php
$banners = $activeBanners ?? [];
$pos = $position ?? 'below_hero';
foreach ($banners as $b):
    if ($b['position'] !== $pos && $b['position'] !== 'both') {
        continue;
    }
    $msgs = $b['messages'] ?? [];
    if (empty($msgs)) {
        continue;
    }
    $sep = ' ' . ($b['separator_symbol'] ?: '•') . ' ';
    $lineText = implode($sep, $msgs) . $sep;
    $dirClass = ($b['scroll_direction'] ?? 'left') === 'right' ? 'wb-ticker-right' : 'wb-ticker-left';
    $pauseClass = !empty($b['pause_on_hover']) ? 'wb-ticker-pause' : '';
    $linkHref = null;
    if (($b['link_type'] ?? 'none') === 'shop') {
        $linkHref = url('/shop');
    } elseif (($b['link_type'] ?? 'none') === 'custom' && !empty($b['link_target'])) {
        $linkHref = str_starts_with($b['link_target'], 'http') ? $b['link_target'] : url($b['link_target']);
    }
?>
<div
  class="relative z-30 overflow-hidden border-y border-gold/20 py-2.5 <?= e($pauseClass) ?>"
  style="background-color: <?= e($b['bg_color']) ?>; color: <?= e($b['text_color']) ?>; font-size: <?= (int) $b['font_size_px'] ?>px; font-weight: <?= e($b['font_weight']) ?>;"
  data-ticker-speed="<?= (int) $b['scroll_speed_pps'] ?>"
>
  <?php if ($linkHref): ?><a href="<?= e($linkHref) ?>" class="block hover:opacity-95"><?php endif; ?>
  <div class="wb-ticker-track <?= e($dirClass) ?> uppercase tracking-[0.2em] whitespace-nowrap">
    <span class="pr-8"><?= e($lineText . $lineText) ?></span>
    <span class="pr-8" aria-hidden="true"><?= e($lineText . $lineText) ?></span>
  </div>
  <?php if ($linkHref): ?></a><?php endif; ?>
</div>
<?php break; endforeach; ?>


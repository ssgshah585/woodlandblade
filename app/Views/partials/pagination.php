<?php
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
if ($totalPages <= 1) {
    return;
}
$query = $_GET;
?>
<nav class="mt-10 flex items-center justify-center gap-2" aria-label="Pagination">
  <?php for ($p = 1; $p <= $totalPages; $p++):
      $query['page'] = $p;
      $href = ($basePath ?? url('/shop')) . '?' . http_build_query($query);
  ?>
    <a href="<?= e($href) ?>" class="flex h-9 min-w-[36px] items-center justify-center rounded-lg border px-3 text-xs font-semibold transition <?= $p === $page ? 'border-gold bg-gold text-obsidian' : 'border-white/15 bg-graphite text-champagne hover:border-gold' ?>">
      <?= $p ?>
    </a>
  <?php endfor; ?>
</nav>


<?php
$artSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $article['title'],
    'description' => $article['excerpt'],
    'image' => full_url($article['image_path'] ?: 'assets/images/craft/craft-forge.jpg'),
    'datePublished' => substr((string) $article['created_at'], 0, 10),
    'dateModified' => substr((string) $article['updated_at'], 0, 10),
    'publisher' => ['@type' => 'Organization', 'name' => 'Woodland Blade'],
];
?>
<script type="application/ld+json"><?= json_encode($artSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="py-14">
  <div class="wb-container max-w-4xl space-y-8">
    <nav class="text-xs text-silver" aria-label="Breadcrumb">
      <a href="<?= e(url('/')) ?>" class="hover:text-gold">Home</a>
      <span class="mx-2">/</span>
      <span class="text-gold"><?= e($article['category_label']) ?></span>
    </nav>

    <div>
      <span class="wb-label"><?= e($article['category_label']) ?></span>
      <h1 class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold"><?= e($article['title']) ?></h1>
      <p class="mt-3 text-base text-silver leading-relaxed"><?= e($article['excerpt']) ?></p>
    </div>

    <?php if (!empty($article['image_path'])): ?>
      <div class="overflow-hidden rounded-2xl border border-gold/25 shadow-luxury">
        <img src="<?= e(asset($article['image_path'])) ?>" alt="<?= e($article['title']) ?>" class="w-full object-cover max-h-[460px]">
      </div>
    <?php endif; ?>

    <div class="wb-card p-6 sm:p-8 text-sm leading-relaxed text-silver space-y-4">
      <?= $article['body_html'] ?: '<p>' . e($article['excerpt']) . '</p>' ?>
    </div>

    <div class="flex flex-wrap gap-3">
      <?php if (!empty($article['link_url'])): ?>
        <a href="<?= e(url($article['link_url'])) ?>" class="wb-btn-primary text-xs">Explore Related Collection &rarr;</a>
      <?php endif; ?>
      <a href="<?= e(url('/')) ?>" class="wb-btn-ghost text-xs">&larr; Return Home</a>
    </div>
  </div>
</section>


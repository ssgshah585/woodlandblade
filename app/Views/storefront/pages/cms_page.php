<section class="py-16">
  <div class="wb-container max-w-4xl">
    <span class="wb-label">Woodland Blade Policy &amp; Information</span>
    <h1 class="wb-heading mt-2 text-4xl sm:text-5xl font-semibold"><?= e($page['title']) ?></h1>
    <?php if (!empty($page['subtitle'])): ?>
      <p class="mt-2 text-sm text-silver"><?= e($page['subtitle']) ?></p>
    <?php endif; ?>
    <div class="mt-8 wb-card p-8 text-sm leading-relaxed text-silver space-y-4">
      <?= $page['body_html'] ?>
    </div>
  </div>
</section>


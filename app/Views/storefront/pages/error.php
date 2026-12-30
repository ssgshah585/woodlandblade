<section class="py-24">
  <div class="wb-container max-w-xl text-center wb-card p-10 border-red-500/30">
    <span class="wb-label text-red-400">Error <?= (int) ($code ?? 403) ?></span>
    <h1 class="wb-heading mt-3 text-4xl font-semibold"><?= e($title ?? 'Access Restricted') ?></h1>
    <p class="mt-3 text-sm text-silver"><?= e($message ?? 'You do not have permission to view this resource.') ?></p>
    <a href="<?= e(url('/')) ?>" class="wb-btn-primary mt-7 text-xs">Return Home</a>
  </div>
</section>


<section class="py-14">
  <div class="wb-container">
    <span class="wb-label">Saved Pieces</span>
    <h1 class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold">Your Wishlist</h1>
    <?php if (empty($products)): ?>
      <div class="mt-8 wb-card p-12 text-center">
        <p class="font-serif text-2xl text-champagne">No Blades Saved Yet</p>
        <p class="mt-2 text-xs text-silver">Click the heart icon on any Damascus creation to save it here.</p>
        <a href="<?= e(url('/shop')) ?>" class="wb-btn-primary mt-6 text-xs">Explore Collection</a>
      </div>
    <?php else: ?>
      <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($products as $prod): ?>
          <?= \App\Core\View::partial('partials/product_card', ['product' => $prod]) ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>


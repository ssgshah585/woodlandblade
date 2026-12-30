<?php
$activeCat = $activeCategory ?? null;
$items = $catalog['items'] ?? [];
$total = (int) ($catalog['total'] ?? 0);
$f = $filters ?? [];
$baseAction = $activeCat ? url('/category/' . $activeCat['slug']) : url('/shop');
$colSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $activeCat ? $activeCat['name'] : 'All Handcrafted Damascus Blades',
    'url' => $canonicalUrl ?? full_url('/shop'),
];
?>
<script type="application/ld+json"><?= json_encode($colSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="border-b border-gold/20 bg-graphite/50 py-14">
  <div class="wb-container">
    <nav class="text-xs text-silver mb-3" aria-label="Breadcrumb">
      <a href="<?= e(url('/')) ?>" class="hover:text-gold">Home</a>
      <span class="mx-2">/</span>
      <a href="<?= e(url('/shop')) ?>" class="hover:text-gold">Shop</a>
      <?php if ($activeCat): ?>
        <span class="mx-2">/</span>
        <span class="text-gold"><?= e($activeCat['name']) ?></span>
      <?php endif; ?>
    </nav>
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
      <div>
        <span class="wb-label"><?= $activeCat ? 'Curated Collection' : 'Damascus Archive' ?></span>
        <h1 data-split-reveal class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold">
          <?= e($activeCat ? $activeCat['name'] : 'All Handcrafted Blades') ?>
        </h1>
        <?php if ($activeCat && !empty($activeCat['description'])): ?>
          <p class="mt-2 max-w-2xl text-sm text-silver"><?= e($activeCat['description']) ?></p>
        <?php endif; ?>
      </div>
      <p class="text-xs text-silver tabular-nums">Showing <strong class="text-champagne"><?= count($items) ?></strong> of <strong class="text-champagne"><?= $total ?></strong> creations</p>
    </div>
  </div>
</section>

<section class="py-12">
  <div class="wb-container grid gap-8 lg:grid-cols-12">
    <!-- Mobile Filter Toggle -->
    <div class="lg:hidden flex items-center justify-between gap-3">
      <button type="button" onclick="document.getElementById('wb-catalog-filters').classList.toggle('hidden')" class="wb-btn-secondary w-full text-xs">
        <?= icon('filter', 'w-4 h-4') ?> Toggle Search &amp; Filters
      </button>
    </div>

    <!-- Filter Sidebar -->
    <aside id="wb-catalog-filters" class="hidden lg:block lg:col-span-3">
      <form data-catalog-filter-form action="<?= e($baseAction) ?>" method="get" class="wb-card p-5 space-y-5 lg:sticky lg:top-28">
        <div class="flex items-center justify-between border-b border-white/10 pb-3">
          <span class="wb-label flex items-center gap-2"><?= icon('filter', 'w-4 h-4') ?> Filters</span>
          <a href="<?= e($baseAction) ?>" class="text-[11px] text-silver hover:text-gold">Reset All</a>
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Search Name or SKU</label>
          <input type="text" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="e.g. Hunting, WB-..." class="wb-input text-xs">
        </div>

        <?php if (!$activeCat): ?>
        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Category</label>
          <select name="category" class="wb-select text-xs">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (string) ($f['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php foreach ($c['children'] ?? [] as $sub): ?>
                <option value="<?= (int) $sub['id'] ?>" <?= (string) ($f['category_id'] ?? '') === (string) $sub['id'] ? 'selected' : '' ?>>&nbsp;&nbsp;— <?= e($sub['name']) ?></option>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Min Price</label>
            <input type="number" step="1" name="min_price" value="<?= e($f['min_price'] ?? '') ?>" placeholder="0" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Max Price</label>
            <input type="number" step="1" name="max_price" value="<?= e($f['max_price'] ?? '') ?>" placeholder="1500" class="wb-input text-xs">
          </div>
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Availability</label>
          <select name="availability" class="wb-select text-xs">
            <option value="">All Statuses</option>
            <option value="in_stock" <?= ($f['availability'] ?? '') === 'in_stock' ? 'selected' : '' ?>>In Stock Ready to Ship</option>
            <option value="low_stock" <?= ($f['availability'] ?? '') === 'low_stock' ? 'selected' : '' ?>>Limited Pieces Left</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Blade Steel</label>
          <select name="blade_type" class="wb-select text-xs">
            <option value="">Any Steel</option>
            <?php foreach ($filterOptions['blades'] ?? [] as $b): ?>
              <option value="<?= e($b) ?>" <?= ($f['blade_type'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Handle Material</label>
          <select name="handle_material" class="wb-select text-xs">
            <option value="">Any Material</option>
            <?php foreach ($filterOptions['handles'] ?? [] as $h): ?>
              <option value="<?= e($h) ?>" <?= ($f['handle_material'] ?? '') === $h ? 'selected' : '' ?>><?= e($h) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Sort By</label>
          <select name="sort" class="wb-select text-xs">
            <option value="newest" <?= ($f['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
            <option value="price_asc" <?= ($f['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= ($f['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="bestselling" <?= ($f['sort'] ?? '') === 'bestselling' ? 'selected' : '' ?>>Best Selling (Paid Orders)</option>
            <option value="popular" <?= ($f['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>Most Viewed</option>
            <option value="featured" <?= ($f['sort'] ?? '') === 'featured' ? 'selected' : '' ?>>Featured</option>
          </select>
        </div>

        <button type="submit" class="wb-btn-primary w-full text-xs">Apply Filters</button>
      </form>
    </aside>

    <!-- Product Grid -->
    <div id="wb-catalog-results" class="lg:col-span-9">
      <?php if (empty($items)): ?>
        <div class="wb-card p-12 text-center">
          <h2 class="font-serif text-3xl text-champagne">No Blades Matched Your Criteria</h2>
          <p class="mt-2 text-sm text-silver">Try broadening your price range, steel filter, or clearing search keywords.</p>
          <a href="<?= e($baseAction) ?>" class="wb-btn-primary mt-6 text-xs">Reset Filters</a>
        </div>
      <?php else: ?>
        <div id="wb-catalog-grid" class="grid grid-cols-2 gap-3 sm:gap-6 xl:grid-cols-3">
          <?php foreach ($items as $prod): ?>
            <?= \App\Core\View::partial('partials/product_card', ['product' => $prod]) ?>
          <?php endforeach; ?>
        </div>
        <?= \App\Core\View::partial('partials/pagination', [
            'page' => $catalog['page'],
            'totalPages' => $catalog['total_pages'],
            'basePath' => $baseAction,
        ]) ?>
      <?php endif; ?>
    </div>
  </div>
</section>


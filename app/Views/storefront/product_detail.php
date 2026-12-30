<?php
$cur = active_currency();
$eff = (float) $product['effective_price'];
$orig = (float) $product['selling_price'];
$disc = (int) $product['discount_percent'];
$avail = (int) $product['available_stock'];
$images = $product['images'] ?? [];
$inWish = in_array((int) $product['id'], $wishlistIds ?? [], true);

$schemaProduct = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['name'],
    'sku' => $product['sku'],
    'image' => full_url($product['primary_image']),
    'description' => strip_tags((string) ($product['short_description'] ?: $product['description'])),
    'brand' => ['@type' => 'Brand', 'name' => 'Woodland Blade'],
    'offers' => [
        '@type' => 'Offer',
        'url' => full_url('/product/' . $product['slug']),
        'priceCurrency' => 'USD',
        'price' => number_format($eff, 2, '.', ''),
        'availability' => $avail > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    ],
];
$schemaBreadcrumbs = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => full_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $product['category_name'], 'item' => full_url('/category/' . $product['category_slug'])],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $product['name'], 'item' => full_url('/product/' . $product['slug'])],
    ],
];
?>
<script type="application/ld+json"><?= json_encode($schemaProduct, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/ld+json"><?= json_encode($schemaBreadcrumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="py-10">
  <div class="wb-container">
    <!-- Breadcrumbs -->
    <nav class="text-xs text-silver mb-8" aria-label="Breadcrumb">
      <a href="<?= e(url('/')) ?>" class="hover:text-gold">Home</a>
      <span class="mx-2">/</span>
      <a href="<?= e(url('/category/' . $product['category_slug'])) ?>" class="hover:text-gold"><?= e($product['category_name']) ?></a>
      <span class="mx-2">/</span>
      <span class="text-gold"><?= e($product['name']) ?></span>
    </nav>

    <div class="grid gap-10 lg:grid-cols-12 items-start">
      <!-- Gallery + Zoom -->
      <div class="lg:col-span-6 space-y-4">
        <div id="wb-zoom-stage" class="relative overflow-hidden rounded-2xl border border-gold/25 bg-graphite aspect-[4/3] cursor-zoom-in">
          <img id="wb-main-product-img" src="<?= e(asset($product['primary_image'])) ?>" alt="<?= e($product['name']) ?>" class="h-full w-full object-cover transition-transform duration-200">
          <?php if ($disc > 0): ?>
            <span class="absolute left-4 top-4 wb-badge bg-gold text-obsidian font-bold">-<?= $disc ?>% OFF</span>
          <?php endif; ?>
          <span class="absolute bottom-3 right-3 rounded-lg bg-obsidian/80 px-2.5 py-1 text-[10px] uppercase tracking-wider text-silver backdrop-blur-sm">Hover to Zoom · Click Fullscreen</span>
        </div>

        <?php if (count($images) > 1): ?>
        <div class="grid grid-cols-5 gap-3">
          <?php foreach ($images as $idx => $img): ?>
            <button type="button" data-gallery-thumb="<?= e(asset($img['image_path'])) ?>" class="overflow-hidden rounded-xl border <?= $idx === 0 ? 'border-gold' : 'border-white/15' ?> bg-graphite aspect-square hover:border-gold transition">
              <img src="<?= e(asset($img['thumbnail_path'] ?: $img['image_path'])) ?>" alt="<?= e($img['alt_text'] ?: $product['name']) ?>" loading="lazy" class="h-full w-full object-cover">
            </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($product['video_url'])): ?>
          <?php $vidUrl = (string) $product['video_url']; $isVideoFile = (bool) preg_match('/\.(mp4|webm)(\?.*)?$/i', $vidUrl); ?>
          <div class="wb-card p-3">
            <p class="wb-label mb-2">Studio Blade Inspection Video</p>
            <?php if ($isVideoFile): ?>
              <video controls playsinline preload="metadata" class="w-full rounded-xl border border-gold/20 bg-obsidian max-h-80">
                <source src="<?= e(preg_match('/^https?:\/\//i', $vidUrl) ? $vidUrl : asset($vidUrl)) ?>">
                Your browser does not support video playback.
              </video>
            <?php else: ?>
              <a href="<?= e($vidUrl) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-xs font-medium text-gold hover:underline">
                Watch Craftsmanship &amp; Balance Showcase Video &rarr;
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Purchase Details -->
      <div class="lg:col-span-6">
        <div class="flex items-center justify-between text-xs uppercase tracking-widest text-gold">
          <span><?= e($product['category_name']) ?></span>
          <span class="text-silver">SKU: <?= e($product['sku']) ?></span>
        </div>

        <h1 data-split-reveal class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold"><?= e($product['name']) ?></h1>

        <?php if ($avgRating !== null): ?>
        <div class="mt-3 flex items-center gap-2 text-xs">
          <div class="flex text-gold">
            <?php for ($s = 1; $s <= 5; $s++): ?><?= icon('star', 'w-4 h-4 ' . ($s <= round($avgRating) ? 'fill-gold' : 'text-silver/30')) ?><?php endfor; ?>
          </div>
          <a href="#reviews" class="text-silver hover:text-gold"><?= $avgRating ?> / 5 (<?= $reviewCount ?> reviews)</a>
        </div>
        <?php endif; ?>

        <div class="mt-5 flex items-baseline gap-4">
          <span class="text-3xl font-semibold text-gold tabular-nums"><?= e(money($eff, $cur, true)) ?></span>
          <?php if ($disc > 0): ?>
            <span class="text-lg text-silver/60 line-through tabular-nums"><?= e(money($orig, $cur, true)) ?></span>
            <span class="wb-badge bg-forest text-champagne border border-gold/30">Save <?= e(money($orig - $eff, $cur, true)) ?></span>
          <?php endif; ?>
        </div>

        <p class="mt-4 text-sm leading-relaxed text-silver"><?= e($product['short_description']) ?></p>

        <!-- Stock Indicator -->
        <div class="mt-5 flex items-center gap-2 text-xs">
          <?php if ($avail > 0): ?>
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
            <span class="text-emerald-300 font-medium">In Stock — <?= $avail ?> unit(s) ready for inspection &amp; dispatch</span>
          <?php else: ?>
            <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
            <span class="text-red-300 font-medium">Currently Out of Stock — Inquire for custom forging lead time</span>
          <?php endif; ?>
        </div>

        <!-- Add to Cart & Buy Now Form -->
        <form action="<?= e(url('/cart/add')) ?>" method="post" enctype="multipart/form-data" class="mt-6 space-y-4 rounded-2xl border border-gold/20 bg-graphite/70 p-5">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

          <?php if (!empty($product['variants'])): ?>
          <div>
            <label for="pd-variant" class="block text-xs font-semibold uppercase tracking-wider text-silver mb-1.5">Select Finish / Configuration</label>
            <select id="pd-variant" name="variant_id" class="wb-select text-sm">
              <?php foreach ($product['variants'] as $v): ?>
                <option value="<?= (int) $v['id'] ?>" data-price="<?= e(money($eff + (float) $v['price_adjustment'], $cur, true)) ?>">
                  <?= e($v['variant_name']) ?>
                  <?= (float) $v['price_adjustment'] != 0.0 ? ' (' . ((float) $v['price_adjustment'] > 0 ? '+' : '') . money($v['price_adjustment'], $cur, true) . ')' : '' ?>
                  — <?= (int) $v['stock_quantity'] ?> left
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>

          <!-- Custom Laser & Hand Engraving / Personalization Option ($10 USD) -->
          <div class="rounded-xl border border-gold/30 bg-obsidian/75 p-4 transition-all">
            <div class="flex items-start justify-between gap-3">
              <label class="flex items-start gap-3 cursor-pointer select-none">
                <input type="checkbox" id="wb-personalize-toggle" name="is_personalized" value="1" class="mt-1 h-4 w-4 rounded border-gold/40 text-gold focus:ring-gold bg-graphite/80 cursor-pointer">
                <div>
                  <div class="flex items-center gap-2">
                    <span class="font-serif text-sm font-semibold text-champagne">Custom Blade Engraving &amp; Personalization</span>
                    <span class="inline-flex items-center gap-1 rounded bg-gold/15 px-2 py-0.5 text-[10px] font-bold text-gold border border-gold/30">
                      +<?= e(money(10.00, $cur, true)) ?> ($10 USD)
                    </span>
                  </div>
                  <p class="text-[11px] text-silver mt-0.5">
                    Laser etch your name, initials, motto, emblem, or custom uploaded logo directly onto the steel or bolster.
                  </p>
                </div>
              </label>
            </div>

            <!-- Expandable Customization Settings -->
            <div id="wb-personalize-fields" class="hidden mt-4 pt-4 border-t border-white/10 space-y-4 text-xs">
              
              <!-- Personalization Mode Selector: Text, Logo, or Both -->
              <div>
                <label class="block text-[11px] font-semibold text-silver uppercase tracking-wider mb-1.5">Engraving Type</label>
                <div class="grid grid-cols-3 gap-2">
                  <label class="flex items-center justify-center gap-1.5 rounded-lg border border-gold/40 bg-graphite/60 p-2 text-center cursor-pointer hover:border-gold hover:bg-gold/10 transition has-[:checked]:border-gold has-[:checked]:bg-gold/20 has-[:checked]:text-champagne text-silver">
                    <input type="radio" name="personalization_type" value="text" checked class="sr-only" onchange="window.wbUpdateEngravingMode(this.value)">
                    <span>Text &amp; Initials</span>
                  </label>
                  <label class="flex items-center justify-center gap-1.5 rounded-lg border border-white/15 bg-graphite/60 p-2 text-center cursor-pointer hover:border-gold hover:bg-gold/10 transition has-[:checked]:border-gold has-[:checked]:bg-gold/20 has-[:checked]:text-champagne text-silver">
                    <input type="radio" name="personalization_type" value="logo" class="sr-only" onchange="window.wbUpdateEngravingMode(this.value)">
                    <span>Custom Logo</span>
                  </label>
                  <label class="flex items-center justify-center gap-1.5 rounded-lg border border-white/15 bg-graphite/60 p-2 text-center cursor-pointer hover:border-gold hover:bg-gold/10 transition has-[:checked]:border-gold has-[:checked]:bg-gold/20 has-[:checked]:text-champagne text-silver">
                    <input type="radio" name="personalization_type" value="both" class="sr-only" onchange="window.wbUpdateEngravingMode(this.value)">
                    <span>Text + Logo</span>
                  </label>
                </div>
              </div>

              <!-- Text Input Section -->
              <div id="wb-engrave-text-block" class="space-y-3">
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label for="wb-engrave-text" class="block text-[11px] font-semibold text-silver uppercase tracking-wider">Engraving Text / Inscription</label>
                    <span id="wb-engrave-counter" class="text-[10px] text-silver/70">0 / 40 chars</span>
                  </div>
                  <input type="text" id="wb-engrave-text" name="personalization_text" maxlength="40" placeholder="e.g. Alexander Vance &bull; MMXXVI" class="wb-input text-xs">
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                  <div>
                    <label for="wb-engrave-font" class="block text-[11px] font-semibold text-silver uppercase tracking-wider mb-1">Typography Style</label>
                    <select id="wb-engrave-font" name="personalization_font" class="wb-select text-xs">
                      <option value="Cinzel Serif">Cinzel Imperial Serif (Classic)</option>
                      <option value="Old English">Old English Heritage (Blackletter)</option>
                      <option value="Modern Gothic">Modern Gothic (Clean Minimal)</option>
                      <option value="Cursive Script">Cursive Script (Handwritten)</option>
                      <option value="Roman Bold">Roman Bold Capitals (Military)</option>
                    </select>
                  </div>
                  <div>
                    <label for="wb-engrave-pos" class="block text-[11px] font-semibold text-silver uppercase tracking-wider mb-1">Placement Location</label>
                    <select id="wb-engrave-pos" name="personalization_position" class="wb-select text-xs">
                      <option value="Blade Center">Blade Face (Center Etch)</option>
                      <option value="Blade Spine">Blade Spine (Top Edge)</option>
                      <option value="Blade Ricasso">Blade Ricasso (Near Guard)</option>
                      <option value="Handle Bolster">Handle Bolster / Butt Plate</option>
                      <option value="Leather Sheath">Leather Sheath Hot Stamp</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- Logo Upload Section -->
              <div id="wb-engrave-logo-block" class="hidden space-y-2">
                <label class="block text-[11px] font-semibold text-silver uppercase tracking-wider">Upload Crest, Logo or Monogram File</label>
                <div class="rounded-xl border border-dashed border-gold/40 bg-obsidian/60 p-3.5 text-center transition hover:border-gold">
                  <input type="file" id="wb-engrave-file" name="personalization_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="text-xs text-silver file:mr-2.5 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-gold file:text-obsidian hover:file:bg-champagne cursor-pointer">
                  <p class="mt-1.5 text-[10px] text-silver/70">Accepted: PNG (transparent recommended), JPG, WEBP. Max 5MB.</p>
                </div>
              </div>

              <!-- Interactive Live Preview Box -->
              <div class="rounded-xl border border-gold/20 bg-obsidian/90 p-3">
                <div class="flex items-center justify-between text-[10px] text-silver uppercase tracking-wider mb-1.5">
                  <span class="text-gold font-semibold flex items-center gap-1">
                    <?= icon('sparkles', 'w-3 h-3 text-gold') ?> Live Engraving Mockup
                  </span>
                  <span id="wb-engrave-preview-pos" class="text-silver/80">Placement: Blade Center</span>
                </div>
                <div class="h-14 rounded-lg bg-gradient-to-r from-graphite via-obsidian to-graphite border border-white/5 flex items-center justify-center px-4 relative overflow-hidden">
                  <span class="absolute inset-0 opacity-15 bg-[radial-gradient(#C4A46A_1px,transparent_1px)] [background-size:10px_10px]"></span>
                  <p id="wb-engrave-preview-text" class="text-sm font-serif italic text-gold tracking-widest transition-all drop-shadow select-none">
                    [ Your Inscription Appears Here ]
                  </p>
                </div>
              </div>

            </div>
          </div>

          <div class="flex flex-wrap items-center gap-3">
            <div class="w-28">
              <label for="pd-qty" class="sr-only">Quantity</label>
              <input id="pd-qty" type="number" name="quantity" value="1" min="1" max="<?= max(1, $avail) ?>" class="wb-input text-center tabular-nums">
            </div>
            <button type="submit" <?= $avail <= 0 ? 'disabled' : '' ?> class="wb-btn-primary wb-sheen flex-1">
              <?= icon('cart', 'w-4 h-4') ?> Add to Cart
            </button>
            <button type="submit" name="buy_now" value="1" <?= $avail <= 0 ? 'disabled' : '' ?> class="wb-btn-secondary">
              Buy Now
            </button>
            <button type="button" data-toggle-wishlist="<?= (int) $product['id'] ?>" aria-label="Wishlist" class="rounded-lg border <?= $inWish ? 'border-gold text-gold' : 'border-white/20 text-champagne' ?> p-3 hover:border-gold hover:text-gold transition">
              <?= icon('heart', 'w-5 h-5') ?>
            </button>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-2 text-[11px] text-silver border-t border-white/10">
            <span>Advance Bank Transfer Verified Checkout (No COD)</span>
            <button type="button" onclick="navigator.clipboard?.writeText(window.location.href);window.wbToast('Product link copied!')" class="inline-flex items-center gap-1 text-gold hover:underline">
              <?= icon('share', 'w-3.5 h-3.5') ?> Share Piece
            </button>
          </div>
        </form>

        <!-- Key Technical Specs Summary -->
        <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
          <?php foreach ([
            'Blade Steel' => $product['blade_material'],
            'Blade Length' => $product['blade_length'],
            'Overall Length' => $product['overall_length'],
            'Handle Material' => $product['handle_material'],
            'Spine Thickness' => $product['blade_thickness'],
            'Weight' => ($product['weight_grams'] ? $product['weight_grams'] . ' g' : null),
            'Sheath Included' => $product['sheath_info'],
            'Blade Finish' => $product['finish_info'],
          ] as $lbl => $val): if (!empty($val)): ?>
            <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3">
              <p class="text-[10px] uppercase tracking-wider text-silver/70"><?= e($lbl) ?></p>
              <p class="mt-1 font-medium text-champagne"><?= e($val) ?></p>
            </div>
          <?php endif; endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Full Description, Care, Shipping & Inquiry -->
    <div class="mt-16 grid gap-8 lg:grid-cols-12">
      <div class="lg:col-span-8 space-y-8">
        <div class="wb-card p-7">
          <h2 class="font-serif text-3xl text-champagne">Craftsmanship &amp; Overview</h2>
          <div class="mt-4 space-y-4 text-sm leading-relaxed text-silver">
            <?= $product['description'] ?: '<p>' . e($product['short_description']) . '</p>' ?>
          </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
          <div class="wb-card p-6">
            <h3 class="font-serif text-2xl text-gold">Care &amp; Maintenance</h3>
            <p class="mt-3 text-xs leading-relaxed text-silver">
              <?= e($product['care_instructions'] ?: 'Clean with warm water and dry immediately after use. Apply a light protective film of mineral or camellia blade oil. Never store high-carbon Damascus steel inside leather sheaths for extended months in humid environments.') ?>
            </p>
          </div>
          <div class="wb-card p-6">
            <h3 class="font-serif text-2xl text-gold">Shipping &amp; Legal Notice</h3>
            <p class="mt-3 text-xs leading-relaxed text-silver">
              Dispatched via tracked courier once advance bank payment is verified. Purchasers must be 18+ years old and comply with all national/local blade possession and import statutes.
            </p>
          </div>
        </div>

        <!-- FAQs -->
        <div class="wb-card p-7">
          <h2 class="font-serif text-3xl text-champagne mb-4">Frequently Asked Questions</h2>
          <div class="divide-y divide-white/10">
            <?php foreach ($faqs as $fq): ?>
              <div class="py-4">
                <h3 class="font-semibold text-sm text-gold"><?= e($fq['q'] ?? '') ?></h3>
                <p class="mt-1.5 text-xs leading-relaxed text-silver"><?= e($fq['a'] ?? '') ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Customer Reviews -->
        <div id="reviews" class="wb-card p-7">
          <h2 class="font-serif text-3xl text-champagne mb-6">Collector Reviews (<?= $reviewCount ?>)</h2>
          <?php if (empty($reviews)): ?>
            <p class="text-sm text-silver mb-6">No reviews yet for this blade. Share your experience below once inspected.</p>
          <?php else: ?>
            <div class="space-y-4 mb-8">
              <?php foreach ($reviews as $rev): ?>
                <div class="rounded-xl border border-white/10 bg-obsidian/70 p-4">
                  <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                      <span class="font-semibold text-champagne"><?= e($rev['reviewer_name']) ?></span>
                      <?php if ((int) $rev['is_demo'] === 1): ?>
                        <span class="rounded border border-white/15 px-1.5 py-0.5 text-[10px] text-silver">Demo Review</span>
                      <?php elseif ((int) $rev['is_verified_purchase'] === 1): ?>
                        <span class="rounded border border-emerald-500/30 bg-emerald-950/60 px-1.5 py-0.5 text-[10px] text-emerald-300">Verified Purchase</span>
                      <?php endif; ?>
                    </div>
                    <div class="flex text-gold">
                      <?php for ($s = 1; $s <= 5; $s++): ?><?= icon('star', 'w-3.5 h-3.5 ' . ($s <= (int) $rev['rating'] ? 'fill-gold' : 'text-silver/30')) ?><?php endfor; ?>
                    </div>
                  </div>
                  <?php if (!empty($rev['title'])): ?><p class="mt-2 font-semibold text-sm text-champagne"><?= e($rev['title']) ?></p><?php endif; ?>
                  <p class="mt-1 text-xs text-silver leading-relaxed"><?= e($rev['body']) ?></p>
                  <?php if (!empty($rev['photo_path'])): ?>
                    <img src="<?= e(asset($rev['photo_path'])) ?>" alt="Customer review photo" class="mt-3 h-24 w-24 rounded-lg object-cover border border-white/15">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Submit Review -->
          <form action="<?= e(url('/product/' . $product['slug'] . '/review')) ?>" method="post" enctype="multipart/form-data" class="border-t border-white/10 pt-6 space-y-4">
            <?= csrf_field() ?>
            <h3 class="font-serif text-2xl text-gold">Submit a Review</h3>
            <div class="grid gap-4 sm:grid-cols-3">
              <input type="text" name="reviewer_name" required placeholder="Your Name" value="<?= e($currentCustomer['full_name'] ?? '') ?>" class="wb-input text-xs">
              <input type="email" name="reviewer_email" required placeholder="Your Email (for purchase verification)" value="<?= e($currentCustomer['email'] ?? '') ?>" class="wb-input text-xs">
              <select name="rating" class="wb-select text-xs">
                <option value="5">5 Stars — Exceptional</option>
                <option value="4">4 Stars — Very Fine</option>
                <option value="3">3 Stars — Satisfactory</option>
                <option value="2">2 Stars — Below Expectations</option>
                <option value="1">1 Star — Poor</option>
              </select>
            </div>
            <input type="text" name="title" placeholder="Headline (optional)" class="wb-input text-xs">
            <textarea name="body" rows="3" required placeholder="Describe balance, edge sharpness, Damascus pattern, and sheath fit..." class="wb-input text-xs"></textarea>
            <div class="flex flex-wrap items-center justify-between gap-4">
              <label class="text-xs text-silver">Optional Photo: <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="ml-2 text-xs text-silver"></label>
              <button type="submit" class="wb-btn-secondary text-xs">Submit for Moderation</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Product Specialist Inquiry Sidebar -->
      <aside class="lg:col-span-4">
        <div class="wb-card p-6 sticky top-24">
          <span class="wb-label">Atelier Desk</span>
          <h3 class="font-serif text-2xl text-champagne mt-1">Inquire About This Blade</h3>
          <p class="mt-2 text-xs text-silver">Need custom engraving, wholesale pricing, or destination import guidance?</p>
          <form action="<?= e(url('/inquiry/submit')) ?>" method="post" class="mt-4 space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="inquiry_type" value="product">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="subject" value="Inquiry: <?= e($product['name']) ?> (<?= e($product['sku']) ?>)">
            <input type="text" name="full_name" required placeholder="Your Full Name" class="wb-input text-xs">
            <input type="email" name="email" required placeholder="Email Address" class="wb-input text-xs">
            <input type="text" name="country" placeholder="Destination Country" class="wb-input text-xs">
            <textarea name="message" rows="4" required placeholder="Your question..." class="wb-input text-xs"></textarea>
            <button type="submit" class="wb-btn-primary w-full text-xs">Send Inquiry</button>
          </form>
        </div>
      </aside>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
    <div class="mt-20 border-t border-white/10 pt-14">
      <span class="wb-label">Companion Creations</span>
      <h2 class="wb-heading mt-2 text-3xl font-semibold mb-8">Related Damascus Pieces</h2>
      <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($relatedProducts as $rp): ?>
          <?= \App\Core\View::partial('partials/product_card', ['product' => $rp]) ?>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- Fullscreen Lightbox -->
<div id="wb-lightbox" class="hidden fixed inset-0 z-[75] flex items-center justify-center bg-black/95 p-6">
  <button type="button" data-close-lightbox aria-label="Close Lightbox" class="absolute right-6 top-6 rounded-full border border-white/20 bg-obsidian/80 p-3 text-champagne hover:border-gold hover:text-gold">
    <?= icon('close', 'w-6 h-6') ?>
  </button>
  <img id="wb-lightbox-img" src="" alt="<?= e($product['name']) ?>" class="max-h-[90vh] max-w-[92vw] rounded-xl object-contain">
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.getElementById('wb-personalize-toggle');
  const fields = document.getElementById('wb-personalize-fields');
  const textInput = document.getElementById('wb-engrave-text');
  const textBlock = document.getElementById('wb-engrave-text-block');
  const logoBlock = document.getElementById('wb-engrave-logo-block');
  const fontSelect = document.getElementById('wb-engrave-font');
  const posSelect = document.getElementById('wb-engrave-pos');
  const previewText = document.getElementById('wb-engrave-preview-text');
  const previewPos = document.getElementById('wb-engrave-preview-pos');
  const counter = document.getElementById('wb-engrave-counter');

  if (toggle && fields) {
    toggle.addEventListener('change', function () {
      fields.classList.toggle('hidden', !this.checked);
      if (this.checked && textInput) {
        textInput.focus();
      }
    });
  }

  window.wbUpdateEngravingMode = function (mode) {
    if (textBlock && logoBlock) {
      if (mode === 'text') {
        textBlock.classList.remove('hidden');
        logoBlock.classList.add('hidden');
      } else if (mode === 'logo') {
        textBlock.classList.add('hidden');
        logoBlock.classList.remove('hidden');
      } else {
        textBlock.classList.remove('hidden');
        logoBlock.classList.remove('hidden');
      }
    }
    updatePreview();
  };

  function updatePreview() {
    if (!previewText) return;
    const mode = document.querySelector('input[name="personalization_type"]:checked')?.value || 'text';
    const val = textInput?.value?.trim();
    if (counter && textInput) {
      counter.textContent = `${textInput.value.length} / 40 chars`;
    }
    if (mode === 'logo') {
      previewText.textContent = '[ Custom Logo / Crest File Attached ]';
      previewText.style.fontFamily = 'inherit';
    } else if (val) {
      previewText.textContent = `"${val}"`;
      if (fontSelect) {
        const f = fontSelect.value;
        if (f === 'Old English') previewText.style.fontFamily = 'serif, gothic';
        else if (f === 'Modern Gothic') previewText.style.fontFamily = 'sans-serif';
        else if (f === 'Cursive Script') previewText.style.fontFamily = 'cursive';
        else previewText.style.fontFamily = 'Cinzel, Georgia, serif';
      }
    } else {
      previewText.textContent = mode === 'both' ? '[ Enter Inscription + Logo Attached ]' : '[ Your Inscription Appears Here ]';
      previewText.style.fontFamily = 'Cinzel, Georgia, serif';
    }
    if (previewPos && posSelect) {
      previewPos.textContent = `Placement: ${posSelect.value}`;
    }
  }

  if (textInput) textInput.addEventListener('input', updatePreview);
  if (fontSelect) fontSelect.addEventListener('change', updatePreview);
  if (posSelect) posSelect.addEventListener('change', updatePreview);
});
</script>


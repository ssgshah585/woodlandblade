<?php
$settings = $siteSettings ?? [];
$cats = array_slice($navCategories ?? [], 0, 8);
$platforms = $enabledPlatforms ?? [];
?>
<footer class="border-t border-gold/20 bg-obsidian pt-10 sm:pt-16 pb-8 sm:pb-10">
  <div class="wb-container">
    <div class="grid grid-cols-2 gap-6 sm:gap-10 lg:grid-cols-4">
      <!-- Brand Column -->
      <div class="col-span-2 lg:col-span-1">
        <div class="flex items-center gap-3">
          <?= brand_monogram_html($settings, 'h-10 w-10') ?>
          <div>
            <p class="font-serif text-xl font-semibold tracking-wider text-champagne uppercase"><?= e($settings['site_name'] ?? 'Woodland Blade') ?></p>
            <p class="text-[10px] tracking-[0.26em] text-gold uppercase"><?= e($settings['monogram_tagline'] ?? 'Forged Damascus Heritage') ?></p>
          </div>
        </div>
        <p class="mt-4 text-xs leading-relaxed text-silver">
          <?= e($settings['footer_text'] ?? 'Hand-forged Damascus steel knives, swords, daggers, and axes crafted for discerning collectors, chefs, and outdoorsmen.') ?>
        </p>
        <div class="mt-4 space-y-1.5 text-xs text-silver/90">
          <?php if (!empty($settings['contact_email'])): ?>
            <p>Email: <a href="mailto:<?= e($settings['contact_email']) ?>" class="text-gold hover:underline"><?= e($settings['contact_email']) ?></a></p>
          <?php endif; ?>
          <?php if (!empty($settings['contact_phone'])): ?>
            <p>Tel: <?= e($settings['contact_phone']) ?></p>
          <?php endif; ?>
          <?php if (!empty($settings['business_address'])): ?>
            <p><?= e($settings['business_address']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Categories -->
      <div>
        <h3 class="wb-label mb-4">Collections</h3>
        <ul class="space-y-2 text-xs text-silver">
          <?php foreach ($cats as $c): ?>
            <li><a href="<?= e(url('/category/' . $c['slug'])) ?>" class="hover:text-gold transition"><?= e($c['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Quick Links & Policies -->
      <div>
        <h3 class="wb-label mb-4">Client Services &amp; Policies</h3>
        <ul class="space-y-2 text-xs text-silver">
          <li><a href="<?= e(url('/shop')) ?>" class="hover:text-gold transition">Shop All Products</a></li>
          <li><a href="<?= e(url('/custom-made')) ?>" class="hover:text-gold transition">Custom Made (Upload Picture)</a></li>
          <li><a href="<?= e(url('/track-order')) ?>" class="hover:text-gold transition">Track Order &amp; Upload Proof</a></li>
          <li><a href="<?= e(url('/faq')) ?>" class="hover:text-gold transition">Frequently Asked Questions (FAQ)</a></li>
          <li><a href="<?= e(url('/complaint')) ?>" class="hover:text-gold transition">Customer Complaint Desk</a></li>
          <li><a href="<?= e(url('/contact')) ?>" class="hover:text-gold transition">Contact Us &amp; Studio Location</a></li>
          <li><a href="<?= e(url('/page/shipping-policy')) ?>" class="hover:text-gold transition">Shipping &amp; Delivery ($10 USD)</a></li>
          <li><a href="<?= e(url('/page/refund-policy')) ?>" class="hover:text-gold transition">Refund Policy (14-Day)</a></li>
          <li><a href="<?= e(url('/page/return-exchange-policy')) ?>" class="hover:text-gold transition">Return &amp; Exchange Policy</a></li>
          <li><a href="<?= e(url('/page/terms-and-conditions')) ?>" class="hover:text-gold transition">Terms &amp; Conditions</a></li>
          <li><a href="<?= e(url('/page/privacy-policy')) ?>" class="hover:text-gold transition">Privacy Policy &amp; Security</a></li>
        </ul>
      </div>

      <!-- Newsletter & Social -->
      <div class="col-span-2 lg:col-span-1">
        <h3 class="wb-label mb-3 sm:mb-4">Forge Dispatches</h3>
        <p class="text-xs text-silver leading-relaxed">Receive studio release alerts, custom forging slots, and collector editions.</p>
        <form data-newsletter-form data-source="footer" class="mt-3 flex flex-col gap-2.5">
          <input type="email" name="email" required placeholder="Enter your email address" class="wb-input text-xs">
          <button type="submit" class="wb-btn-primary wb-sheen text-xs py-2.5">Subscribe</button>
        </form>
        <div class="mt-5 flex flex-wrap gap-2 text-xs text-silver">
          <?php foreach ($platforms as $plat):
              $isMarket = ($plat['platform_type'] ?? 'social') === 'marketplace';
          ?>
            <a href="<?= e($plat['url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-md border <?= $isMarket ? 'border-gold/50 bg-forest/40 text-gold' : 'border-white/10 text-silver hover:border-gold hover:text-gold' ?> px-2.5 py-1 transition">
              <?php if (!empty($plat['badge_text'])): ?><span class="text-[10px] font-bold opacity-80"><?= e($plat['badge_text']) ?></span><?php endif; ?>
              <span><?= e($plat['name']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="mt-12 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-white/10 pt-6 text-[11px] text-silver/70">
      <p>&copy; <?= gmdate('Y') ?> <?= e($settings['site_name'] ?? 'Woodland Blade') ?>. All rights reserved. Must be 18+ to purchase bladed products.</p>
      <div class="flex items-center gap-4">
        <span>Verified Advance Bank Transfer Only (No COD)</span>
        <a href="<?= e(url('/sitemap.xml')) ?>" class="hover:text-gold">Sitemap</a>
      </div>
    </div>
  </div>
</footer>


<section class="py-16">
  <div class="wb-container max-w-5xl space-y-12">
    <div class="grid gap-10 lg:grid-cols-12 items-center">
      <div class="lg:col-span-6">
        <span class="wb-label">The Woodland Blade Standard</span>
        <h1 class="wb-heading mt-2 text-4xl sm:text-5xl font-semibold"><?= e($page['title'] ?? 'Our Craft & Heritage') ?></h1>
        <p class="mt-4 text-sm leading-relaxed text-silver"><?= e($page['subtitle'] ?? 'Blending time-honored pattern-welding metallurgy with contemporary field ergonomics.') ?></p>
      </div>
      <div class="lg:col-span-6">
        <img src="<?= e(asset('assets/images/craft/craft-forge.jpg')) ?>" alt="Woodland Blade Forging" class="rounded-2xl border border-gold/25 shadow-luxury w-full object-cover aspect-[4/3]">
      </div>
    </div>
    <div class="wb-card p-8 text-sm leading-relaxed text-silver space-y-4">
      <?= $page['body_html'] ?? '<p>Every blade forged at Woodland Blade begins with stacked layers of 1095 high-carbon and 15N20 nickel alloy steel.</p>' ?>
    </div>
  </div>
</section>


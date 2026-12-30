<section class="py-16">
  <div class="wb-container max-w-5xl grid gap-10 lg:grid-cols-12">
    <div class="lg:col-span-6 space-y-5">
      <span class="wb-label">Trade &amp; Custom Forging</span>
      <h1 class="wb-heading text-4xl sm:text-5xl font-semibold"><?= e($page['title'] ?? 'Wholesale & Bespoke Commissions') ?></h1>
      <div class="text-sm leading-relaxed text-silver space-y-3">
        <?= $page['body_html'] ?? '<p>Partner with Woodland Blade for luxury outfitter retail displays, culinary studio sets, corporate presentation gifts, and bespoke Damascus runs.</p>' ?>
      </div>
    </div>
    <div class="lg:col-span-6 wb-card p-7">
      <h2 class="font-serif text-2xl text-gold mb-4">Submit Wholesale / Custom Request</h2>
      <form action="<?= e(url('/inquiry/submit')) ?>" method="post" class="space-y-4">
        <?= csrf_field() ?>
        <select name="inquiry_type" class="wb-select text-xs">
          <option value="wholesale">Wholesale / Retail Partnership</option>
          <option value="custom_order">Custom Damascus Commission</option>
        </select>
        <div class="grid gap-3 sm:grid-cols-2">
          <input type="text" name="full_name" required placeholder="Contact Name *" class="wb-input text-xs">
          <input type="text" name="company" placeholder="Company / Storefront" class="wb-input text-xs">
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <input type="email" name="email" required placeholder="Business Email *" class="wb-input text-xs">
          <input type="text" name="country" placeholder="Country" class="wb-input text-xs">
        </div>
        <input type="text" name="subject" required placeholder="Subject *" class="wb-input text-xs">
        <textarea name="message" rows="4" required placeholder="Estimated quantities, blade models, or custom specifications..." class="wb-input text-xs"></textarea>
        <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Submit Trade Inquiry</button>
      </form>
    </div>
  </div>
</section>


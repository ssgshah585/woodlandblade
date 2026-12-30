<?php
$grouped = [];
foreach ($faqs as $f) {
    $cat = $f['category'] ?: 'General';
    $grouped[$cat][] = $f;
}
?>
<section class="py-16">
  <div class="wb-container max-w-4xl">
    <div class="text-center max-w-2xl mx-auto mb-12">
      <span class="wb-label">Help Center &amp; Client Knowledge</span>
      <h1 class="wb-heading mt-2 text-4xl sm:text-5xl font-semibold">Frequently Asked Questions</h1>
      <p class="mt-3 text-sm text-silver">Everything you need to know about purchasing, advance wire payments, $10 USD courier shipping, and 14-day returns.</p>
    </div>

    <!-- Quick Search / Filter Bar -->
    <div class="mb-10">
      <div class="relative flex items-center rounded-xl border border-gold/30 bg-graphite/70 px-4 py-2.5 backdrop-blur-md">
        <?= icon('search', 'w-4 h-4 text-gold shrink-0 mr-3') ?>
        <input type="text" id="faq-search-input" placeholder="Search questions (e.g., shipping, payment, returns, Damascus steel)..." class="w-full bg-transparent text-xs text-champagne placeholder-silver/60 focus:outline-none">
      </div>
    </div>

    <!-- FAQ Accordion by Category -->
    <div class="space-y-8" id="faq-categories-container">
      <?php foreach ($grouped as $catName => $items): ?>
        <div class="faq-category-block wb-card p-6 sm:p-8 space-y-4">
          <div class="flex items-center gap-2 border-b border-white/10 pb-3">
            <span class="h-2 w-2 rounded-full bg-gold"></span>
            <h2 class="font-serif text-xl sm:text-2xl text-champagne"><?= e($catName) ?></h2>
          </div>
          <div class="divide-y divide-white/5 space-y-3">
            <?php foreach ($items as $idx => $it): ?>
              <details class="faq-item group pt-3" <?= $idx === 0 ? 'open' : '' ?>>
                <summary class="flex cursor-pointer items-center justify-between text-sm font-medium text-champagne hover:text-gold transition">
                  <span class="faq-q"><?= e($it['question_en']) ?></span>
                  <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-gold/30 bg-obsidian text-gold transition-transform duration-200 group-open:rotate-180">
                    <?= icon('arrow-down', 'w-3 h-3') ?>
                  </span>
                </summary>
                <div class="faq-a mt-3 pr-4 text-xs leading-relaxed text-silver/90">
                  <p><?= nl2br(e($it['answer_en'])) ?></p>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Need Further Help CTA -->
    <div class="mt-12 wb-card p-8 text-center bg-gradient-to-br from-forest-dark/40 via-obsidian to-obsidian border-gold/30">
      <h3 class="font-serif text-2xl text-champagne">Have Another Question?</h3>
      <p class="mt-2 text-xs text-silver max-w-lg mx-auto">Our atelier craft specialists and concierge team are available 24/7 to assist with bespoke orders, blade care, or bank wire verifications.</p>
      <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        <a href="<?= e(url('/contact')) ?>" class="wb-btn-primary wb-sheen text-xs py-2.5 px-5">Contact Customer Service</a>
        <a href="<?= e(url('/complaint')) ?>" class="wb-btn-ghost text-xs py-2.5 px-5">Customer Complaint Desk</a>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('faq-search-input');
  if (!inp) return;
  inp.addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase().trim();
    document.querySelectorAll('.faq-item').forEach(el => {
      const text = el.innerText.toLowerCase();
      const match = !q || text.includes(q);
      el.style.display = match ? '' : 'none';
      if (match && q) el.open = true;
    });
    document.querySelectorAll('.faq-category-block').forEach(cat => {
      const visibleItems = cat.querySelectorAll('.faq-item:not([style*="display: none"])');
      cat.style.display = visibleItems.length ? '' : 'none';
    });
  });
});
</script>

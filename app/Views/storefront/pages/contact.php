<?php $settings = $siteSettings ?? []; ?>
<section class="py-16">
  <div class="wb-container max-w-5xl grid gap-10 lg:grid-cols-12">
    <div class="lg:col-span-5 space-y-5">
      <span class="wb-label">Client Concierge</span>
      <h1 class="wb-heading text-4xl sm:text-5xl font-semibold">Contact Woodland Blade</h1>
      <p class="text-sm text-silver leading-relaxed">Questions regarding a Damascus piece, advance wire verification, export eligibility, or custom craftsmanship? Reach our desk directly.</p>
      <div class="wb-card p-5 space-y-2 text-xs text-silver">
        <p><strong class="text-gold">Email:</strong> <?= e($settings['contact_email'] ?? 'concierge@woodlandblade.com') ?></p>
        <p><strong class="text-gold">Phone:</strong> <?= e($settings['contact_phone'] ?? '+1 (555) 014-8920') ?></p>
        <p><strong class="text-gold">WhatsApp:</strong> <?= e($settings['whatsapp_number'] ?? '+1 (555) 014-8920') ?></p>
        <p><strong class="text-gold">Address:</strong> <?= e($settings['business_address'] ?? 'Woodland Blade Forge Studio') ?></p>
      </div>
      <?php if (!empty($enabledPlatforms)): ?>
      <div class="wb-card p-5">
        <p class="wb-label mb-3">Official Stores &amp; Channels</p>
        <div class="flex flex-wrap gap-2">
          <?php foreach ($enabledPlatforms as $pl): ?>
            <a href="<?= e($pl['url']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-gold/25 bg-obsidian/70 px-3 py-1.5 text-xs font-medium text-champagne hover:border-gold hover:text-gold transition">
              <?= e($pl['name']) ?><?= !empty($pl['badge_text']) ? ' · ' . e($pl['badge_text']) : '' ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="lg:col-span-7 wb-card p-7">
      <h2 class="font-serif text-2xl text-champagne mb-4">Send a Message</h2>
      <form action="<?= e(url('/inquiry/submit')) ?>" method="post" class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="inquiry_type" value="contact">
        <div class="grid gap-3 sm:grid-cols-2">
          <input type="text" name="full_name" required placeholder="Full Name *" value="<?= old('full_name') ?>" class="wb-input text-xs">
          <input type="email" name="email" required placeholder="Email Address *" value="<?= old('email') ?>" class="wb-input text-xs">
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <input type="text" name="phone" placeholder="Phone / WhatsApp" value="<?= old('phone') ?>" class="wb-input text-xs">
          <input type="text" name="country" placeholder="Country" value="<?= old('country') ?>" class="wb-input text-xs">
        </div>
        <input type="text" name="subject" required placeholder="Subject *" value="<?= old('subject') ?>" class="wb-input text-xs">
        <textarea name="message" rows="5" required placeholder="How can we assist you?" class="wb-input text-xs"><?= old('message') ?></textarea>
        <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Send Message</button>
      </form>
    </div>
  </div>
</section>


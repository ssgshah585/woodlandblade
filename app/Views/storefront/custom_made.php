<?php
$c = $customer ?? null;
?>
<section class="border-b border-gold/20 bg-graphite/50 py-14">
  <div class="wb-container">
    <span class="wb-label">Bespoke Atelier Commission</span>
    <h1 data-split-reveal class="wb-heading mt-2 text-3xl sm:text-5xl font-semibold">Custom Made Damascus Blades</h1>
    <p class="mt-3 max-w-2xl text-sm text-silver leading-relaxed">
      Have a specific sword, dagger, hunting blade, axe, or heirloom design in mind? Attach a reference picture of your choice, share your dimensions and steel notes, receive a personalized atelier quotation, and place your order as soon as you approve.
    </p>

    <!-- 3-Step Visual Commission Flow -->
    <div class="mt-8 grid gap-4 sm:grid-cols-3 text-xs">
      <div class="rounded-xl border border-gold/25 bg-obsidian/75 p-4 flex gap-3 items-start">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gold text-obsidian font-bold">1</span>
        <div>
          <p class="font-semibold text-champagne">Attach Picture &amp; Brief</p>
          <p class="mt-0.5 text-silver/80">Upload a photo or sketch of your preferred piece along with handle, length &amp; steel preferences.</p>
        </div>
      </div>
      <div class="rounded-xl border border-gold/25 bg-obsidian/75 p-4 flex gap-3 items-start">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-gold text-gold font-bold">2</span>
        <div>
          <p class="font-semibold text-champagne">Receive Forge Quotation</p>
          <p class="mt-0.5 text-silver/80">Our master bladesmith reviews your image and issues itemized pricing, shipping &amp; lead time.</p>
        </div>
      </div>
      <div class="rounded-xl border border-gold/25 bg-obsidian/75 p-4 flex gap-3 items-start">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-gold text-gold font-bold">3</span>
        <div>
          <p class="font-semibold text-champagne">Accept &amp; Order Placed</p>
          <p class="mt-0.5 text-silver/80">One click accepts the quote, converts it into your official order, and unlocks wire checkout.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-12">
  <div class="wb-container grid gap-8 lg:grid-cols-12 items-start">
    <!-- Submission Form (8 cols) -->
    <div class="lg:col-span-8 wb-card p-6 sm:p-8 border-gold/25">
      <h2 class="font-serif text-2xl sm:text-3xl text-gold mb-1">Submit Your Custom Design</h2>
      <p class="text-xs text-silver mb-6">Attach a photo of your desired blade or craft. Supported formats: JPG, PNG, or WEBP.</p>

      <form action="<?= e(url('/custom-made/submit')) ?>" method="post" enctype="multipart/form-data" class="space-y-6">
        <?= csrf_field() ?>

        <!-- Reference Photo Upload -->
        <div class="rounded-2xl border border-dashed border-gold/40 bg-obsidian/70 p-5">
          <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            <div class="h-32 w-40 shrink-0 overflow-hidden rounded-xl border border-white/15 bg-graphite flex items-center justify-center">
              <img id="custom-ref-preview" src="" alt="Preview" class="hidden h-full w-full object-cover">
              <span id="custom-ref-placeholder" class="text-[11px] text-silver/70 px-3 text-center">Picture Preview</span>
            </div>
            <div class="flex-1 space-y-2 text-xs">
              <label class="block font-semibold text-champagne">Primary Reference Picture * <span class="text-gold font-normal">(Product photo, sketch, or inspiration image)</span></label>
              <input id="custom-ref-input" type="file" name="reference_image" accept="image/jpeg,image/png,image/webp" required class="block w-full text-xs text-silver file:mr-3 file:rounded-lg file:border-0 file:bg-gold file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-obsidian hover:file:bg-gold-light">
              <div>
                <label class="block text-silver/80 mt-2 mb-1">Additional Detail Pictures (Optional, up to 3 angles)</label>
                <input type="file" name="extra_images[]" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-silver file:mr-3 file:rounded-md file:border file:border-gold/30 file:bg-graphite file:px-3 file:py-1.5 file:text-[11px] file:text-champagne">
              </div>
            </div>
          </div>
        </div>

        <!-- Blade Specifications -->
        <div class="space-y-4">
          <h3 class="wb-label border-b border-white/10 pb-2">Piece Specifications</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs text-silver mb-1">Discipline / Category *</label>
              <select name="blade_category" required class="wb-select text-xs">
                <?php foreach (['Damascus Sword', 'Damascus Dagger', 'Hunting Knife', 'Damascus Axe', 'Pocket Knife', 'Kitchen / Chef Knife', 'Bowie / Camp Blade', 'Custom Metal Craft'] as $catOpt): ?>
                  <option value="<?= e($catOpt) ?>" <?= old('blade_category') === $catOpt ? 'selected' : '' ?>><?= e($catOpt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">Quantity *</label>
              <input type="number" name="quantity" min="1" max="100" required value="<?= old('quantity', '1') ?>" class="wb-input text-xs">
            </div>
          </div>

          <div>
            <label class="block text-xs text-silver mb-1">Project Title / Brief Name *</label>
            <input type="text" name="title" required value="<?= old('title') ?>" placeholder="e.g. Custom Raindrop Damascus Bowie with Stag Antler Handle" class="wb-input text-xs">
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs text-silver mb-1">Preferred Steel / Pattern</label>
              <input type="text" name="desired_steel" value="<?= old('desired_steel') ?>" placeholder="e.g. 256-Layer 1095/15N20 Ladder Damascus" class="wb-input text-xs">
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">Preferred Handle / Guard Material</label>
              <input type="text" name="desired_handle" value="<?= old('desired_handle') ?>" placeholder="e.g. Stabilized Walnut, Brass Bolster" class="wb-input text-xs">
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">Target Blade Length</label>
              <input type="text" name="blade_length" value="<?= old('blade_length') ?>" placeholder="e.g. 9.5 inches" class="wb-input text-xs">
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">Target Overall Length</label>
              <input type="text" name="overall_length" value="<?= old('overall_length') ?>" placeholder="e.g. 14.5 inches" class="wb-input text-xs">
            </div>
          </div>

          <div>
            <label class="block text-xs text-silver mb-1">Estimated Target Budget (Optional)</label>
            <input type="text" name="customer_budget_note" value="<?= old('customer_budget_note') ?>" placeholder="e.g. Around $350–$500 USD" class="wb-input text-xs">
          </div>

          <div>
            <label class="block text-xs text-silver mb-1">Detailed Design &amp; Craftsmanship Instructions *</label>
            <textarea name="design_notes" rows="4" required placeholder="Describe blade curvature, engraving, sheath preference, balance feel, and any changes relative to your uploaded picture..." class="wb-input text-xs"><?= old('design_notes') ?></textarea>
          </div>
        </div>

        <!-- Contact & Shipping Destination -->
        <div class="space-y-4 border-t border-white/10 pt-5">
          <h3 class="wb-label">Contact &amp; Delivery Destination</h3>
          <div class="grid gap-4 sm:grid-cols-3">
            <input type="text" name="full_name" required placeholder="Full Name *" value="<?= old('full_name', $c['full_name'] ?? '') ?>" class="wb-input text-xs">
            <input type="email" name="email" required placeholder="Email Address *" value="<?= old('email', $c['email'] ?? '') ?>" class="wb-input text-xs">
            <input type="text" name="phone" required placeholder="Phone / WhatsApp *" value="<?= old('phone', $c['phone'] ?? '') ?>" class="wb-input text-xs">
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <select name="shipping_country" required class="wb-select text-xs">
              <?php foreach ($countries as $code => $cName): ?>
                <option value="<?= e($code) ?>" <?= old('shipping_country', 'US') === $code ? 'selected' : '' ?>><?= e($cName) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="shipping_state" placeholder="State / Province" value="<?= old('shipping_state') ?>" class="wb-input text-xs">
            <input type="text" name="shipping_city" required placeholder="City *" value="<?= old('shipping_city') ?>" class="wb-input text-xs">
            <input type="text" name="shipping_postal_code" placeholder="Postal / ZIP Code" value="<?= old('shipping_postal_code') ?>" class="wb-input text-xs">
          </div>
          <input type="text" name="shipping_address" required placeholder="Street Delivery Address *" value="<?= old('shipping_address') ?>" class="wb-input text-xs">
        </div>

        <button type="submit" class="wb-btn-primary wb-sheen wb-magnetic w-full text-xs">
          Upload Picture &amp; Request Official Quotation <?= icon('arrow-right', 'w-4 h-4') ?>
        </button>
      </form>
    </div>

    <!-- Sidebar: Lookup Existing Quote + Logged-in My Commissions (4 cols) -->
    <div class="lg:col-span-4 space-y-6">
      <div class="wb-card p-6">
        <h2 class="font-serif text-xl text-gold mb-2">Check Existing Quotation</h2>
        <p class="text-xs text-silver mb-4">Already submitted a custom picture? Enter your request number and email to check your quote or accept &amp; place your order.</p>
        <form action="<?= e(url('/custom-made/lookup')) ?>" method="post" class="space-y-3 text-xs">
          <?= csrf_field() ?>
          <input type="text" name="request_number" required placeholder="Request # (e.g. WB-CUS-261110-ABCD)" class="wb-input text-xs uppercase">
          <input type="email" name="email" required placeholder="Your Email Address" class="wb-input text-xs">
          <button type="submit" class="wb-btn-secondary w-full text-xs">View Quote Status</button>
        </form>
      </div>

      <?php if (!empty($myRequests)): ?>
      <div class="wb-card p-6">
        <h2 class="font-serif text-xl text-gold mb-3">Your Custom Requests</h2>
        <div class="space-y-3">
          <?php foreach ($myRequests as $mr): ?>
            <a href="<?= e(url('/custom-made/status/' . urlencode($mr['access_token']))) ?>" class="block rounded-xl border border-white/10 bg-obsidian/70 p-3 hover:border-gold/50 transition text-xs">
              <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-champagne truncate"><?= e($mr['title']) ?></span>
                <span class="rounded border border-gold/30 px-2 py-0.5 text-[10px] text-gold shrink-0"><?= e(ucwords(str_replace('_', ' ', $mr['status']))) ?></span>
              </div>
              <p class="text-[11px] text-silver mt-1"><?= e($mr['request_number']) ?><?= !empty($mr['quoted_total']) ? ' · Quote: ' . e(money($mr['quoted_total'], $mr['quoted_currency_code'])) : '' ?></p>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="wb-card p-6 text-xs text-silver space-y-2">
        <p class="wb-label">Atelier Standards</p>
        <p>• Every bespoke commission is hand-forged by our bladesmith team and reviewed individually for steel balance &amp; sheath fit.</p>
        <p>• Once you accept our quotation, your custom order transitions immediately into advance bank transfer reservation — no surprises or hidden fees.</p>
      </div>
    </div>
  </div>
</section>

<script>
document.getElementById('custom-ref-input')?.addEventListener('change', function (e) {
  const file = e.target.files && e.target.files[0];
  const img = document.getElementById('custom-ref-preview');
  const ph = document.getElementById('custom-ref-placeholder');
  if (!file || !img) return;
  const r = new FileReader();
  r.onload = function (ev) {
    img.src = String(ev.target.result || '');
    img.classList.remove('hidden');
    if (ph) ph.classList.add('hidden');
  };
  r.readAsDataURL(file);
});
</script>


<?php
$settings = $siteSettings ?? [];
$customer = current_customer();
?>
<section class="py-16">
  <div class="wb-container max-w-4xl">
    <div class="text-center max-w-2xl mx-auto mb-10">
      <span class="wb-label">Client Care &amp; Dispute Resolution</span>
      <h1 class="wb-heading mt-2 text-4xl sm:text-5xl font-semibold">Customer Complaint Facility</h1>
      <p class="mt-3 text-sm text-silver">We take pride in our bladecraft. If you have encountered a delivery delay, damaged shipment, specification issue, or payment concern, please file your formal complaint below for priority executive resolution.</p>
    </div>

    <!-- Assurance Banner -->
    <div class="mb-8 grid gap-4 sm:grid-cols-3 text-xs">
      <div class="wb-card p-4 text-center border-gold/25">
        <p class="font-semibold text-gold">24–48 Hour Response</p>
        <p class="text-silver/80 mt-1">Direct review by our master smith and client desk.</p>
      </div>
      <div class="wb-card p-4 text-center border-gold/25">
        <p class="font-semibold text-gold">Formal Reference Code</p>
        <p class="text-silver/80 mt-1">Each case receives a unique tracking ticket (CMP-...).</p>
      </div>
      <div class="wb-card p-4 text-center border-gold/25">
        <p class="font-semibold text-gold">100% Guaranteed Resolution</p>
        <p class="text-silver/80 mt-1">Replacement, repair, or full bank transfer refund.</p>
      </div>
    </div>

    <!-- Complaint Submission Card -->
    <div class="wb-card p-6 sm:p-10 border-gold/30">
      <h2 class="font-serif text-2xl text-champagne mb-6 flex items-center gap-2">
        <span>Submit a Formal Complaint</span>
      </h2>

      <form action="<?= e(url('/complaint/submit')) ?>" method="post" class="space-y-5">
        <?= csrf_field() ?>
        
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Your Full Name *</label>
            <input type="text" name="full_name" required value="<?= e($customer['full_name'] ?? old('full_name', '')) ?>" placeholder="e.g. Alexander Vance" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Email Address *</label>
            <input type="email" name="email" required value="<?= e($customer['email'] ?? old('email', '')) ?>" placeholder="e.g. alexander@example.com" class="wb-input text-xs">
          </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Phone Number</label>
            <input type="text" name="phone" value="<?= e($customer['phone'] ?? old('phone', '')) ?>" placeholder="+1 (555) 012-3456" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Order Number (if applicable)</label>
            <input type="text" name="order_number" value="<?= old('order_number') ?>" placeholder="e.g. WB-20261110-0001" class="wb-input text-xs">
          </div>
          <div>
            <label class="block text-xs font-medium text-silver mb-1.5">Complaint Nature *</label>
            <select name="category" class="wb-select text-xs">
              <option value="Damaged in Transit">Damaged in Transit / Courier Issue</option>
              <option value="Delivery Delay">Delivery Delay / Tracking Inquiry</option>
              <option value="Product Specification Issue">Product Specification Mismatch</option>
              <option value="Payment Verification Dispute">Advance Payment / Wire Verification Dispute</option>
              <option value="Return / Refund Request">Return &amp; Refund Request</option>
              <option value="Other Complaint">Other Service Complaint</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Complaint Subject *</label>
          <input type="text" name="subject" required value="<?= old('subject') ?>" placeholder="Brief summary of the issue" class="wb-input text-xs">
        </div>

        <div>
          <label class="block text-xs font-medium text-silver mb-1.5">Detailed Description of Problem *</label>
          <textarea name="message" rows="6" required placeholder="Please provide specific details including condition upon delivery, packaging, invoice details, and your desired resolution..." class="wb-input text-xs leading-relaxed"><?= old('message') ?></textarea>
        </div>

        <div class="rounded-xl border border-white/10 bg-obsidian/70 p-4 text-[11px] text-silver space-y-1">
          <p><strong class="text-gold">Need immediate assistance?</strong> You can also reach our forge desk directly at <a href="mailto:<?= e($settings['contact_email'] ?? 'woodlandbladesco@gmail.com') ?>" class="text-gold hover:underline"><?= e($settings['contact_email'] ?? 'woodlandbladesco@gmail.com') ?></a> or via phone/WhatsApp at <strong class="text-champagne"><?= e($settings['contact_phone'] ?? '+92 (336) 811-3047') ?></strong>.</p>
          <p>Permanent Address: <?= e($settings['business_address'] ?? 'Woodland Blade, Dhonkal road, Madina Colony, Wazirabad, Pakistan') ?></p>
        </div>

        <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs py-3 font-semibold tracking-wider uppercase">Submit Formal Complaint</button>
      </form>
    </div>
  </div>
</section>

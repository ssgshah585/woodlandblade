<section class="py-10 sm:py-12">
  <div class="wb-container">

    <!-- Top Profile & Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-6 mb-8">
      <div>
        <div class="inline-flex items-center gap-2">
          <span class="wb-label">Collector Dashboard</span>
          <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            Verified Collector Account
          </span>
          <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-gold/10 text-champagne border border-gold/30">
            <?= icon('shield-check', 'w-3 h-3 text-gold') ?> 256-Bit SSL Encrypted
          </span>
        </div>
        <h1 class="wb-heading mt-2 text-2xl sm:text-3xl lg:text-4xl font-semibold">Welcome, <?= e($customer['full_name']) ?></h1>
        <p class="text-xs text-silver mt-1 flex flex-wrap items-center gap-3">
          <span><?= e($customer['email']) ?></span>
          <?php if (!empty($customer['phone'])): ?>
            <span class="text-silver/50">â€¢</span>
            <span><?= e($customer['phone']) ?></span>
          <?php endif; ?>
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
        <!-- Theme Toggle -->
        <div class="inline-flex items-center rounded-lg border border-gold/25 bg-graphite/70 p-1 text-[11px]" role="group" aria-label="Customer Panel Theme">
          <span class="px-2 text-silver hidden sm:inline">Theme:</span>
          <button type="button" data-theme-select="dark" class="inline-flex items-center gap-1 rounded-md border border-transparent px-2.5 py-1 font-medium text-silver hover:text-gold transition">
            <?= icon('moon', 'w-3.5 h-3.5') ?> Dark
          </button>
          <button type="button" data-theme-select="light" class="inline-flex items-center gap-1 rounded-md border border-transparent px-2.5 py-1 font-medium text-silver hover:text-gold transition">
            <?= icon('sun', 'w-3.5 h-3.5') ?> Light
          </button>
        </div>
        <a href="<?= e(url('/wishlist')) ?>" class="wb-btn-ghost text-xs">
          <?= icon('heart', 'w-3.5 h-3.5 text-gold') ?> Wishlist
        </a>
        <form action="<?= e(url('/logout')) ?>" method="post">
          <?= csrf_field() ?>
          <button type="submit" class="wb-btn-ghost text-xs text-red-300 border-red-500/30 hover:border-red-400">Sign Out</button>
        </form>
      </div>
    </div>

    <!-- Quick Navigation Hub -->
    <div class="mb-8 flex flex-wrap items-center gap-2 border-b border-white/5 pb-4 text-xs font-medium">
      <a href="#orders" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gold/20 bg-graphite/40 text-champagne hover:border-gold hover:bg-gold/10 transition">
        <?= icon('package', 'w-3.5 h-3.5 text-gold') ?> Orders &amp; Commissions
      </a>
      <a href="#compliance" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gold/20 bg-graphite/40 text-champagne hover:border-gold hover:bg-gold/10 transition">
        <?= icon('shield-check', 'w-3.5 h-3.5 text-gold') ?> Legal &amp; Policy Hub
      </a>
      <a href="#complaints" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gold/20 bg-graphite/40 text-champagne hover:border-gold hover:bg-gold/10 transition">
        <?= icon('flag', 'w-3.5 h-3.5 text-gold') ?> Customer Complaint Facility
      </a>
      <a href="#faqs" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gold/20 bg-graphite/40 text-champagne hover:border-gold hover:bg-gold/10 transition">
        <?= icon('info', 'w-3.5 h-3.5 text-gold') ?> FAQs
      </a>
      <a href="#bag-checkout" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gold/20 bg-graphite/40 text-champagne hover:border-gold hover:bg-gold/10 transition">
        <?= icon('bag', 'w-3.5 h-3.5 text-gold') ?> Bag &amp; Checkout ($10 Shipping)
      </a>
      <a href="#contact-studio" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gold/20 bg-graphite/40 text-champagne hover:border-gold hover:bg-gold/10 transition">
        <?= icon('phone', 'w-3.5 h-3.5 text-gold') ?> Contact &amp; Studio Address
      </a>
    </div>

    <!-- Active Cart & Checkout Banner -->
    <div id="bag-checkout" class="wb-card p-5 sm:p-6 mb-8 border-gold/30 bg-gradient-to-r from-obsidian/95 via-graphite/80 to-obsidian/95">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div class="space-y-1">
          <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gold/15 text-gold text-xs font-serif font-bold">
              <?= (int) ($cartSummary['item_count'] ?? 0) ?>
            </span>
            <h2 class="font-serif text-xl sm:text-2xl text-champagne font-semibold">Shopping Bag &amp; Checkout Status</h2>
          </div>
          <p class="text-xs text-silver">
            <?php if (!empty($cartSummary['items'])): ?>
              You currently have <strong class="text-gold"><?= (int) $cartSummary['item_count'] ?> item(s)</strong> reserved in your active collection bag.
            <?php else: ?>
              Your collection bag is empty. Explore our authentic Damascus blades and bespoke camp axes.
            <?php endif; ?>
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs">
          <div class="bg-obsidian/80 border border-white/10 rounded-xl px-4 py-2.5">
            <div class="text-[10px] text-silver uppercase tracking-wider">Bag Subtotal</div>
            <div class="font-serif text-sm font-semibold text-champagne"><?= money($cartSummary['subtotal'] ?? 0, active_currency(), true) ?></div>
          </div>
          <div class="bg-obsidian/80 border border-gold/25 rounded-xl px-4 py-2.5">
            <div class="text-[10px] text-gold uppercase tracking-wider">Courier Shipping</div>
            <div class="font-serif text-sm font-semibold text-gold"><?= money($cartSummary['shipping_amount'] ?? 10.0, active_currency(), true) ?> <span class="text-[10px] text-silver font-normal">(USD $10)</span></div>
          </div>
          <div class="bg-obsidian/80 border border-white/10 rounded-xl px-4 py-2.5">
            <div class="text-[10px] text-silver uppercase tracking-wider">Est. Checkout Total</div>
            <div class="font-serif text-sm font-semibold text-champagne"><?= money($cartSummary['grand_total'] ?? 0, active_currency(), true) ?></div>
          </div>

          <div class="flex items-center gap-2">
            <a href="<?= e(url('/cart')) ?>" class="wb-btn-ghost text-xs py-2.5 px-4">Review Bag</a>
            <a href="<?= e(url('/checkout')) ?>" class="wb-btn-primary text-xs py-2.5 px-5">
              Secure Checkout <?= icon('arrow-right', 'w-3.5 h-3.5 inline ml-1') ?>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Grid Section -->
    <div class="grid gap-8 lg:grid-cols-12">

      <!-- Left Column (Orders, Commissions, Complaints) -->
      <div class="lg:col-span-7 space-y-8">

        <!-- Orders Section -->
        <div id="orders" class="wb-card p-6">
          <div class="flex items-center justify-between mb-4">
            <h2 class="font-serif text-2xl text-gold">Order History</h2>
            <a href="<?= e(url('/shop')) ?>" class="text-xs text-silver hover:text-gold transition">Browse Catalog &rarr;</a>
          </div>

          <?php if (empty($orders)): ?>
            <div class="rounded-xl border border-white/5 bg-obsidian/40 p-6 text-center">
              <p class="text-xs text-silver">You have not placed any orders yet.</p>
              <a href="<?= e(url('/shop')) ?>" class="wb-btn-primary mt-4 inline-block text-xs">Explore Damascus Collection</a>
            </div>
          <?php else: ?>
            <div class="space-y-3">
              <?php foreach ($orders as $o): ?>
                <div class="rounded-xl border border-white/10 bg-obsidian/70 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="font-semibold text-champagne font-mono"><?= e($o['order_number']) ?></span>
                      <span class="px-2 py-0.5 rounded text-[10px] uppercase font-semibold <?= $o['payment_status'] === 'fully_paid' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($o['payment_status'] === 'verification_pending' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'bg-red-500/10 text-red-400 border border-red-500/30') ?>">
                        <?= e(str_replace('_', ' ', $o['payment_status'])) ?>
                      </span>
                    </div>
                    <p class="text-silver/80 mt-1">Placed: <?= format_dt($o['created_at'], 'M j, Y') ?> &bull; Fulfillment: <?= e(ucfirst($o['fulfillment_status'])) ?></p>
                  </div>
                  <div class="flex items-center gap-3">
                    <span class="font-serif text-sm font-semibold text-gold"><?= money($o['grand_total'], $o['currency_code'] ?? 'USD') ?></span>
                    <a href="<?= e(url('/account/order/' . $o['order_number'])) ?>" class="wb-btn-ghost text-xs py-1 px-3">
                      View Details &amp; Wire Slip
                    </a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Custom Commissions Section -->
        <?php if (!empty($customOrders)): ?>
          <div class="wb-card p-6">
            <h2 class="font-serif text-2xl text-gold mb-4">Custom Blade Commissions</h2>
            <div class="space-y-3">
              <?php foreach ($customOrders as $co): ?>
                <div class="rounded-xl border border-white/10 bg-obsidian/70 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                  <div>
                    <span class="font-mono font-semibold text-champagne"><?= e($co['order_number']) ?></span>
                    <span class="ml-2 px-2 py-0.5 rounded text-[10px] uppercase font-semibold bg-gold/10 text-gold border border-gold/30">
                      <?= e(str_replace('_', ' ', $co['status'])) ?>
                    </span>
                    <p class="text-silver/80 mt-1"><?= e($co['blade_type']) ?> &bull; <?= e($co['steel_preference']) ?></p>
                  </div>
                  <a href="<?= e(url('/custom-order/track/' . $co['tracking_token'])) ?>" class="wb-btn-ghost text-xs py-1 px-3">
                    Track Commission
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Customer Complaint Facility -->
        <div id="complaints" class="wb-card p-6 border-gold/20">
          <div class="flex items-center justify-between mb-3">
            <div>
              <span class="wb-label text-[10px]">Merchant Support &amp; Arbitration</span>
              <h2 class="font-serif text-2xl text-gold font-semibold">Customer Complaint Facility</h2>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-medium bg-gold/10 text-champagne border border-gold/30">
              <?= icon('shield-check', 'w-3 h-3 text-gold') ?> Formal Ticket Desk
            </span>
          </div>

          <p class="text-xs text-silver mb-5 leading-relaxed">
            We hold our handcrafted blades and customer relationships to the highest standards. If you encountered an issue with your blade shipment, payment receipt verification, craftsmanship defect, or order handling, submit a formal complaint below. Each submission generates a trackable reference ID (<code class="text-gold">CMP-...</code>) and is assigned to studio management within 24 business hours.
          </p>

          <!-- Complaint Submission Form -->
          <form action="<?= e(url('/account/complaint/submit')) ?>" method="post" class="space-y-4 rounded-xl border border-white/10 bg-obsidian/60 p-4 sm:p-5">
            <?= csrf_field() ?>

            <div class="grid gap-3 sm:grid-cols-2">
              <div>
                <label class="block text-xs text-silver mb-1 font-medium">Complaint Category <span class="text-red-400">*</span></label>
                <select name="category" required class="wb-select text-xs">
                  <option value="Damaged or Defective Blade">Damaged or Defective Blade</option>
                  <option value="Shipping Delay / Lost Parcel">Shipping Delay / Lost Parcel</option>
                  <option value="Payment Verification Issue">Payment Verification Issue</option>
                  <option value="Specification Mismatch">Specification / Steel Mismatch</option>
                  <option value="Return / Refund Request">Return / Refund Request</option>
                  <option value="Other Collector Concern">Other Collector Concern</option>
                </select>
              </div>

              <div>
                <label class="block text-xs text-silver mb-1 font-medium">Related Order Number (Optional)</label>
                <select name="order_id" class="wb-select text-xs">
                  <option value="">â€” Not Order Specific â€”</option>
                  <?php foreach ($orders as $ord): ?>
                    <option value="<?= (int) $ord['id'] ?>">Order <?= e($ord['order_number']) ?> (<?= money($ord['grand_total'], $ord['currency_code'] ?? 'USD') ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs text-silver mb-1 font-medium">Subject / Headline <span class="text-red-400">*</span></label>
              <input type="text" name="subject" required placeholder="Brief summary of your grievance (e.g. Scabbard fit issue on order #...)" class="wb-input text-xs">
            </div>

            <div>
              <label class="block text-xs text-silver mb-1 font-medium">Detailed Grievance &amp; Desired Resolution <span class="text-red-400">*</span></label>
              <textarea name="message" rows="4" required placeholder="Please describe what occurred in detail, including tracking details, delivery condition, or bank slip info. If replacement or refund is requested, note your preference." class="wb-input text-xs leading-relaxed"></textarea>
            </div>

            <div class="flex items-center justify-between pt-2">
              <span class="text-[11px] text-silver/70">
                Resolution SLA: 24â€“48 hours &bull; Escalated directly to Master Artisan &amp; Support Lead
              </span>
              <button type="submit" class="wb-btn-primary text-xs py-2 px-5">
                Submit Formal Complaint
              </button>
            </div>
          </form>

          <!-- Previous Complaints List -->
          <div class="mt-6">
            <h3 class="text-sm font-semibold text-champagne mb-3">Your Complaint Records</h3>
            <?php if (empty($complaints)): ?>
              <p class="text-xs text-silver/70 italic">No formal complaints submitted under this account. All orders currently in good standing.</p>
            <?php else: ?>
              <div class="space-y-3">
                <?php foreach ($complaints as $cmp): ?>
                  <div class="rounded-xl border border-white/10 bg-obsidian/80 p-4 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/5 pb-2 mb-2">
                      <div class="flex items-center gap-2">
                        <span class="font-mono font-semibold text-gold"><?= e($cmp['complaint_ref'] ?? 'CMP-' . $cmp['id']) ?></span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold <?= $cmp['status'] === 'resolved' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($cmp['status'] === 'in_progress' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'bg-red-500/10 text-red-400 border border-red-500/30') ?>">
                          <?= e(strtoupper($cmp['status'])) ?>
                        </span>
                      </div>
                      <span class="text-silver/60 text-[11px]"><?= format_dt($cmp['created_at'], 'M j, Y Â· g:i A') ?></span>
                    </div>
                    <div class="font-medium text-champagne"><?= e($cmp['subject']) ?></div>
                    <p class="text-silver/80 mt-1 text-[11px] leading-relaxed"><?= nl2br(e($cmp['message'])) ?></p>
                    <?php if (!empty($cmp['admin_notes'])): ?>
                      <div class="mt-3 p-3 rounded-lg bg-gold/5 border border-gold/20 text-champagne text-[11px]">
                        <strong class="text-gold">Artisan Support Team Reply:</strong>
                        <p class="mt-1 text-silver leading-relaxed"><?= nl2br(e($cmp['admin_notes'])) ?></p>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </div>

      <!-- Right Column (Saved Addresses, Profile & Security) -->
      <div class="lg:col-span-5 space-y-8">

        <!-- Saved Addresses -->
        <div class="wb-card p-6">
          <h2 class="font-serif text-2xl text-gold mb-4">Delivery Addresses</h2>
          <?php if (empty($addresses)): ?>
            <p class="text-xs text-silver mb-4">No shipping addresses saved yet.</p>
          <?php else: ?>
            <div class="space-y-3 mb-6">
              <?php foreach ($addresses as $addr): ?>
                <div class="rounded-xl border border-white/10 bg-obsidian/60 p-4 flex justify-between gap-3 text-xs">
                  <div>
                    <p class="font-semibold text-champagne"><?= e($addr['label']) ?> â€” <?= e($addr['full_name']) ?></p>
                    <p class="text-silver mt-1"><?= e($addr['address_line1']) ?>, <?= e($addr['city']) ?>, <?= e($addr['country_name']) ?> <?= e($addr['postal_code']) ?></p>
                    <p class="text-silver/70"><?= e($addr['phone']) ?></p>
                  </div>
                  <form action="<?= e(url('/account/address/delete')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="address_id" value="<?= (int) $addr['id'] ?>">
                    <button type="submit" class="text-red-400 hover:underline">Delete</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form action="<?= e(url('/account/address/save')) ?>" method="post" class="grid gap-3 sm:grid-cols-2 border-t border-white/10 pt-5">
            <?= csrf_field() ?>
            <input type="text" name="label" placeholder="Label (e.g. Home, Studio)" class="wb-input text-xs">
            <input type="text" name="full_name" required placeholder="Recipient Name" class="wb-input text-xs">
            <input type="text" name="phone" required placeholder="Phone Number" class="wb-input text-xs">
            <select name="country_code" class="wb-select text-xs">
              <?php foreach ($countries as $code => $cName): ?>
                <option value="<?= e($code) ?>"><?= e($cName) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="city" required placeholder="City" class="wb-input text-xs">
            <input type="text" name="postal_code" placeholder="Postal Code" class="wb-input text-xs">
            <input type="text" name="address_line1" required placeholder="Street Address" class="wb-input text-xs sm:col-span-2">
            <button type="submit" class="wb-btn-secondary text-xs sm:col-span-2">Save New Address</button>
          </form>
        </div>

        <!-- Profile Settings -->
        <div class="wb-card p-6">
          <h2 class="font-serif text-2xl text-gold mb-4">Profile &amp; Security</h2>
          <form action="<?= e(url('/account/profile')) ?>" method="post" class="space-y-4">
            <?= csrf_field() ?>
            <div>
              <label class="block text-xs text-silver mb-1">Full Name</label>
              <input type="text" name="full_name" required value="<?= e($customer['full_name']) ?>" class="wb-input text-xs">
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">Email (Account Primary)</label>
              <input type="email" disabled value="<?= e($customer['email']) ?>" class="wb-input text-xs opacity-70 cursor-not-allowed">
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">Phone Number</label>
              <input type="text" name="phone" value="<?= e($customer['phone'] ?? '') ?>" class="wb-input text-xs">
            </div>
            <div>
              <label class="block text-xs text-silver mb-1">New Password (leave blank to keep current)</label>
              <input type="password" name="new_password" minlength="8" placeholder="Minimum 8 characters" class="wb-input text-xs">
            </div>
            <button type="submit" class="wb-btn-primary w-full text-xs">Update Profile &amp; Password</button>
          </form>
        </div>

      </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 10 MERCHANT AUDIT COMPLIANCE & LEGAL HUB -->
    <!-- ========================================================================= -->
    <div id="compliance" class="mt-12 pt-10 border-t border-white/10 space-y-10">

      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
          <span class="wb-label">Client Protection &amp; Regulatory Compliance</span>
          <h2 class="font-serif text-2xl sm:text-3xl text-gold font-semibold mt-1">Merchant Audit &amp; Collector Policy Hub</h2>
          <p class="text-xs text-silver max-w-2xl mt-1">
            Woodland Blade complies with global e-commerce transparency standards, bladed weapon legal guidelines, and consumer protection frameworks. Review our verified policies below.
          </p>
        </div>
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
            <?= icon('shield-check', 'w-3.5 h-3.5 text-emerald-400') ?> Audit Grade: Verified Compliant
          </span>
        </div>
      </div>

      <!-- 10 Compliance Pillars Grid -->
      <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">

        <!-- Pillar 1: SSL Certificate & Security -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400">
                <?= icon('shield-check', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/30">Active HTTPS</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">1. SSL Certificate &amp; Data Security</h3>
            <p class="text-xs text-silver leading-relaxed">
              Your connection to Woodland Blade is protected by 256-bit TLS/SSL encryption. Customer records, transaction slips, and personal authentication data are stored in isolated encrypted databases with zero plain-text passwords and strict CSRF protection.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px] text-silver">
            <span>Protocol: TLS 1.3 / HTTPS</span>
            <span class="text-emerald-400 font-medium">Secured</span>
          </div>
        </div>

        <!-- Pillar 2: Terms & Conditions -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('document', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">Legal Terms</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">2. Terms &amp; Conditions</h3>
            <p class="text-xs text-silver leading-relaxed">
              Governs purchases, 18+ bladed weapon legal eligibility, advance bank transfer payment obligations, limited lifetime steel warranty, and binding arbitration dispute resolution.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver">18+ Verification Required</span>
            <a href="<?= e(url('/terms-and-conditions')) ?>" class="text-gold hover:underline font-medium">Read Full Terms &rarr;</a>
          </div>
        </div>

        <!-- Pillar 3: Privacy Policy -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('lock-closed', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">GDPR &bull; CCPA</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">3. Privacy Policy</h3>
            <p class="text-xs text-silver leading-relaxed">
              Explains how your personal data is collected solely for order delivery and customer support. Woodland Blade strictly guarantees <strong>zero data monetization</strong>: we never sell, lease, or share your data with advertisers.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver">Zero 3rd-Party Sales</span>
            <a href="<?= e(url('/privacy-policy')) ?>" class="text-gold hover:underline font-medium">Read Privacy Policy &rarr;</a>
          </div>
        </div>

        <!-- Pillar 4: Refund Policy -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('refresh', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">14-Day Window</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">4. Refund Policy</h3>
            <p class="text-xs text-silver leading-relaxed">
              Collectors are entitled to a full refund within 14 calendar days of delivery for standard catalog blades. Refunds are issued via the original bank wire transfer within 5â€“7 business days following studio inspection. Custom bespoke blades are non-refundable.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver">Method: Bank Wire Reversal</span>
            <a href="<?= e(url('/refund-policy')) ?>" class="text-gold hover:underline font-medium">Read Refund Policy &rarr;</a>
          </div>
        </div>

        <!-- Pillar 5: Return & Exchange Policy -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('switch-horizontal', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">RMA Procedure</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">5. Return &amp; Exchange Policy</h3>
            <p class="text-xs text-silver leading-relaxed">
              Step-by-step RMA procedure for knife and sword exchanges. Items must be safely packaged with blade tip guards and sheaths in original presentation boxes. Studio covers shipping if exchange is due to a craftsmanship defect.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver">Tip-Guarded Return Packing</span>
            <a href="<?= e(url('/return-exchange-policy')) ?>" class="text-gold hover:underline font-medium">Read Return Policy &rarr;</a>
          </div>
        </div>

        <!-- Pillar 6: Shipping & Delivery Policy ($10 USD) -->
        <div class="wb-card p-5 border-gold/30 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('truck', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">$10 USD Flat Rate</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">6. Shipping &amp; Delivery Policy</h3>
            <p class="text-xs text-silver leading-relaxed">
              Standard insured courier dispatch fee is fixed at <strong>$10.00 USD</strong> for active bag orders. Priority delivery via UPS / FedEx / DHL Express with full tracking numbers: North America (3â€“5 days), Europe &amp; UK (5â€“8 days), Worldwide (7â€“14 days).
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-gold font-medium">Flat $10.00 Courier Fee</span>
            <a href="<?= e(url('/shipping-policy')) ?>" class="text-gold hover:underline font-medium">Read Shipping Policy &rarr;</a>
          </div>
        </div>

        <!-- Pillar 7: Contact Us & Permanent Address -->
        <div id="contact-studio" class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('phone', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-champagne bg-obsidian px-2 py-0.5 rounded border border-white/10">Official Studio</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">7. Contact &amp; Permanent Business Address</h3>
            <div class="text-xs text-silver space-y-1.5 leading-relaxed">
              <p><strong class="text-gold">Email:</strong> woodlandbladesco@gmail.com</p>
              <p><strong class="text-gold">Phone:</strong> +92 (336) 811-3047</p>
              <p><strong class="text-gold">WhatsApp:</strong> +92 (336) 811-3047</p>
              <p><strong class="text-gold">Address:</strong> Woodland Blade, Dhonkal road, Madina Colony, Wazirabad, Pakistan</p>
            </div>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver">Support Hours: 9 AM â€“ 7 PM PKT</span>
            <a href="<?= e(url('/contact')) ?>" class="text-gold hover:underline font-medium">Contact Us Page &rarr;</a>
          </div>
        </div>

        <!-- Pillar 8: Genuine Damascus Product Specifications -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('sparkles', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">Handcrafted Guarantee</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">8. Genuine Product Descriptions</h3>
            <p class="text-xs text-silver leading-relaxed">
              Every Woodland Blade is forged using authentic 1095 and 15N20 high-carbon steels folded to 256+ pattern-welded layers, vacuum heat-treated to 58â€“60 HRC with razor-sharp edges, premium hardwood or micarta scales, and hand-stitched cowhide leather sheaths.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver">58â€“60 HRC Certified</span>
            <a href="<?= e(url('/shop')) ?>" class="text-gold hover:underline font-medium">View Blade Catalog &rarr;</a>
          </div>
        </div>

        <!-- Pillar 9: Frequently Asked Questions Link -->
        <div class="wb-card p-5 border-white/10 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold/15 text-gold">
                <?= icon('info', 'w-4 h-4') ?>
              </span>
              <span class="text-[10px] uppercase font-semibold text-gold bg-gold/10 px-2 py-0.5 rounded border border-gold/30">Collector Knowledge</span>
            </div>
            <h3 class="font-serif text-lg text-champagne font-semibold mb-2">9. Frequently Asked Questions</h3>
            <p class="text-xs text-silver leading-relaxed">
              Detailed answers covering order placement, advance bank wire procedures, $10 USD courier shipping, international customs clearance, Damascus blade oiling, and returns.
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between text-[11px]">
            <span class="text-silver"><?= count($faqs) ?> Verified Answers</span>
            <a href="#faqs" class="text-gold hover:underline font-medium">Browse FAQs Below &darr;</a>
          </div>
        </div>

      </div>

      <!-- Pillar 10 & 11: Interactive FAQ Accordion -->
      <div id="faqs" class="wb-card p-6 border-gold/20">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
          <div>
            <span class="wb-label text-[10px]">Instant Answers</span>
            <h2 class="font-serif text-2xl text-gold font-semibold">Frequently Asked Questions</h2>
          </div>
          <a href="<?= e(url('/faq')) ?>" class="text-xs text-silver hover:text-gold transition">Open Full FAQ Page &rarr;</a>
        </div>

        <div class="space-y-3" id="wb-customer-faq-accordion">
          <?php foreach ($faqs as $idx => $f): ?>
            <details class="group rounded-xl border border-white/10 bg-obsidian/70 p-4 transition open:border-gold/40 open:bg-obsidian" <?= $idx < 2 ? 'open' : '' ?>>
              <summary class="flex cursor-pointer items-center justify-between gap-3 text-xs sm:text-sm font-semibold text-champagne list-none">
                <span class="flex items-center gap-2">
                  <span class="text-[10px] font-mono text-gold uppercase px-2 py-0.5 rounded bg-gold/10 border border-gold/20"><?= e($f['category'] ?? 'General') ?></span>
                  <span><?= e($f['question_en']) ?></span>
                </span>
                <span class="transition group-open:rotate-180 text-gold text-base font-bold">&darr;</span>
              </summary>
              <div class="mt-3 border-t border-white/5 pt-3 text-xs text-silver leading-relaxed">
                <?= nl2br(e($f['answer_en'])) ?>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

  </div>
</section>

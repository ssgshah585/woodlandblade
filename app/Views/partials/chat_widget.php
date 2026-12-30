<?php
$settings = $siteSettings ?? [];
$aiOn = ($settings['support_ai_enabled'] ?? '1') === '1';
$liveOn = ($settings['support_live_enabled'] ?? '1') === '1';
if (!$aiOn && !$liveOn) {
    return;
}

$accent = \App\Helpers\Security::isSafeHexColor((string) ($settings['support_widget_accent'] ?? '#C4A46A'), '#C4A46A');
$hdrBg = \App\Helpers\Security::isSafeHexColor((string) ($settings['support_widget_header_bg'] ?? '#121815'), '#121815');
$cust = $currentCustomer ?? [];
?>
<div
  id="wb-support-root"
  data-bootstrap-url="<?= e(url('/api/support/bootstrap')) ?>"
  data-history-url="<?= e(url('/api/support/history')) ?>"
  data-msg-url="<?= e(url('/api/support/message')) ?>"
  data-upload-url="<?= e(url('/api/support/upload')) ?>"
  data-handoff-url="<?= e(url('/api/support/handoff')) ?>"
  data-poll-url="<?= e(url('/api/support/poll')) ?>"
  data-typing-url="<?= e(url('/api/support/typing')) ?>"
  data-lang-url="<?= e(url('/api/support/language')) ?>"
  data-products-url="<?= e(url('/api/support/products')) ?>"
  data-share-url="<?= e(url('/api/support/share-product')) ?>"
  data-rating-url="<?= e(url('/api/support/rating')) ?>"
  data-new-url="<?= e(url('/api/support/new')) ?>"
  data-cust-name="<?= e((string) ($cust['full_name'] ?? '')) ?>"
  data-cust-email="<?= e((string) ($cust['email'] ?? '')) ?>"
  data-cust-phone="<?= e((string) ($cust['phone'] ?? '')) ?>"
  style="--wb-chat-accent: <?= e($accent) ?>; --wb-chat-hdr: <?= e($hdrBg) ?>;"
>
  <!-- Bottom-Right Floating Luxury Chat Launcher -->
  <button
    id="wb-chat-launcher"
    type="button"
    aria-label="Open Customer Support & Live Chat"
    aria-expanded="false"
    aria-controls="wb-chat-window"
    class="wb-chat-launcher wb-sheen fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-[60] inline-flex items-center gap-2.5 rounded-full px-3.5 sm:px-4 h-12 sm:h-13 text-xs font-semibold uppercase tracking-[0.16em]"
  >
    <span class="relative inline-flex items-center justify-center">
      <?= icon('message', 'w-5 h-5 text-gold') ?>
      <span id="wb-chat-presence-dot" class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-emerald-400 ring-2 ring-obsidian"></span>
    </span>
    <span class="hidden sm:inline text-champagne">Chat Support</span>
    <span id="wb-chat-unread-badge" class="hidden rounded-full bg-gold px-1.5 py-0.5 text-[10px] font-bold text-obsidian leading-none">1</span>
  </button>

  <!-- Rounded Frosted Glass Chat Window -->
  <section
    id="wb-chat-window"
    role="dialog"
    aria-label="Woodland Blade Chat Support & Live Help"
    aria-hidden="true"
    class="needs-contact wb-chat-window hidden fixed bottom-4 right-3 sm:bottom-6 sm:right-6 z-[62] flex flex-col overflow-hidden rounded-2xl border border-gold/30 shadow-[0_28px_70px_-12px_rgba(0,0,0,0.88)]"
  >
    <!-- Header Bar -->
    <div id="wb-chat-header" class="shrink-0 relative overflow-hidden border-b border-gold/20 px-4 py-3" style="background: linear-gradient(135deg, var(--wb-chat-hdr, #121815), #0C0E0D);">
      <div class="damascus-pattern pointer-events-none absolute inset-0 opacity-35"></div>
      <div class="relative z-10 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
          <?= brand_monogram_html($settings, 'h-8 w-8 shrink-0') ?>
          <div class="min-w-0">
            <p class="font-serif text-[13px] font-semibold tracking-wide text-champagne uppercase truncate">Chat Support</p>
            <div class="flex items-center gap-1.5 text-[10px] text-silver/85">
              <span id="wb-chat-status-dot" class="h-1.5 w-1.5 rounded-full bg-emerald-400 shrink-0"></span>
              <span id="wb-chat-status-text" class="truncate">24/7 AI + Live Support</span>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-1 shrink-0 text-[10px]">
          <button type="button" id="wb-chat-history-btn" title="Previous Chats" aria-label="Previous Chats" aria-expanded="false" class="flex h-7 w-7 items-center justify-center rounded-full border border-white/10 bg-white/5 text-silver hover:border-gold hover:text-gold transition">
            <?= icon('history', 'w-3.5 h-3.5') ?>
          </button>
          <button type="button" id="wb-chat-new-btn" title="Start New Conversation" aria-label="New Conversation" class="flex h-7 w-7 items-center justify-center rounded-full border border-white/10 bg-white/5 text-silver hover:border-gold hover:text-gold transition">
            <?= icon('plus', 'w-3.5 h-3.5') ?>
          </button>
          <button type="button" id="wb-chat-expand-btn" title="Maximize / Restore Window" aria-label="Expand Chat Window" class="flex h-7 w-7 items-center justify-center rounded-full border border-white/10 bg-white/5 text-silver hover:border-gold hover:text-gold transition">
            <?= icon('maximize', 'w-3.5 h-3.5') ?>
          </button>
          <button type="button" id="wb-chat-minimize-btn" title="Minimize Chat" aria-label="Minimize Chat" class="flex h-7 w-7 items-center justify-center rounded-full border border-white/10 bg-white/5 text-silver hover:border-gold hover:text-gold transition">
            <?= icon('minus', 'w-3.5 h-3.5') ?>
          </button>
          <button type="button" id="wb-chat-close-btn" title="Close Chat" aria-label="Close Chat" class="flex h-7 w-7 items-center justify-center rounded-full border border-white/10 bg-white/5 text-silver hover:border-gold hover:text-gold transition">
            <?= icon('close', 'w-3.5 h-3.5') ?>
          </button>
        </div>
      </div>
    </div>

    <style>
      #wb-chat-window.needs-contact > :not(#wb-chat-header):not(#wb-contact),
      #wb-chat-window.needs-contact :is(#wb-chat-new-btn,#wb-chat-history-btn),
      #wb-chat-window:not(.needs-contact) #wb-contact {display:none!important}
      #wb-contact {overflow:auto; padding:18px; font-size:13px; color:#efe9db}
      #wb-contact label {display:block;margin:12px 0 4px}
      #wb-contact :is(input,select) {display:block;width:100%;font-size:16px;padding:9px;margin-top:4px;color:#fff;background:#17221f;border:1px solid #86744e;border-radius:8px}
      #wb-contact button {width:100%;margin-top:12px;padding:12px}
      #wb-contact [role=alert] {color:#ffb8ad}
    </style>
    <form id="wb-contact" method="post">
      <h3 class="font-serif text-xl text-champagne">Before we chat</h3>
      <p class="text-silver">We’ll use these details to follow up on your question. All fields are required.</p>
      <label>Full name<input name="name" autocomplete="name" required maxlength="120" value="<?= e((string) ($cust['full_name'] ?? '')) ?>"></label>
      <label>Email address<input name="email" type="email" autocomplete="email" required maxlength="180" value="<?= e((string) ($cust['email'] ?? '')) ?>"></label>
      <label>Country or region<select name="country" required autocomplete="country">
        <option value="">Choose a calling code</option>
        <?php foreach (\App\Services\ChatContact::countries() as $iso => [$region, $dial]): ?>
          <option value="<?= e($iso) ?>"><?= e($region) ?> (+<?= e($dial) ?>)</option>
        <?php endforeach; ?>
      </select></label>
      <label>Mobile number<input name="phone" type="tel" maxlength="40" required autocomplete="tel-national" value="<?= e((string) ($cust['phone'] ?? '')) ?>"></label>
      <p role="alert"></p>
      <button type="submit" class="wb-btn-primary">Start chat</button>
    </form>

    <!-- Previous Conversations Drawer -->
    <div id="wb-chat-history-panel" class="hidden flex-1 min-h-0 flex-col overflow-y-auto overscroll-contain p-3.5 space-y-2.5 text-xs">
      <div class="flex items-center justify-between gap-2 border-b border-gold/20 pb-2">
        <span class="font-semibold uppercase tracking-wider text-[11px] text-gold">Previous Chats</span>
        <div class="flex items-center gap-1.5">
          <button type="button" id="wb-history-new-btn" class="rounded-full border border-gold/40 bg-gold/10 px-2.5 py-0.5 text-[10px] font-semibold text-gold hover:bg-gold hover:text-obsidian transition">+ New Chat</button>
          <button type="button" id="wb-history-back" class="rounded-full border border-white/15 px-2.5 py-0.5 text-[10px] text-silver hover:border-gold hover:text-gold transition">Back</button>
        </div>
      </div>
      <div id="wb-history-list" class="space-y-2">
        <div class="py-8 text-center text-silver/70 text-[11px]">Loading previous conversations…</div>
      </div>
    </div>

    <!-- Scrollable Message Body -->
    <div id="wb-chat-messages" class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-3.5 space-y-3 text-xs">
      <div class="py-10 text-center text-silver/70 text-[11px]">Connecting to Woodland Blade Chat Support…</div>
    </div>

    <!-- Live Typing Indicator -->
    <div id="wb-chat-typing" class="hidden shrink-0 px-4 py-1 text-[11px] italic text-gold flex items-center gap-2">
      <span class="inline-flex gap-1"><i class="h-1.5 w-1.5 rounded-full bg-gold animate-bounce"></i><i class="h-1.5 w-1.5 rounded-full bg-gold animate-bounce" style="animation-delay:120ms"></i><i class="h-1.5 w-1.5 rounded-full bg-gold animate-bounce" style="animation-delay:240ms"></i></span>
      <span id="wb-chat-typing-label">Woodland specialist is typing…</span>
    </div>

    <!-- Inline Live Support / Offline Contact Form Panel -->
    <form id="wb-chat-handoff-panel" class="hidden shrink-0 max-h-[55dvh] overflow-y-auto overscroll-contain border-t border-gold/25 bg-forest-dark/35 p-3.5 space-y-2 text-xs">
      <div class="flex items-center justify-between">
        <span class="font-semibold text-gold text-[11px] uppercase tracking-wider">Connect With Our Human Team</span>
        <button type="button" id="wb-handoff-cancel" class="text-silver hover:text-gold text-[11px]">Cancel</button>
      </div>
      <textarea name="issue" rows="2" placeholder="Briefly describe how we can help (custom blade, wholesale, order)..." class="wb-input py-1.5 px-2.5 text-base sm:text-xs resize-none"></textarea>
      <button type="submit" class="wb-btn-primary w-full py-2 text-xs">Start Live Support Chat</button>
    </form>

    <!-- Inline Product Share Picker -->
    <div id="wb-chat-product-picker" class="hidden shrink-0 border-t border-gold/25 bg-obsidian/95 p-3 space-y-2 text-xs max-h-56 overflow-y-auto">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-gold">Share a Product in Chat</span>
        <button type="button" id="wb-picker-close" class="text-[11px] text-silver hover:text-gold">Close</button>
      </div>
      <input type="text" id="wb-picker-search" placeholder="Filter knife, sword, SKU..." class="wb-input py-1.5 px-2.5 text-base sm:text-xs">
      <div id="wb-picker-list" class="space-y-1.5"></div>
    </div>

    <!-- Post-Resolution CSAT Rating Panel -->
    <div id="wb-chat-rating-card" class="hidden shrink-0 border-t border-gold/25 bg-forest-dark/30 p-3 space-y-2 text-xs text-center">
      <p class="font-semibold text-champagne text-[11px]">How would you rate our support today?</p>
      <div id="wb-chat-stars" class="flex justify-center gap-1.5">
        <?php for ($sIdx = 1; $sIdx <= 5; $sIdx++): ?>
          <button type="button" data-star="<?= $sIdx ?>" class="text-lg text-silver/40 hover:text-gold transition" aria-label="Rate <?= $sIdx ?> stars">&#9733;</button>
        <?php endfor; ?>
      </div>
      <div id="wb-rating-comment-row" class="hidden flex gap-1.5">
        <input type="text" id="wb-rating-comment" placeholder="Optional feedback..." class="wb-input py-1 px-2 text-base sm:text-xs flex-1">
        <button type="button" id="wb-rating-submit" class="wb-btn-primary py-1 px-3 text-[10px]">Submit</button>
      </div>
    </div>

    <!-- Human Escalation Strip + Composer -->
    <div class="shrink-0 border-t border-gold/20 bg-obsidian/90 px-3 pt-2 pb-2.5 space-y-2">
      <div id="wb-chat-human-strip" class="flex items-center justify-between gap-2 text-[10px]">
        <span class="text-silver/65 truncate">Instant AI answers</span>
        <button type="button" id="wb-talk-human-btn" class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-2.5 py-0.5 text-silver hover:border-gold/50 hover:text-gold transition">
          <span class="h-1.5 w-1.5 rounded-full bg-gold/80"></span>
          <span>Talk to a Human</span>
        </button>
      </div>

      <form id="wb-chat-composer" class="flex items-center gap-1.5">
        <input type="file" id="wb-chat-file-input" accept="image/png,image/jpeg,image/webp" class="hidden">
        <button type="button" id="wb-chat-attach-btn" title="Attach Reference Photo (JPG/PNG/WEBP)" class="flex h-8 w-8 items-center justify-center rounded-full border border-white/15 text-silver hover:border-gold hover:text-gold transition shrink-0">
          <?= icon('paperclip', 'w-3.5 h-3.5') ?>
        </button>
        <button type="button" id="wb-chat-share-prod-btn" title="Share a Product Card" class="flex h-8 w-8 items-center justify-center rounded-full border border-white/15 text-silver hover:border-gold hover:text-gold transition shrink-0">
          <?= icon('tag', 'w-3.5 h-3.5') ?>
        </button>
        <input type="text" id="wb-chat-input" dir="ltr" maxlength="2000" placeholder="Ask about Damascus blades, pricing, shipping..." class="wb-input py-1.5 px-3 text-base sm:text-xs rounded-full flex-1 min-w-0">
        <button type="submit" aria-label="Send Message" class="flex h-8 w-8 items-center justify-center rounded-full bg-gold text-obsidian hover:bg-gold-light transition shrink-0">
          <?= icon('send', 'w-3.5 h-3.5') ?>
        </button>
      </form>

      <div class="flex items-center justify-between text-[9px] text-silver/55 px-1">
        <span>Secured chat · <a href="<?= e(url('/page/privacy-policy')) ?>" target="_blank" class="hover:text-gold underline">Privacy Policy</a></span>
        <span>English</span>
      </div>
    </div>
  </section>
</div>


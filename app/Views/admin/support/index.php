<?php
$active = $activeConv;
$displayName = static fn (array $row): string => \App\Services\ChatContact::validName((string) $row['customer_name'])
    ? trim($row['customer_name']) : ($row['customer_email'] ?: ($row['customer_phone'] ?: 'Name unavailable'));
$activeId = $active ? (int) $active['id'] : 0;
$lastMsgId = !empty($messages) ? (int) end($messages)['id'] : 0;
$avgResp = $analytics['avg_response_seconds'] ?? null;
$avgRespLabel = $avgResp === null ? '—' : ($avgResp < 60 ? $avgResp . 's' : round($avgResp / 60, 1) . 'm');
$presStatus = (string) ($availability['status'] ?? 'online');
$curPresMode = (string) ($settings['support_presence_mode'] ?? 'auto');
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">24/7 AI Chat Support &amp; Human Desk</span>
    <h1 class="wb-heading text-3xl font-semibold">Customer Support Console</h1>
  </div>
  <div class="flex flex-wrap items-center gap-2 text-xs">
    <form action="<?= e(url('/admin/support/presence')) ?>" method="post" class="inline-flex items-center gap-2 rounded-xl border border-gold/25 bg-graphite px-3 py-1.5">
      <?= csrf_field() ?>
      <span class="h-2 w-2 rounded-full <?= $presStatus === 'online' ? 'bg-emerald-400' : ($presStatus === 'busy' ? 'bg-amber-400' : 'bg-silver') ?>"></span>
      <span class="text-silver text-[11px]">Presence:</span>
      <select name="presence_mode" onchange="this.form.submit()" class="bg-transparent text-champagne font-semibold focus:outline-none cursor-pointer text-[11px]">
        <option value="auto" <?= $curPresMode === 'auto' ? 'selected' : '' ?>>Auto Schedule (<?= e(ucfirst($presStatus)) ?>)</option>
        <option value="online" <?= $curPresMode === 'online' ? 'selected' : '' ?>>Force Online</option>
        <option value="busy" <?= $curPresMode === 'busy' ? 'selected' : '' ?>>Busy</option>
        <option value="offline" <?= $curPresMode === 'offline' ? 'selected' : '' ?>>Offline</option>
      </select>
    </form>
    <a href="<?= e(url('/admin/support/settings')) ?>" class="wb-btn-secondary py-2 px-3 text-xs"><?= icon('settings', 'w-3.5 h-3.5') ?> Chatbot Settings &amp; FAQs</a>
  </div>
</div>

<!-- Support Analytics Cards & 7-Day Activity Chart -->
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6 mb-6">
  <div class="wb-card p-4">
    <p class="text-[10px] uppercase tracking-wider text-silver">Total Inquiries</p>
    <p class="font-serif text-2xl font-semibold text-champagne mt-1"><?= (int) ($analytics['total_inquiries'] ?? 0) ?></p>
  </div>
  <div class="wb-card p-4">
    <p class="text-[10px] uppercase tracking-wider text-silver">AI-Resolved</p>
    <p class="font-serif text-2xl font-semibold text-emerald-400 mt-1"><?= (int) ($analytics['ai_resolved'] ?? 0) ?></p>
  </div>
  <div class="wb-card p-4">
    <p class="text-[10px] uppercase tracking-wider text-silver">Human Requests</p>
    <p class="font-serif text-2xl font-semibold text-gold mt-1"><?= (int) ($analytics['human_requests'] ?? 0) ?></p>
  </div>
  <div class="wb-card p-4">
    <p class="text-[10px] uppercase tracking-wider text-silver">Pending Queue</p>
    <p class="font-serif text-2xl font-semibold text-amber-300 mt-1"><?= (int) ($analytics['pending_conversations'] ?? 0) ?></p>
  </div>
  <div class="wb-card p-4">
    <p class="text-[10px] uppercase tracking-wider text-silver">Avg Response</p>
    <p class="font-serif text-2xl font-semibold text-champagne mt-1"><?= e($avgRespLabel) ?></p>
  </div>
  <div class="wb-card p-4">
    <p class="text-[10px] uppercase tracking-wider text-silver">CSAT Rating</p>
    <p class="font-serif text-2xl font-semibold text-gold mt-1">
      <?= $analytics['avg_rating'] !== null ? e((string) $analytics['avg_rating']) . ' ★' : '—' ?>
    </p>
    <p class="text-[10px] text-silver/70"><?= (int) ($analytics['rating_count'] ?? 0) ?> review(s)</p>
  </div>
</div>

<!-- Chart Card -->
<div class="wb-card p-4 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
    <span class="wb-label text-[10px]">7-Day Chat Volume (Gold = Total Chats · Emerald = Human Escalations)</span>
  </div>
  <div class="w-full overflow-hidden">
    <canvas data-chart-line data-chart-prefix="" data-height="160" data-chart-series='<?= e(json_encode($analytics['chart_series'] ?? [])) ?>'></canvas>
  </div>
</div>

<!-- Inbox Workspace -->
<div
  id="admin-support-workspace"
  data-active-id="<?= $activeId ?>"
  data-last-msg-id="<?= $lastMsgId ?>"
  data-tab="<?= e($filters['tab']) ?>"
  data-poll-url="<?= e(url('/admin/support/poll')) ?>"
  data-csrf="<?= e(\App\Core\Session::csrfToken()) ?>"
  class="grid gap-6 lg:grid-cols-12 items-start"
>
  <!-- Conversation List Column -->
  <div class="lg:col-span-4 wb-card p-4 space-y-3 min-w-0">
    <!-- Filter Tabs -->
    <div class="flex flex-wrap gap-1.5 text-[11px]">
      <?php foreach ([
        'all' => 'All',
        'ai' => 'AI Chats',
        'live' => 'Live Chats',
        'pending' => 'Pending',
        'resolved' => 'Resolved',
      ] as $tk => $tl):
          $isAct = ($filters['tab'] === $tk);
      ?>
        <a href="<?= e(url('/admin/support?tab=' . $tk . ($filters['q'] ? '&q=' . urlencode($filters['q']) : ''))) ?>"
           class="rounded-full border px-2.5 py-1 transition <?= $isAct ? 'border-gold bg-gold text-obsidian font-semibold' : 'border-white/15 text-silver hover:border-gold/50 hover:text-gold' ?>">
          <?= e($tl) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <form method="get" action="<?= e(url('/admin/support')) ?>" class="flex gap-2">
      <input type="hidden" name="tab" value="<?= e($filters['tab']) ?>">
      <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Search customer, email, subject..." class="wb-input text-xs py-1.5 flex-1 min-w-0">
      <select name="priority" class="wb-select text-xs py-1.5 w-24">
        <option value="">Any Prio</option>
        <?php foreach (['urgent', 'high', 'normal', 'low'] as $pr): ?>
          <option value="<?= $pr ?>" <?= $filters['priority'] === $pr ? 'selected' : '' ?>><?= ucfirst($pr) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="wb-btn-ghost py-1.5 px-2.5 text-xs">Go</button>
    </form>

    <div id="admin-conv-list" class="space-y-2 max-h-[580px] overflow-y-auto pr-1">
      <?php if (empty($conversations)): ?>
        <p class="py-10 text-center text-xs text-silver/70">No conversations matching this filter yet.</p>
      <?php endif; ?>
      <?php foreach ($conversations as $c):
          $isSel = (int) $c['id'] === $activeId;
          $unread = (int) ($c['unread_count'] ?? 0);
          $modeLbl = match ($c['mode']) {
              'human_pending' => ['Pending Agent', 'text-amber-300 border-amber-500/35 bg-amber-950/50'],
              'human_active' => ['Live Human', 'text-emerald-300 border-emerald-500/35 bg-emerald-950/50'],
              'offline_message' => ['Offline Msg', 'text-rose-300 border-rose-500/35 bg-rose-950/50'],
              default => ['AI Bot', 'text-gold border-gold/30 bg-obsidian'],
          };
      ?>
        <a href="<?= e(url('/admin/support?tab=' . urlencode($filters['tab']) . '&id=' . (int) $c['id'])) ?>"
           class="block rounded-xl border p-3 transition <?= $isSel ? 'border-gold bg-forest-dark/45' : 'border-white/10 bg-obsidian/70 hover:border-gold/40' ?>">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="font-semibold text-xs text-champagne truncate">
                <?= e($displayName($c)) ?>
                <?php if (($c['language'] ?? 'en') === 'ur'): ?><span class="ml-1 text-[9px] text-gold border border-gold/30 rounded px-1">UR</span><?php endif; ?>
              </p>
              <p class="text-[10px] text-silver/75 truncate"><?= e($c['customer_email'] ?: 'Website Guest') ?></p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <?php if ($unread > 0): ?>
                <span class="rounded-full bg-gold px-1.5 py-0.2 text-[9px] font-bold text-obsidian"><?= $unread ?></span>
              <?php endif; ?>
              <span class="rounded-full border px-1.5 py-0.5 text-[9px] <?= $modeLbl[1] ?>"><?= $modeLbl[0] ?></span>
            </div>
          </div>
          <p class="mt-1.5 text-[11px] text-silver/85 line-clamp-1"><?= e(strip_tags((string) ($c['last_preview'] ?? ''))) ?></p>
          <div class="mt-1.5 flex items-center justify-between text-[9px] text-silver/60">
            <span class="uppercase"><?= e($c['priority']) ?> · <?= e(str_replace('_', ' ', $c['status'])) ?></span>
            <span><?= e(substr((string) $c['last_message_at'], 5, 11)) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Active Conversation Thread & Details -->
  <div class="lg:col-span-8 space-y-4 min-w-0">
    <?php if (!$active): ?>
      <div class="wb-card p-10 text-center text-xs text-silver">
        Select a conversation on the left to monitor AI replies, join live customer chats, or answer offline inquiries.
      </div>
    <?php else: ?>
      <!-- Conversation Toolbar -->
      <div class="wb-card p-4 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-white/10 pb-3">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="font-serif text-xl font-semibold text-champagne"><?= e($displayName($active)) ?></h2>
              <span class="wb-badge border border-gold/30 bg-obsidian text-gold text-[10px]"><?= e(strtoupper((string) $active['language'])) ?></span>
              <span class="wb-badge border border-white/15 bg-white/5 text-champagne text-[10px]">
                <?= !empty($active['ai_paused']) ? 'AI Paused (Human Mode)' : 'AI Active' ?>
              </span>
            </div>
            <p class="text-xs text-silver mt-0.5">
              <?= e($active['customer_email'] ?: 'No email yet') ?>
              <?php if (!empty($active['customer_phone'])): ?> · <?= e($active['customer_phone']) ?><?php endif; ?>
              <?php if (!empty($active['escalated_reason'])): ?> · <span class="text-amber-300">Reason: <?= e($active['escalated_reason']) ?></span><?php endif; ?>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2 text-xs">
            <form action="<?= e(url('/admin/support/' . $activeId . '/join')) ?>" method="post">
              <?= csrf_field() ?>
              <button type="submit" class="wb-btn-primary py-1.5 px-3 text-[11px]">Join Live Chat</button>
            </form>
            <form action="<?= e(url('/admin/support/' . $activeId . '/toggle-ai')) ?>" method="post">
              <?= csrf_field() ?>
              <button type="submit" class="wb-btn-ghost py-1.5 px-3 text-[11px]">
                <?= !empty($active['ai_paused']) ? 'Reactivate AI Bot' : 'Pause AI Bot' ?>
              </button>
            </form>
          </div>
        </div>

        <form id="chat-moderation" action="<?= e(url('/admin/support/' . $activeId . '/moderate')) ?>" method="post" class="flex flex-wrap items-center gap-2 text-xs">
          <?= csrf_field() ?>
          <input type="hidden" name="through" value="<?= $lastMsgId ?>">
          <button class="wb-btn-ghost text-xs" name="action" value="read">Mark as read</button>
          <button class="wb-btn-ghost text-xs" style="color:#fda4af" name="action" value="delete_chat" onclick="return confirm('Delete this entire conversation and its notes permanently?')">Delete conversation</button>
        </form>
        <form action="<?= e(url('/admin/support/' . $activeId . '/status')) ?>" method="post" class="flex flex-wrap items-center gap-2 text-xs">
          <?= csrf_field() ?>
          <label class="text-[11px] text-silver">Status:</label>
          <select name="status" class="wb-select py-1 px-2 text-xs w-36">
            <?php foreach (['open' => 'Open', 'pending_human' => 'Pending Human', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $sk => $sl): ?>
              <option value="<?= $sk ?>" <?= $active['status'] === $sk ? 'selected' : '' ?>><?= $sl ?></option>
            <?php endforeach; ?>
          </select>
          <label class="text-[11px] text-silver ml-2">Priority:</label>
          <select name="priority" class="wb-select py-1 px-2 text-xs w-28">
            <?php foreach (['low', 'normal', 'high', 'urgent'] as $pr): ?>
              <option value="<?= $pr ?>" <?= $active['priority'] === $pr ? 'selected' : '' ?>><?= ucfirst($pr) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="wb-btn-secondary py-1.5 px-3 text-[11px]">Update Ticket</button>
          <?php if ($active['status'] !== 'resolved'): ?>
            <button type="submit" name="status" value="resolved" class="wb-btn-ghost py-1.5 px-3 text-[11px] text-emerald-300 border-emerald-500/35">Mark Resolved</button>
          <?php else: ?>
            <button type="submit" name="status" value="open" class="wb-btn-ghost py-1.5 px-3 text-[11px] text-amber-300">Reopen Chat</button>
          <?php endif; ?>
        </form>
      </div>

      <!-- Live Chronological Thread -->
      <div class="wb-card p-4 space-y-3">
        <template id="delete-chat-message">
          <form method="post" action="<?= e(url('/admin/support/' . $activeId . '/moderate')) ?>" onsubmit="return confirm('Delete this message permanently from the conversation?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_message">
            <button class="text-silver hover:text-gold" style="font-size:11px" name="message_id">Delete message</button>
          </form>
        </template>
        <div id="admin-chat-thread" class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
          <?php foreach ($messages as $m):
              $st = $m['sender_type'];
              $meta = $m['metadata'] ?? [];
              $align = $st === 'customer' ? 'justify-start' : ($st === 'system' ? 'justify-center' : 'justify-end');
              $bubbleCls = match ($st) {
                  'customer' => 'border-white/15 bg-obsidian text-champagne',
                  'ai' => 'border-gold/25 bg-forest-dark/45 text-champagne',
                  'admin' => 'border-gold/55 bg-gold/15 text-champagne',
                  default => 'border-white/10 bg-white/5 text-silver text-[11px] italic text-center',
              };
          ?>
            <div class="flex <?= $align ?>" data-msg-id="<?= (int) $m['id'] ?>">
              <div class="max-w-[85%] rounded-2xl border px-3.5 py-2.5 text-xs <?= $bubbleCls ?>">
                <?php if ($st !== 'system'): ?>
                  <div class="flex items-center justify-between gap-3 mb-1 text-[10px] text-silver/75">
                    <span class="font-semibold text-gold"><?= e($st === 'customer' ? $displayName($active) : ($m['sender_name'] ?: ucfirst($st))) ?></span>
                    <span><?= e(substr((string) $m['created_at'], 11, 5)) ?> UTC</span>
                  </div>
                <?php endif; ?>

                <div class="whitespace-pre-line leading-relaxed" dir="<?= ($meta['language'] ?? 'en') === 'ur' ? 'rtl' : 'ltr' ?>"><?= e($m['body']) ?></div>

                <?php if ($m['message_type'] === 'image' && !empty($meta['image_url'])): ?>
                  <a href="<?= e($meta['image_url']) ?>" target="_blank" class="block mt-2">
                    <img src="<?= e($meta['thumb_url'] ?? $meta['image_url']) ?>" alt="Customer Attachment" class="max-h-44 rounded-lg border border-gold/25 object-cover">
                  </a>
                <?php endif; ?>

                <?php if ($m['message_type'] === 'product_card' && !empty($meta['product'])): $pc = $meta['product']; ?>
                  <a href="<?= e($pc['url'] ?? '#') ?>" target="_blank" class="mt-2 flex items-center gap-3 rounded-xl border border-gold/30 bg-obsidian/80 p-2 hover:border-gold transition">
                    <img src="<?= e($pc['image'] ?? '') ?>" alt="" class="h-12 w-12 rounded-lg object-cover shrink-0">
                    <div class="min-w-0">
                      <p class="font-semibold text-champagne truncate"><?= e($pc['name'] ?? '') ?></p>
                      <p class="text-[11px] text-gold"><?= e($pc['price_formatted'] ?? '') ?> · <?= e($pc['sku'] ?? '') ?></p>
                    </div>
                  </a>
                <?php endif; ?>

                <?php if ($st === 'admin'): ?>
                  <p class="admin-read-tick mt-1 text-right text-[9px] text-silver/70" data-admin-msg="<?= (int) $m['id'] ?>">
                    <?= !empty($m['is_read_by_customer']) ? '✓✓ Seen by customer' : '✓ Delivered' ?>
                  </p>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <p id="admin-cust-typing" class="hidden text-[11px] italic text-gold">Customer is typing…</p>

        <!-- Real-time Reply & Product Card Composer -->
        <form id="admin-reply-form" action="<?= e(url('/admin/support/' . $activeId . '/reply')) ?>" method="post" class="border-t border-white/10 pt-3 space-y-2.5 text-xs">
          <?= csrf_field() ?>
          <div class="flex flex-wrap items-center gap-2">
            <select id="admin-quick-reply-select" class="wb-select py-1.5 text-xs flex-1 min-w-[160px]">
              <option value="">Insert Quick Reply Template…</option>
              <?php foreach ($quickReplies as $qr): ?>
                <option value="<?= e($qr['body']) ?>"><?= e($qr['title']) ?> <?= $qr['shortcut'] ? '(' . e($qr['shortcut']) . ')' : '' ?></option>
              <?php endforeach; ?>
            </select>

            <select id="admin-product-share-select" name="product_id" class="wb-select py-1.5 text-xs flex-1 min-w-[160px]">
              <option value="">Optional: Share Product Card…</option>
              <?php foreach ($shareableProducts as $sp): ?>
                <option value="<?= (int) $sp['id'] ?>"><?= e($sp['name']) ?> (<?= e($sp['sku']) ?> — <?= e(money(product_effective_price($sp))) ?>)</option>
              <?php endforeach; ?>
            </select>
            <button type="button" id="admin-send-product-btn" class="wb-btn-ghost py-1.5 px-3 text-[11px]">Share Product</button>
          </div>

          <div class="flex gap-2 items-end">
            <textarea id="admin-reply-input" name="message" rows="2" placeholder="Write live human reply to customer (pauses AI automatically)..." class="wb-input text-xs flex-1 resize-none"></textarea>
            <button type="submit" class="wb-btn-primary wb-sheen py-2.5 px-4 text-xs shrink-0"><?= icon('send', 'w-3.5 h-3.5') ?> Send</button>
          </div>
        </form>
      </div>

      <!-- Authorized Context & Internal Notes -->
      <div class="grid gap-4 md:grid-cols-2">
        <div class="wb-card p-4 space-y-2 text-xs">
          <p class="wb-label text-[10px]">Related Orders &amp; Past Inquiries</p>
          <?php if (empty($relatedOrders) && empty($pastInquiries)): ?>
            <p class="text-silver/70">No linked orders or past email inquiries matched yet.</p>
          <?php endif; ?>
          <?php foreach ($relatedOrders as $ro): ?>
            <a href="<?= e(url('/admin/orders/' . (int) $ro['id'])) ?>" class="flex items-center justify-between rounded-lg border border-white/10 bg-obsidian/70 px-3 py-2 hover:border-gold/40">
              <span class="font-semibold text-gold"><?= e($ro['order_number']) ?></span>
              <span class="text-champagne"><?= e(money((float) $ro['grand_total'], (string) $ro['currency_code'])) ?> · <?= e(str_replace('_', ' ', $ro['order_status'])) ?></span>
            </a>
          <?php endforeach; ?>
          <?php foreach ($pastInquiries as $pi): ?>
            <div class="rounded-lg border border-white/10 bg-obsidian/50 px-3 py-1.5 text-[11px] text-silver">
              Inquiry: <?= e($pi['subject'] ?: 'General') ?> (<?= e($pi['status']) ?>)
            </div>
          <?php endforeach; ?>
        </div>

        <div class="wb-card p-4 space-y-2.5 text-xs">
          <p class="wb-label text-[10px]">Internal Staff Notes (Private)</p>
          <form action="<?= e(url('/admin/support/' . $activeId . '/note')) ?>" method="post" class="flex gap-2">
            <?= csrf_field() ?>
            <input type="text" name="note_body" required placeholder="Add private staff note..." class="wb-input text-xs py-1.5 flex-1">
            <button type="submit" class="wb-btn-secondary py-1.5 px-3 text-xs">Save</button>
          </form>
          <div class="space-y-1.5 max-h-36 overflow-y-auto">
            <?php foreach ($notes as $n): ?>
              <div class="rounded-lg border border-white/10 bg-obsidian/70 px-3 py-2 text-[11px]">
                <span class="text-gold font-semibold"><?= e($n['admin_name'] ?: 'Admin') ?>:</span>
                <span class="text-silver"><?= e($n['note_body']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

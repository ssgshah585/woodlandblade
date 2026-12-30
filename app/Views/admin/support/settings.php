<?php
$s = $settings ?? [];
$aiEnabled = ($s['support_ai_enabled'] ?? '1') === '1';
$liveEnabled = ($s['support_live_enabled'] ?? '1') === '1';
$emailAlerts = ($s['support_email_alerts'] ?? '1') === '1';
$provider = (string) ($s['support_ai_provider'] ?? 'builtin_rag');
$rules = array_filter(array_map('trim', explode(',', (string) ($s['support_escalation_rules'] ?? 'human_request,custom_quote,wholesale_negotiation,order_issue,complaint,low_confidence'))));
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <span class="wb-label">Chatbot Intelligence &amp; Knowledge Base</span>
    <h1 class="wb-heading text-3xl font-semibold">AI Chat Support &amp; Settings</h1>
  </div>
  <a href="<?= e(url('/admin/support')) ?>" class="wb-btn-ghost text-xs">&larr; Back to Live Inbox</a>
</div>

<!-- Main AI, Availability & Appearance Settings -->
<form action="<?= e(url('/admin/support/settings/save')) ?>" method="post" class="wb-card p-6 space-y-6 text-xs mb-8">
  <?= csrf_field() ?>
  <div class="grid gap-6 lg:grid-cols-2">
    <!-- Left Column: Toggles, Working Hours & AI Provider -->
    <div class="space-y-4">
      <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Channels, Hours &amp; AI Provider</h2>
      <div class="grid gap-2 sm:grid-cols-2">
        <label class="flex items-center gap-2 rounded-lg border border-white/10 bg-obsidian/70 px-3 py-2.5">
          <input type="checkbox" name="support_ai_enabled" value="1" <?= $aiEnabled ? 'checked' : '' ?>>
          <span>Enable 24/7 AI Support</span>
        </label>
        <label class="flex items-center gap-2 rounded-lg border border-white/10 bg-obsidian/70 px-3 py-2.5">
          <input type="checkbox" name="support_live_enabled" value="1" <?= $liveEnabled ? 'checked' : '' ?>>
          <span>Enable Live Human Chat</span>
        </label>
        <label class="flex items-center gap-2 rounded-lg border border-white/10 bg-obsidian/70 px-3 py-2.5 sm:col-span-2">
          <input type="checkbox" name="support_email_alerts" value="1" <?= $emailAlerts ? 'checked' : '' ?>>
          <span>Send Admin Email Alerts on Live Handoff &amp; Offline Messages</span>
        </label>
      </div>

      <div class="grid gap-3 sm:grid-cols-3">
        <div>
          <label class="block text-silver mb-1">Presence Mode</label>
          <select name="support_presence_mode" class="wb-select text-xs">
            <?php foreach (['auto' => 'Auto Working Hours', 'online' => 'Force Online', 'busy' => 'Busy', 'offline' => 'Offline'] as $mk => $ml): ?>
              <option value="<?= $mk ?>" <?= ($s['support_presence_mode'] ?? 'auto') === $mk ? 'selected' : '' ?>><?= $ml ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-silver mb-1">Work Start</label>
          <input type="time" name="support_work_start" value="<?= e($s['support_work_start'] ?? '08:00') ?>" class="wb-input text-xs">
        </div>
        <div>
          <label class="block text-silver mb-1">Work End</label>
          <input type="time" name="support_work_end" value="<?= e($s['support_work_end'] ?? '20:00') ?>" class="wb-input text-xs">
        </div>
      </div>

      <div class="grid gap-3 sm:grid-cols-2">
        <div>
          <label class="block text-silver mb-1">Active Weekdays (1=Mon .. 7=Sun)</label>
          <input type="text" name="support_work_days" value="<?= e($s['support_work_days'] ?? '1,2,3,4,5,6') ?>" class="wb-input text-xs">
        </div>
        <div>
          <label class="block text-silver mb-1">Closed Chat Retention (Days)</label>
          <input type="number" min="7" max="730" name="support_retention_days" value="<?= (int) ($s['support_retention_days'] ?? 180) ?>" class="wb-input text-xs">
        </div>
      </div>

      <div class="rounded-xl border border-gold/25 bg-obsidian/70 p-4 space-y-3" id="wb-ai-config-box">
        <p class="wb-label text-[10px]">AI Engine &amp; Encrypted API Credentials (Server-Side Only)</p>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-silver mb-1">AI Provider</label>
            <select id="wb-ai-provider" name="support_ai_provider" class="wb-select text-xs">
              <option value="builtin_rag" <?= $provider === 'builtin_rag' ? 'selected' : '' ?>>Built-in Database RAG (Default)</option>
              <option value="openai" <?= $provider === 'openai' ? 'selected' : '' ?>>OpenAI (GPT)</option>
              <option value="gemini" <?= $provider === 'gemini' ? 'selected' : '' ?>>Google Gemini</option>
              <option value="anthropic" <?= $provider === 'anthropic' ? 'selected' : '' ?>>Anthropic Claude</option>
            </select>
          </div>
          <div>
            <label class="block text-silver mb-1">Model Identifier</label>
            <input id="wb-ai-model" type="text" name="support_ai_model" value="<?= e(\App\Services\SupportAiService::normalizeModelForProvider($provider, (string) ($s['support_ai_model'] ?? ''))) ?>" class="wb-input text-xs">
          </div>
        </div>
        <div id="wb-ai-model-presets" class="flex flex-wrap items-center gap-1.5 text-[10px] text-silver/80"></div>
        <div>
          <label class="block text-silver mb-1">
            API Key <?= !empty($hasApiKey) ? '<span class="text-emerald-400">(Encrypted key saved on server — leave blank to keep)</span>' : '(Required for Gemini / OpenAI / Claude)' ?>
          </label>
          <input id="wb-ai-key" type="password" name="support_ai_api_key" value="" autocomplete="new-password" placeholder="<?= !empty($hasApiKey) ? '••••••••••••••••••••••••' : 'sk-..., AIza..., or AQ....' ?>" class="wb-input text-xs">
          <p class="mt-1 text-[10px] text-silver/70">Paste a Gemini (<code class="text-gold">AQ.</code> / <code class="text-gold">AIza</code>), OpenAI (<code class="text-gold">sk-</code>), or Claude (<code class="text-gold">sk-ant-</code>) key — provider &amp; model auto-configure.</p>
          <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <?php if (!empty($hasApiKey)): ?>
              <label class="inline-flex items-center gap-1.5 text-red-300"><input type="checkbox" name="clear_ai_api_key" value="1"> Remove stored API key</label>
            <?php else: ?>
              <span></span>
            <?php endif; ?>
            <button type="button" id="wb-ai-test-btn" data-test-url="<?= e(url('/admin/support/settings/test-ai')) ?>" data-csrf-url="<?= e(url('/admin/csrf-token')) ?>" data-csrf="<?= e(csrf_token()) ?>" class="rounded-lg border border-gold/40 bg-gold/10 px-3 py-1.5 text-[11px] font-semibold text-gold hover:bg-gold hover:text-obsidian transition">
              Test AI Connection
            </button>
          </div>
          <p id="wb-ai-test-status" class="hidden mt-2 rounded-lg border px-3 py-2 text-[11px]"></p>
        </div>
      </div>

      <div>
        <label class="block text-silver mb-1.5">Auto-Escalation Triggers</label>
        <div class="grid gap-1.5 sm:grid-cols-2">
          <?php foreach ([
            'human_request' => 'Customer asks for human/admin',
            'custom_quote' => 'Custom blade quotation inquiry',
            'wholesale_negotiation' => 'Wholesale discount negotiation',
            'order_issue' => 'Complex order change/dispute',
            'complaint' => 'Complaint / damaged product',
            'low_confidence' => 'Unmatched query fallback',
          ] as $rk => $rl): ?>
            <label class="flex items-center gap-2 rounded border border-white/10 bg-obsidian/50 px-2.5 py-1.5">
              <input type="checkbox" name="escalation_rules[]" value="<?= $rk ?>" <?= in_array($rk, $rules, true) ? 'checked' : '' ?>>
              <span><?= e($rl) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Right Column: Appearance & Localized Templates -->
    <div class="space-y-4">
      <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Widget Theme &amp; Welcome Greetings</h2>
      <div class="grid gap-3 sm:grid-cols-2">
        <div>
          <label class="block text-silver mb-1">Widget Accent Color</label>
          <input type="color" name="support_widget_accent" value="<?= e($s['support_widget_accent'] ?? '#C4A46A') ?>" class="h-9 w-full rounded bg-obsidian border border-white/15 cursor-pointer">
        </div>
        <div>
          <label class="block text-silver mb-1">Header Surface Tint</label>
          <input type="color" name="support_widget_header_bg" value="<?= e($s['support_widget_header_bg'] ?? '#121815') ?>" class="h-9 w-full rounded bg-obsidian border border-white/15 cursor-pointer">
        </div>
      </div>

      <div>
        <label class="block text-silver mb-1">Welcome Greeting</label>
        <textarea name="support_welcome_en" rows="5" class="wb-input text-xs"><?= e($s['support_welcome_en'] ?? '') ?></textarea>
      </div>
      <div>
        <label class="block text-silver mb-1">Smart Handover Transfer Message</label>
        <textarea name="support_handoff_message_en" rows="3" class="wb-input text-xs"><?= e($s['support_handoff_message_en'] ?? '') ?></textarea>
      </div>
      <div>
        <label class="block text-silver mb-1">Offline Message Prompt</label>
        <textarea name="support_offline_message_en" rows="3" class="wb-input text-xs"><?= e($s['support_offline_message_en'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <div class="flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-4">
    <button type="submit" class="wb-btn-primary wb-sheen text-xs">Save Support Configuration</button>
    <button type="submit" formaction="<?= e(url('/admin/support/retention/purge')) ?>" formmethod="post" class="wb-btn-ghost text-xs text-amber-300">Purge Expired Closed Conversations</button>
  </div>
</form>

<!-- FAQs Management -->
<div class="grid gap-6 lg:grid-cols-12 mb-8">
  <form action="<?= e(url('/admin/support/faq/save')) ?>" method="post" class="lg:col-span-4 wb-card p-5 space-y-3 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Add Chatbot FAQ</h2>
    <div><label class="block text-silver mb-1">Question *</label><input type="text" name="question_en" required class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Answer *</label><textarea name="answer_en" rows="4" required class="wb-input text-xs"></textarea></div>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="block text-silver mb-1">Category</label><input type="text" name="category" value="General" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Order</label><input type="number" name="display_order" value="0" class="wb-input text-xs"></div>
    </div>
    <div><label class="block text-silver mb-1">Search Keywords (Comma separated)</label><input type="text" name="keywords" placeholder="steel,warranty,delivery" class="wb-input text-xs"></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <button type="submit" class="wb-btn-secondary w-full text-xs">Add FAQ Entry</button>
  </form>

  <div class="lg:col-span-8 wb-card p-5 space-y-3 text-xs">
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Configured Chatbot FAQs (<?= count($faqs) ?>)</h2>
    <div class="space-y-2.5 max-h-[460px] overflow-y-auto pr-1">
      <?php foreach ($faqs as $f): ?>
        <div class="rounded-xl border border-white/10 bg-obsidian/70 p-3 space-y-1.5">
          <div class="flex items-start justify-between gap-2">
            <div>
              <span class="wb-badge bg-white/10 text-gold text-[10px] mr-1"><?= e($f['category']) ?></span>
              <span class="font-semibold text-champagne"><?= e($f['question_en']) ?></span>
            </div>
            <form action="<?= e(url('/admin/support/faq/' . (int) $f['id'] . '/delete')) ?>" method="post" data-confirm="Delete this FAQ?">
              <?= csrf_field() ?>
              <button type="submit" class="text-red-300 hover:underline text-[11px] shrink-0">Delete</button>
            </form>
          </div>
          <p class="text-silver text-[11px]"><?= e($f['answer_en']) ?></p>
          <?php if (!empty($f['keywords'])): ?><p class="text-[10px] text-silver/60">Keywords: <?= e($f['keywords']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Knowledge Documents & Quick Replies -->
<div class="grid gap-6 lg:grid-cols-2">
  <div class="wb-card p-5 space-y-4 text-xs">
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Approved Knowledge Documents</h2>
    <form action="<?= e(url('/admin/support/doc/save')) ?>" method="post" class="space-y-2.5">
      <?= csrf_field() ?>
      <div class="grid grid-cols-3 gap-2">
        <input type="text" name="title" required placeholder="Document Title" class="wb-input text-xs col-span-2">
        <input type="text" name="topic" value="Policy" placeholder="Topic" class="wb-input text-xs">
      </div>
      <textarea name="content" rows="3" required placeholder="Approved business policy, metallurgical fact, or shipping details for AI..." class="wb-input text-xs"></textarea>
      <input type="hidden" name="is_active" value="1">
      <button type="submit" class="wb-btn-secondary text-xs">Save Knowledge Entry</button>
    </form>
    <div class="space-y-2 max-h-60 overflow-y-auto">
      <?php foreach ($docs as $d): ?>
        <div class="rounded-lg border border-white/10 bg-obsidian/70 p-3">
          <div class="flex items-center justify-between">
            <strong class="text-champagne"><?= e($d['title']) ?> <span class="text-gold text-[10px]">[<?= e($d['topic']) ?>]</span></strong>
            <form action="<?= e(url('/admin/support/doc/' . (int) $d['id'] . '/delete')) ?>" method="post">
              <?= csrf_field() ?><button class="text-red-300 hover:underline text-[11px]">Delete</button>
            </form>
          </div>
          <p class="text-silver mt-1 text-[11px]"><?= e($d['content']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="wb-card p-5 space-y-4 text-xs">
    <h2 class="font-serif text-xl text-gold border-b border-white/10 pb-2">Admin Quick Replies</h2>
    <form action="<?= e(url('/admin/support/quick-reply/save')) ?>" method="post" class="space-y-2.5">
      <?= csrf_field() ?>
      <div class="grid grid-cols-3 gap-2">
        <input type="text" name="title" required placeholder="Reply Title" class="wb-input text-xs col-span-2">
        <input type="text" name="shortcut" placeholder="/tag" class="wb-input text-xs">
      </div>
      <textarea name="body" rows="3" required placeholder="Reusable support message..." class="wb-input text-xs"></textarea>
      <button type="submit" class="wb-btn-secondary text-xs">Add Quick Reply</button>
    </form>
    <div class="space-y-2 max-h-60 overflow-y-auto">
      <?php foreach ($quickReplies as $qr): ?>
        <div class="rounded-lg border border-white/10 bg-obsidian/70 p-3">
          <div class="flex items-center justify-between">
            <strong class="text-champagne"><?= e($qr['title']) ?> <?= $qr['shortcut'] ? '<span class="text-gold">' . e($qr['shortcut']) . '</span>' : '' ?></strong>
            <form action="<?= e(url('/admin/support/quick-reply/' . (int) $qr['id'] . '/delete')) ?>" method="post">
              <?= csrf_field() ?><button class="text-red-300 hover:underline text-[11px]">Delete</button>
            </form>
          </div>
          <p class="text-silver mt-1 text-[11px]"><?= e($qr['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>


<div class="mb-6"><span class="wb-label">Security &amp; Compliance</span><h1 class="wb-heading text-3xl font-semibold">Audit Trail &amp; Email Dispatch Logs</h1></div>

<div class="grid gap-6 lg:grid-cols-2">
  <div class="wb-card min-w-0 p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Administrator Audit Log</h2>
    <div class="space-y-2 text-xs max-h-[540px] overflow-y-auto pr-1">
      <?php foreach ($auditLogs as $log): ?>
        <div class="border-b border-white/10 pb-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <strong class="text-champagne break-all min-w-0"><?= e($log['action']) ?></strong>
            <span class="text-silver/70 shrink-0"><?= e(format_dt($log['created_at'])) ?></span>
          </div>
          <p class="text-[11px] text-silver break-all">By: <?= e($log['admin_name'] ?: 'System') ?> · IP: <?= e($log['ip_address']) ?><?= $log['entity_type'] ? ' · ' . e($log['entity_type'] . ' #' . $log['entity_id']) : '' ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="wb-card min-w-0 p-6">
    <h2 class="font-serif text-xl text-gold mb-4">Transactional Email Logs</h2>
    <div class="space-y-2 text-xs max-h-[540px] overflow-y-auto pr-1">
      <?php foreach ($emailLogs as $el): ?>
        <div class="border-b border-white/10 pb-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <strong class="text-champagne truncate max-w-[240px] min-w-0"><?= e($el['subject']) ?></strong>
            <span class="wb-badge <?= $el['status'] === 'sent' ? 'bg-emerald-950 text-emerald-300' : 'bg-amber-950 text-amber-300' ?> shrink-0"><?= e($el['status']) ?></span>
          </div>
          <p class="text-[11px] text-silver break-all">To: <?= e($el['recipient_email']) ?> · Template: <?= e($el['template_name']) ?></p>
          <?php if (!empty($el['error_message'])): ?><p class="text-[10px] text-red-300 break-all"><?= e($el['error_message']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>


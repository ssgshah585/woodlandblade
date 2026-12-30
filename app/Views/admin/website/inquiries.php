<div class="mb-6">
  <span class="wb-label">Client Messages</span>
  <h1 class="wb-heading text-3xl font-semibold">Contact, Product &amp; Wholesale Inquiries</h1>
</div>

<div class="space-y-4">
  <?php foreach ($inquiries as $iq): ?>
    <div class="wb-card p-5 text-xs space-y-3">
      <div class="flex flex-wrap justify-between gap-2 border-b border-white/10 pb-2">
        <div>
          <span class="wb-badge bg-forest text-gold border border-gold/30"><?= e(strtoupper($iq['inquiry_type'])) ?></span>
          <strong class="ml-2 text-sm text-champagne"><?= e($iq['subject']) ?></strong>
          <p class="text-silver mt-1">From: <?= e($iq['full_name']) ?> (<?= e($iq['email']) ?>) <?= $iq['company'] ? ' · ' . e($iq['company']) : '' ?> <?= $iq['country'] ? ' · ' . e($iq['country']) : '' ?></p>
        </div>
        <span class="text-silver"><?= e(format_dt($iq['created_at'])) ?></span>
      </div>
      <p class="text-silver leading-relaxed"><?= nl2br(e($iq['message'])) ?></p>
      <form action="<?= e(url('/admin/website/inquiries/' . $iq['id'] . '/update')) ?>" method="post" class="flex flex-wrap gap-2 pt-2">
        <?= csrf_field() ?>
        <select name="status" class="wb-select w-auto text-xs">
          <?php foreach (['new','in_progress','replied','closed'] as $st): ?><option value="<?= $st ?>" <?= $iq['status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option><?php endforeach; ?>
        </select>
        <input type="text" name="admin_reply_notes" value="<?= e($iq['admin_reply_notes'] ?? '') ?>" placeholder="Internal response notes..." class="wb-input flex-1 text-xs">
        <button class="wb-btn-ghost text-xs">Update</button>
      </form>
      <form method="post" class="flex items-center gap-2" action="<?= e(url('/admin/website/inquiries/' . $iq['id'] . '/moderate')) ?>">
        <?= csrf_field() ?>
        <?php if ($iq['read_at']): ?>
          <span class="text-emerald-300">Read</span>
        <?php else: ?>
          <button class="wb-btn-ghost text-xs" name="action" value="read">Mark as read</button>
        <?php endif; ?>
        <button class="wb-btn-ghost text-xs" style="color:#fda4af" name="action" value="delete" onclick="return confirm('Permanently delete this inquiry and its notes?')">Delete inquiry</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>


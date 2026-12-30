<p>New inquiry received via Woodland Blade Storefront.</p>
<p><strong>Type:</strong> <?= e(ucfirst($inquiry['inquiry_type'])) ?><br>
<strong>From:</strong> <?= e($inquiry['full_name']) ?> (<?= e($inquiry['email']) ?>)<br>
<strong>Subject:</strong> <?= e($inquiry['subject']) ?></p>
<p style="padding:12px;background:#0C0E0D;border-radius:6px;"><?= nl2br(e($inquiry['message'])) ?></p>


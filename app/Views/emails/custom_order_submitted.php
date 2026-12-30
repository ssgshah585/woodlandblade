<p>A new bespoke <strong>Custom Made Commission</strong> with reference photography has been submitted on Woodland Blade.</p>
<p><strong>Request #:</strong> <?= e($req['request_number']) ?><br>
<strong>Customer:</strong> <?= e($req['customer_name']) ?> (<?= e($req['email']) ?>)<br>
<strong>Category:</strong> <?= e($req['blade_category']) ?><br>
<strong>Piece Title:</strong> <?= e($req['title']) ?><br>
<strong>Quantity:</strong> <?= (int) $req['quantity'] ?></p>
<p style="padding:12px;background:#0C0E0D;border-radius:6px;"><?= nl2br(e($req['design_notes'])) ?></p>
<p><a href="<?= e(full_url('/admin/custom-orders/' . (int) $req['id'])) ?>" style="color:#C4A46A;">Inspect Picture &amp; Send Quotation in Admin &rarr;</a></p>


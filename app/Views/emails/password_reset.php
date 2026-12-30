<p>Hello <?= e($name ?? 'Collector') ?>,</p>
<p>We received a request to reset the password for your Woodland Blade account.</p>
<p style="margin:20px 0;"><a href="<?= e($resetUrl) ?>" style="display:inline-block;padding:12px 22px;background:#C4A46A;color:#0C0E0D;font-weight:bold;text-decoration:none;border-radius:6px;">Reset Password</a></p>
<p>This secure link expires in 60 minutes. If you did not request a password reset, you can safely ignore this email.</p>


<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#0C0E0D;color:#F2EDE4;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#0C0E0D;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#171A18;border:1px solid #3A3323;border-radius:12px;overflow:hidden;">
          <tr>
            <td style="padding:28px 32px;background:#0C0E0D;border-bottom:1px solid #C4A46A;">
              <p style="margin:0;color:#C4A46A;font-size:11px;letter-spacing:3px;text-transform:uppercase;">Woodland Blade Atelier</p>
              <h1 style="margin:6px 0 0;color:#F2EDE4;font-size:22px;font-weight:600;"><?= e($subject ?? 'Woodland Blade Notification') ?></h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 32px;color:#F2EDE4;font-size:14px;line-height:1.65;">
              <?= $content ?>
            </td>
          </tr>
          <tr>
            <td style="padding:20px 32px;background:#0C0E0D;border-top:1px solid #262B28;color:#AAB2B4;font-size:12px;text-align:center;">
              Woodland Blade &bull; Handcrafted Damascus Steel &bull; <a href="<?= e(full_url('/')) ?>" style="color:#C4A46A;text-decoration:none;">woodlandblade.com</a>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>


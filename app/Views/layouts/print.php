<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= e($pageTitle ?? 'Document | Woodland Blade') ?></title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; color: #171A18; background: #fff; margin: 0; padding: 32px; font-size: 13px; }
    .print-wrap { max-width: 820px; margin: 0 auto; }
    .no-print { margin-bottom: 20px; display: flex; gap: 12px; }
    .btn { padding: 8px 16px; background: #183A2C; color: #F2EDE4; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { border-bottom: 1px solid #ddd; padding: 9px 8px; text-align: left; }
    th { background: #171A18; color: #F2EDE4; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; }
    .text-right { text-align: right; }
    @media print { .no-print { display: none; } body { padding: 0; } }
  </style>
</head>
<body>
  <div class="print-wrap">
    <div class="no-print">
      <button onclick="window.print()" class="btn">Print Document</button>
      <a href="javascript:history.back()" class="btn" style="background:#555;">Back</a>
    </div>
    <?= $content ?>
  </div>
</body>
</html>


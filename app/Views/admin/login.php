<!doctype html>
<html lang="en" class="dark">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Administrator Sign In | Woodland Blade</title>
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.min.css')) ?>">
</head>
<body class="bg-obsidian text-champagne min-h-screen flex items-center justify-center p-4 damascus-pattern">
  <div class="w-full max-w-md wb-card p-8 border-gold/35 shadow-luxury">
    <div class="flex items-center gap-3 mb-6">
      <img src="<?= e(asset('assets/images/brand/logo-mark.svg')) ?>" alt="Woodland Blade" class="h-10 w-10">
      <div>
        <span class="wb-label">Restricted Console</span>
        <h1 class="font-serif text-2xl font-semibold text-champagne">Woodland Blade Admin</h1>
      </div>
    </div>

    <?php if ($msg = flash('success')): ?><div class="mb-4 rounded-lg border border-emerald-500/40 bg-forest-dark/70 p-3 text-xs text-emerald-100"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err = flash('error')): ?><div class="mb-4 rounded-lg border border-red-500/40 bg-red-950/70 p-3 text-xs text-red-200"><?= e($err) ?></div><?php endif; ?>
    <?php if ($inf = flash('info')): ?><div class="mb-4 rounded-lg border border-gold/40 bg-obsidian p-3 text-xs text-champagne"><?= e($inf) ?></div><?php endif; ?>

    <form action="<?= e(url('/admin/login')) ?>" method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="block text-xs text-silver mb-1">Administrator Email</label>
        <input type="email" name="email" required value="<?= old('email') ?>" class="wb-input">
      </div>
      <div>
        <label class="block text-xs text-silver mb-1">Password</label>
        <div class="relative">
          <input id="adm-pass" type="password" name="password" required class="wb-input pr-14">
          <button type="button" data-toggle-password="adm-pass" class="absolute right-3 top-2.5 text-xs text-silver hover:text-gold">Show</button>
        </div>
      </div>
      <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Sign In to Console</button>
    </form>

    <p class="mt-6 text-center text-xs text-silver">
      <a href="<?= e(url('/')) ?>" class="hover:text-gold">&larr; Return to Storefront</a>
    </p>
  </div>
  <script src="<?= e(asset('assets/js/admin.min.js')) ?>" defer></script>
</body>
</html>


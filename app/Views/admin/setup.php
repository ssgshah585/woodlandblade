<?php $errors = flash('form_errors') ?: []; ?>
<!doctype html>
<html lang="en" class="dark">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Initial Administrator Setup | Woodland Blade</title>
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.min.css')) ?>">
</head>
<body class="bg-obsidian text-champagne min-h-screen flex items-center justify-center p-4 damascus-pattern">
  <div class="w-full max-w-md wb-card p-8 border-gold/40 shadow-luxury">
    <div class="flex items-center gap-3 mb-6">
      <img src="<?= e(asset('assets/images/brand/logo-mark.svg')) ?>" alt="Woodland Blade" class="h-10 w-10">
      <div>
        <span class="wb-label">First-Time Installation</span>
        <h1 class="font-serif text-2xl font-semibold text-champagne">Create Super Administrator</h1>
      </div>
    </div>
    <p class="text-xs text-silver mb-5">No administrator accounts exist yet. Create your private Super Administrator credentials below. Once created, this setup page locks permanently.</p>

    <?php if ($err = flash('error')): ?>
      <div class="mb-4 rounded-lg border border-red-500/40 bg-red-950/70 p-3 text-xs text-red-200"><?= e($err) ?></div>
    <?php endif; ?>

    <form action="<?= e(url('/admin/setup')) ?>" method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="block text-xs text-silver mb-1">Full Name *</label>
        <input type="text" name="full_name" required value="<?= old('full_name') ?>" class="wb-input">
      </div>
      <div>
        <label class="block text-xs text-silver mb-1">Admin Email *</label>
        <input type="email" name="email" required value="<?= old('email') ?>" class="wb-input">
      </div>
      <div>
        <label class="block text-xs text-silver mb-1">Strong Password (min 10 chars) *</label>
        <input type="password" name="password" required minlength="10" class="wb-input">
        <?php if (!empty($errors['password'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['password']) ?></p><?php endif; ?>
      </div>
      <div>
        <label class="block text-xs text-silver mb-1">Confirm Password *</label>
        <input type="password" name="password_confirmation" required minlength="10" class="wb-input">
      </div>
      <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Initialize Super Admin</button>
    </form>
  </div>
</body>
</html>


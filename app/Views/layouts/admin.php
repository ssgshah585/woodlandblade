<?php
$admin = $currentAdmin ?? [];
?>
<!doctype html>
<html lang="en" class="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Admin | Woodland Blade') ?></title>
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <link rel="icon" href="<?= e(asset('assets/images/brand/logo-mark.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.min.css')) ?>">
</head>
<body class="bg-obsidian text-champagne antialiased overflow-x-clip">
  <div class="flex min-h-screen overflow-x-clip">
    <!-- Mobile Sidebar Backdrop -->
    <div id="admin-sidebar-backdrop" class="hidden fixed inset-0 z-40 bg-black/75 backdrop-blur-sm lg:hidden"></div>

    <!-- Collapsible Luxury Sidebar -->
    <?= \App\Core\View::partial('partials/admin_sidebar', ['activeNav' => $activeNav ?? '']) ?>

    <!-- Main Admin Workspace -->
    <div class="flex flex-1 flex-col min-w-0">
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-gold/15 bg-obsidian/95 px-4 sm:px-6 backdrop-blur-md">
        <div class="flex items-center gap-3">
          <button id="admin-menu-open" type="button" aria-label="Open Admin Menu" class="lg:hidden rounded-lg border border-white/15 p-2 text-champagne hover:border-gold">
            <?= icon('menu', 'w-5 h-5') ?>
          </button>
          <span class="hidden sm:inline text-xs font-semibold uppercase tracking-[0.2em] text-gold">Woodland Blade Executive Console</span>
        </div>

        <div class="flex items-center gap-3 sm:gap-4 text-xs">
          <?php if (\App\Helpers\Security::adminHasPermission('support.inbox')):
              $supSummary = (new \App\Services\SupportChatService())->getAdminNotificationSummary();
              $supTotal = (int) ($supSummary['attention_total'] ?? 0);
          ?>
            <a id="admin-support-alert-pill" href="<?= e(url('/admin/support')) ?>" data-poll-url="<?= e(url('/admin/support/notifications')) ?>" class="relative inline-flex items-center gap-1.5 rounded-lg border <?= $supTotal > 0 ? 'border-gold/60 bg-gold/15 text-gold' : 'border-white/15 text-silver hover:border-gold/40 hover:text-champagne' ?> px-2.5 py-1.5 text-[11px] transition">
              <?= icon('message', 'w-3.5 h-3.5 shrink-0') ?>
              <span class="hidden md:inline">Live Support</span>
              <span id="admin-support-badge" class="<?= $supTotal > 0 ? '' : 'hidden' ?> rounded-full bg-gold px-1.5 py-0.2 text-[10px] font-bold text-obsidian"><?= $supTotal ?></span>
            </a>
          <?php endif; ?>
          <a href="<?= e(url('/')) ?>" target="_blank" class="wb-btn-ghost py-1.5 px-3 text-[11px]">View Storefront &nearr;</a>
          <div class="hidden sm:block text-right">
            <p class="font-semibold text-champagne"><?= e($admin['full_name'] ?? 'Admin') ?></p>
            <p class="text-[10px] text-gold uppercase tracking-wider"><?= e($admin['role_name'] ?? 'Administrator') ?></p>
          </div>
          <form action="<?= e(url('/admin/logout')) ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="rounded-lg border border-white/15 p-2 text-silver hover:border-red-500/50 hover:text-red-300" title="Sign Out">
              <?= icon('logout', 'w-4 h-4') ?>
            </button>
          </form>
        </div>
      </header>

      <main class="flex-1 min-w-0 overflow-x-clip p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
        <?php if ($msg = flash('success')): ?>
          <div class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-500/40 bg-forest-dark/90 px-4 py-3 text-xs text-emerald-100">
            <?= icon('check-circle', 'w-4 h-4 text-emerald-400 shrink-0') ?><span><?= e($msg) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($err = flash('error')): ?>
          <div class="mb-5 flex items-center gap-3 rounded-xl border border-red-500/40 bg-red-950/90 px-4 py-3 text-xs text-red-100">
            <?= icon('alert', 'w-4 h-4 text-red-400 shrink-0') ?><span><?= e($err) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($inf = flash('info')): ?>
          <div class="mb-5 flex items-center gap-3 rounded-xl border border-gold/40 bg-graphite px-4 py-3 text-xs text-champagne">
            <?= icon('alert', 'w-4 h-4 text-gold shrink-0') ?><span><?= e($inf) ?></span>
          </div>
        <?php endif; ?>

        <?= $content ?>
      </main>
    </div>
  </div>
  <script src="<?= e(asset('assets/js/admin.min.js')) ?>?v=contact1" defer></script>
</body>
</html>


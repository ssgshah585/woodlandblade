<section class="py-16">
  <div class="wb-container max-w-md">
    <div class="wb-card p-8 border-gold/30">
      <span class="wb-label">Security Update</span>
      <h1 class="wb-heading mt-1 text-3xl font-semibold">Set New Password</h1>
      <form action="<?= e(url('/reset-password')) ?>" method="post" class="mt-6 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
        <input type="hidden" name="email" value="<?= e($email ?? '') ?>">
        <div>
          <label class="block text-xs text-silver mb-1">New Password (min 8 characters)</label>
          <input type="password" name="password" required minlength="8" class="wb-input">
        </div>
        <div>
          <label class="block text-xs text-silver mb-1">Confirm New Password</label>
          <input type="password" name="password_confirmation" required minlength="8" class="wb-input">
        </div>
        <button type="submit" class="wb-btn-primary w-full text-xs">Update Password</button>
      </form>
    </div>
  </div>
</section>


<?php $errors = flash('form_errors') ?: []; ?>
<section class="py-16">
  <div class="wb-container max-w-md">
    <div class="wb-card p-8 border-gold/30">
      <span class="wb-label">Join the Guild</span>
      <h1 class="wb-heading mt-1 text-3xl font-semibold">Create Collector Account</h1>

      <form action="<?= e(url('/register')) ?>" method="post" class="mt-6 space-y-4">
        <?= csrf_field() ?>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Full Name *</label>
          <input type="text" name="full_name" required value="<?= old('full_name') ?>" class="wb-input">
          <?php if (!empty($errors['full_name'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['full_name']) ?></p><?php endif; ?>
        </div>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Email Address *</label>
          <input type="email" name="email" required value="<?= old('email') ?>" class="wb-input">
          <?php if (!empty($errors['email'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Phone (Optional)</label>
          <input type="text" name="phone" value="<?= old('phone') ?>" class="wb-input">
        </div>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Password (min 8 chars) *</label>
          <div class="relative">
            <input id="reg-pass" type="password" name="password" required minlength="8" class="wb-input pr-14">
            <button type="button" data-toggle-password="reg-pass" class="absolute right-3 top-2.5 text-xs text-silver hover:text-gold">Show</button>
          </div>
          <?php if (!empty($errors['password'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Confirm Password *</label>
          <input type="password" name="password_confirmation" required minlength="8" class="wb-input">
          <?php if (!empty($errors['password_confirmation'])): ?><p class="mt-1 text-xs text-red-400"><?= e($errors['password_confirmation']) ?></p><?php endif; ?>
        </div>
        <label class="flex items-center gap-2 text-xs text-silver">
          <input type="checkbox" name="marketing_opt_in" value="1" class="rounded border-white/20 bg-obsidian text-gold">
          <span>Receive forge announcements &amp; seasonal catalog dispatches</span>
        </label>
        <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Create Account</button>
      </form>

      <div class="mt-6 border-t border-white/10 pt-5 text-center text-xs text-silver">
        Already registered? <a href="<?= e(url('/login')) ?>" class="text-gold font-semibold hover:underline">Sign In</a>
      </div>
    </div>
  </div>
</section>


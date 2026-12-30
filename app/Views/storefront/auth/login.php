<section class="py-16">
  <div class="wb-container max-w-md">
    <div class="wb-card p-8 border-gold/30">
      <span class="wb-label">Collector Portal</span>
      <h1 class="wb-heading mt-1 text-3xl font-semibold">Sign In</h1>
      <p class="mt-1 text-xs text-silver">Access your saved wishlist, shipping addresses, and advance-payment orders.</p>

      <form action="<?= e(url('/login')) ?>" method="post" class="mt-6 space-y-4">
        <?= csrf_field() ?>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Email Address</label>
          <input type="email" name="email" required value="<?= old('email') ?>" class="wb-input">
        </div>
        <div>
          <label class="block text-xs font-medium text-silver mb-1">Password</label>
          <div class="relative">
            <input id="login-pass" type="password" name="password" required class="wb-input pr-14">
            <button type="button" data-toggle-password="login-pass" class="absolute right-3 top-2.5 text-xs text-silver hover:text-gold">Show</button>
          </div>
        </div>
        <div class="flex items-center justify-between text-xs">
          <a href="<?= e(url('/forgot-password')) ?>" class="text-gold hover:underline">Forgot password?</a>
          <a href="<?= e(url('/track-order')) ?>" class="text-silver hover:text-gold">Guest order lookup</a>
        </div>
        <button type="submit" class="wb-btn-primary wb-sheen w-full text-xs">Sign In</button>
      </form>

      <div class="mt-6 border-t border-white/10 pt-5 text-center text-xs text-silver">
        New to Woodland Blade? <a href="<?= e(url('/register')) ?>" class="text-gold font-semibold hover:underline">Create an Account</a>
      </div>
    </div>
  </div>
</section>


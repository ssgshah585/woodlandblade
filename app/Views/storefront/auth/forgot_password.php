<section class="py-16">
  <div class="wb-container max-w-md">
    <div class="wb-card p-8 border-gold/30">
      <span class="wb-label">Account Recovery</span>
      <h1 class="wb-heading mt-1 text-3xl font-semibold">Reset Password</h1>
      <p class="mt-1 text-xs text-silver">Enter your registered email address to receive a secure password reset token.</p>
      <form action="<?= e(url('/forgot-password')) ?>" method="post" class="mt-6 space-y-4">
        <?= csrf_field() ?>
        <input type="email" name="email" required placeholder="your@email.com" class="wb-input">
        <button type="submit" class="wb-btn-primary w-full text-xs">Send Reset Instructions</button>
      </form>
    </div>
  </div>
</section>


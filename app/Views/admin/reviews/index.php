<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div><span class="wb-label">Moderation</span><h1 class="wb-heading text-3xl font-semibold">Product Reviews</h1></div>
  <div class="flex gap-2 text-xs">
    <a href="<?= e(url('/admin/reviews')) ?>" class="wb-btn-ghost">All</a>
    <a href="<?= e(url('/admin/reviews?status=pending')) ?>" class="wb-btn-ghost text-amber-300">Pending</a>
    <a href="<?= e(url('/admin/reviews?status=approved')) ?>" class="wb-btn-ghost text-emerald-300">Approved</a>
  </div>
</div>

<div class="wb-card overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
      <tr><th class="p-3.5">Product</th><th class="p-3.5">Reviewer</th><th class="p-3.5">Rating</th><th class="p-3.5">Comment</th><th class="p-3.5">Status</th><th class="p-3.5 text-right">Actions</th></tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td class="p-3.5 font-medium text-gold"><?= e($r['product_name']) ?></td>
          <td class="p-3.5">
            <?= e($r['reviewer_name']) ?>
            <?php if ($r['is_verified_purchase']): ?><span class="block text-[10px] text-emerald-400">Verified Purchase</span><?php endif; ?>
            <?php if ($r['is_demo']): ?><span class="block text-[10px] text-silver">Demo Review</span><?php endif; ?>
          </td>
          <td class="p-3.5 text-gold font-bold"><?= (int) $r['rating'] ?>/5</td>
          <td class="p-3.5 max-w-md text-silver"><?= e(str_limit($r['body'], 130)) ?></td>
          <td class="p-3.5"><?= e(ucfirst($r['status'])) ?></td>
          <td class="p-3.5 text-right whitespace-nowrap space-x-1">
            <form action="<?= e(url('/admin/reviews/moderate/' . $r['id'])) ?>" method="post" class="inline">
              <?= csrf_field() ?>
              <button name="action" value="approve" class="wb-btn-ghost py-1 px-2 text-[11px] text-emerald-300">Approve</button>
              <button name="action" value="hide" class="wb-btn-ghost py-1 px-2 text-[11px]">Hide</button>
              <button name="action" value="delete" class="wb-btn-ghost py-1 px-2 text-[11px] text-red-300">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


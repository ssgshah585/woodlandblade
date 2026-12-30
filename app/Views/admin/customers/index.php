<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div><span class="wb-label">Client Directory</span><h1 class="wb-heading text-3xl font-semibold">Customers (<?= count($customers) ?>)</h1></div>
  <form method="get" class="flex flex-wrap gap-2 w-full sm:w-auto">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name or email..." class="wb-input text-xs flex-1 sm:w-56">
    <button class="wb-btn-secondary text-xs shrink-0">Search</button>
  </form>
</div>

<div class="wb-card min-w-0 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full min-w-[640px] text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3.5">Customer</th><th class="p-3.5">Email</th><th class="p-3.5">Orders</th><th class="p-3.5 text-right">Lifetime Paid</th><th class="p-3.5">Status</th><th class="p-3.5 text-right">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($customers as $c): ?>
          <tr class="hover:bg-white/5">
            <td class="p-3.5 font-semibold text-champagne"><a href="<?= e(url('/admin/customers/' . $c['id'])) ?>" class="hover:text-gold"><?= e($c['full_name']) ?></a></td>
            <td class="p-3.5 text-silver break-all"><?= e($c['email']) ?></td>
            <td class="p-3.5 tabular-nums whitespace-nowrap"><?= (int) $c['order_count'] ?></td>
            <td class="p-3.5 text-right tabular-nums text-gold font-semibold whitespace-nowrap"><?= e(money($c['lifetime_paid'])) ?></td>
            <td class="p-3.5 whitespace-nowrap"><?= $c['is_active'] ? '<span class="text-emerald-300">Active</span>' : '<span class="text-red-300">Suspended</span>' ?></td>
            <td class="p-3.5 text-right space-x-1 whitespace-nowrap">
              <a href="<?= e(url('/admin/customers/' . $c['id'])) ?>" class="wb-btn-ghost py-1 px-2 text-[11px]">View</a>
              <form action="<?= e(url('/admin/customers/' . $c['id'] . '/toggle')) ?>" method="post" class="inline"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[11px]"><?= $c['is_active'] ? 'Suspend' : 'Activate' ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


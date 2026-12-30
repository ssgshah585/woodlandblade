<div class="mb-6"><span class="wb-label">Role-Based Access Control</span><h1 class="wb-heading text-3xl font-semibold">Administrator Users &amp; Permissions</h1></div>

<div class="grid gap-6 lg:grid-cols-12 items-start mb-8">
  <form action="<?= e(url('/admin/settings/users/store')) ?>" method="post" class="lg:col-span-4 wb-card p-6 space-y-3 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold mb-2">Create Staff Admin</h2>
    <div><label class="block text-silver mb-1">Full Name *</label><input type="text" name="full_name" required class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Email *</label><input type="email" name="email" required class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Password (min 10 chars) *</label><input type="password" name="password" required minlength="10" class="wb-input text-xs"></div>
    <div>
      <label class="block text-silver mb-1">Role *</label>
      <select name="role_id" class="wb-select text-xs">
        <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="wb-btn-primary w-full text-xs">Add Administrator</button>
  </form>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3.5">Name</th><th class="p-3.5">Email</th><th class="p-3.5">Role</th><th class="p-3.5">Last Login</th><th class="p-3.5">Status</th><th class="p-3.5 text-right">Action</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($admins as $a): ?>
          <tr>
            <td class="p-3.5 font-semibold text-champagne"><?= e($a['full_name']) ?></td>
            <td class="p-3.5 text-silver"><?= e($a['email']) ?></td>
            <td class="p-3.5 text-gold"><?= e($a['role_name']) ?></td>
            <td class="p-3.5 text-silver"><?= e(format_dt($a['last_login_at'])) ?></td>
            <td class="p-3.5"><?= $a['is_active'] ? '<span class="text-emerald-400">Active</span>' : '<span class="text-red-300">Disabled</span>' ?></td>
            <td class="p-3.5 text-right">
              <form action="<?= e(url('/admin/settings/users/' . $a['id'] . '/toggle')) ?>" method="post"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px]"><?= $a['is_active'] ? 'Disable' : 'Enable' ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Role Permission Matrix -->
<div class="wb-card p-6">
  <h2 class="font-serif text-xl text-gold mb-4">Role Permissions Matrix</h2>
  <div class="grid gap-6 md:grid-cols-2">
    <?php foreach ($roles as $r): if ((int) $r['id'] === 1) continue; $assigned = $rolePerms[(int) $r['id']] ?? []; ?>
      <form action="<?= e(url('/admin/settings/roles/' . $r['id'] . '/permissions')) ?>" method="post" class="rounded-xl border border-white/10 bg-obsidian/70 p-4 text-xs space-y-3">
        <?= csrf_field() ?>
        <div class="flex items-center justify-between border-b border-white/10 pb-2">
          <strong class="text-sm text-champagne"><?= e($r['name']) ?></strong>
          <button type="submit" class="wb-btn-ghost py-1 px-2.5 text-[10px] text-gold">Save Role</button>
        </div>
        <div class="grid grid-cols-2 gap-1.5 max-h-56 overflow-y-auto">
          <?php foreach ($permissions as $pm): ?>
            <label class="flex items-center gap-1.5 text-[11px] text-silver">
              <input type="checkbox" name="permissions[]" value="<?= (int) $pm['id'] ?>" <?= in_array((int) $pm['id'], $assigned, true) ? 'checked' : '' ?>>
              <span><?= e($pm['label']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
</div>


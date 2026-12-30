<div class="mb-6">
  <span class="wb-label">Logistics &amp; Blade Compliance</span>
  <h1 class="wb-heading text-3xl font-semibold">Shipping Zones, Carriers &amp; Country Restrictions</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <form action="<?= e(url('/admin/settings/shipping/save')) ?>" method="post" class="lg:col-span-4 wb-card p-6 space-y-3 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold mb-2">Add Shipping / Restriction Zone</h2>
    <div><label class="block text-silver mb-1">Zone Name *</label><input type="text" name="name" required placeholder="e.g. North America Priority" class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Countries (ISO codes or *) *</label><input type="text" name="countries_csv" value="US, CA" required class="wb-input text-xs uppercase"></div>
    <div><label class="block text-silver mb-1">Excluded Countries in Zone</label><input type="text" name="excluded_csv" placeholder="Optional e.g. GB" class="wb-input text-xs uppercase"></div>
    <div class="grid grid-cols-3 gap-2">
      <div><label class="block text-silver mb-1">Base Rate</label><input type="number" step="0.01" name="base_rate" value="25.00" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Per Kg</label><input type="number" step="0.01" name="per_kg_rate" value="12.00" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Free Over $</label><input type="number" step="0.01" name="free_shipping_threshold" placeholder="Optional" class="wb-input text-xs"></div>
    </div>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="block text-silver mb-1">Carrier</label><input type="text" name="carrier_name" value="DHL Express Priority" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Est. Days</label><input type="text" name="estimated_days" value="4-7 business days" class="wb-input text-xs"></div>
    </div>
    <label class="flex items-center gap-2 text-red-300"><input type="checkbox" name="is_excluded_zone" value="1"> Mark Entire Zone Restricted / Do Not Ship</label>
    <button type="submit" class="wb-btn-primary w-full text-xs">Save Shipping Zone</button>
  </form>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3.5">Zone</th><th class="p-3.5">Countries</th><th class="p-3.5 text-right">Base + /kg</th><th class="p-3.5 text-right">Free &ge;</th><th class="p-3.5">Carrier / ETA</th><th class="p-3.5 text-right">Action</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($zones as $z): $cList = implode(', ', json_decode((string) $z['countries_json'], true) ?: []); ?>
          <tr>
            <td class="p-3.5 font-semibold <?= $z['is_excluded_zone'] ? 'text-red-300' : 'text-gold' ?>"><?= e($z['name']) ?></td>
            <td class="p-3.5 text-silver"><?= e($cList) ?></td>
            <td class="p-3.5 text-right tabular-nums"><?= $z['is_excluded_zone'] ? 'Blocked' : money($z['base_rate']) . ' + ' . money($z['per_kg_rate']) . '/kg' ?></td>
            <td class="p-3.5 text-right tabular-nums"><?= $z['free_shipping_threshold'] ? money($z['free_shipping_threshold']) : '—' ?></td>
            <td class="p-3.5 text-silver"><?= e($z['carrier_name']) ?> (<?= e($z['estimated_days']) ?>)</td>
            <td class="p-3.5 text-right">
              <form action="<?= e(url('/admin/settings/shipping/delete/' . $z['id'])) ?>" method="post"><?= csrf_field() ?><button class="wb-btn-ghost py-1 px-2 text-[10px] text-red-300">Delete</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


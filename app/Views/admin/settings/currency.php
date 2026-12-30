<div class="mb-6"><span class="wb-label">Multi-Currency Rates</span><h1 class="wb-heading text-3xl font-semibold">Currency &amp; Exchange Configuration</h1></div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <form action="<?= e(url('/admin/settings/currency/save')) ?>" method="post" class="lg:col-span-4 wb-card p-6 space-y-3 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold mb-2">Add / Update Currency</h2>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="block text-silver mb-1">ISO Code *</label><input type="text" name="currency_code" required maxlength="3" placeholder="EUR" class="wb-input text-xs uppercase"></div>
      <div><label class="block text-silver mb-1">Symbol *</label><input type="text" name="symbol" required placeholder="€" class="wb-input text-xs"></div>
    </div>
    <div><label class="block text-silver mb-1">Currency Name</label><input type="text" name="currency_name" placeholder="Euro" class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Rate to 1 USD *</label><input type="number" step="0.000001" name="exchange_rate_to_usd" value="1.080000" required class="wb-input text-xs"></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_default" value="1"> Set as Default Storefront Currency</label>
    <button type="submit" class="wb-btn-primary w-full text-xs">Save Currency</button>
  </form>

  <div class="lg:col-span-8 wb-card overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
        <tr><th class="p-3.5">Code</th><th class="p-3.5">Name</th><th class="p-3.5">Symbol</th><th class="p-3.5 text-right">USD Conversion Rate</th><th class="p-3.5">Default</th></tr>
      </thead>
      <tbody class="divide-y divide-white/5">
        <?php foreach ($currencies as $c): ?>
          <tr>
            <td class="p-3.5 font-bold text-gold"><?= e($c['currency_code']) ?></td>
            <td class="p-3.5"><?= e($c['currency_name']) ?></td>
            <td class="p-3.5"><?= e($c['symbol']) ?></td>
            <td class="p-3.5 text-right tabular-nums"><?= e($c['exchange_rate_to_usd']) ?></td>
            <td class="p-3.5"><?= $c['is_default'] ? '<span class="text-emerald-400 font-semibold">Default</span>' : 'No' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


<?php
$totalLive = array_sum(array_map(static fn (array $r): int => $r['live_count'], $summary));
$hasDemo = $totalDemo > 0;
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div>
    <span class="wb-label">Pre-Launch Store Hygiene</span>
    <h1 class="wb-heading mt-1 text-3xl font-semibold">Demo Data Removal</h1>
    <p class="text-xs text-silver mt-1">Inspect remaining demonstration records (<code>is_demo = 1</code>) and remove them cleanly without affecting live orders, real bank accounts, categories, or settings.</p>
  </div>
  <a href="<?= e(url('/admin/settings/general')) ?>" class="wb-btn-ghost text-xs">&larr; General Settings</a>
</div>

<!-- Summary KPIs -->
<div class="grid gap-4 sm:grid-cols-3 mb-6">
  <div class="wb-card p-5 <?= $hasDemo ? 'border-amber-500/35' : 'border-emerald-500/35' ?>">
    <p class="text-[10px] uppercase tracking-widest text-silver">Demo Records Remaining</p>
    <p class="mt-2 text-2xl font-bold tabular-nums <?= $hasDemo ? 'text-amber-300' : 'text-emerald-400' ?>"><?= (int) $totalDemo ?></p>
    <p class="mt-1 text-[11px] text-silver/80"><?= $hasDemo ? 'Seeded sample records ready to purge before launch' : 'All seeded demo records have been removed' ?></p>
  </div>
  <div class="wb-card p-5 border-emerald-500/25">
    <p class="text-[10px] uppercase tracking-widest text-silver">Protected Live Records</p>
    <p class="mt-2 text-2xl font-bold tabular-nums text-champagne"><?= (int) $totalLive ?></p>
    <p class="mt-1 text-[11px] text-silver/80">Real records (<code>is_demo = 0</code>) across these modules stay untouched</p>
  </div>
  <div class="wb-card p-5 border-gold/25">
    <p class="text-[10px] uppercase tracking-widest text-silver">Storefront Structure</p>
    <p class="mt-2 text-2xl font-bold text-gold">Preserved</p>
    <p class="mt-1 text-[11px] text-silver/80">Categories, shipping zones, tax, currencies, admin roles &amp; CMS pages remain intact</p>
  </div>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <!-- Per-Category Breakdown & Selective Delete -->
  <div class="lg:col-span-8 min-w-0 wb-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <h2 class="font-serif text-xl text-gold">Demo Data Breakdown by Module</h2>
        <p class="text-xs text-silver">Delete individual demo datasets below or remove everything in one atomic action.</p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full min-w-[600px] text-left text-xs">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver">
          <tr>
            <th class="py-2.5 pr-3">Module</th>
            <th class="py-2.5 px-2 text-right">Demo Rows</th>
            <th class="py-2.5 px-2 text-right">Live Rows</th>
            <th class="py-2.5 pl-3 text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($summary as $row): ?>
            <tr class="hover:bg-white/5 align-top">
              <td class="py-3 pr-3">
                <p class="font-semibold text-champagne"><?= e($row['label']) ?></p>
                <p class="mt-0.5 text-[11px] text-silver/80 leading-relaxed max-w-md"><?= e($row['note']) ?></p>
              </td>
              <td class="py-3 px-2 text-right tabular-nums whitespace-nowrap font-semibold <?= $row['demo_count'] > 0 ? 'text-amber-300' : 'text-emerald-400' ?>">
                <?= (int) $row['demo_count'] ?>
              </td>
              <td class="py-3 px-2 text-right tabular-nums whitespace-nowrap text-silver">
                <?= (int) $row['live_count'] ?> <span class="text-[10px] text-emerald-400/80">(Safe)</span>
              </td>
              <td class="py-3 pl-3 text-right whitespace-nowrap">
                <?php if ($row['demo_count'] > 0): ?>
                  <form action="<?= e(url('/admin/settings/demo-data/purge')) ?>" method="post" data-confirm="Delete <?= (int) $row['demo_count'] ?> demo record(s) from <?= e($row['label']) ?>? Live rows stay untouched." class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="scope" value="<?= e($row['key']) ?>">
                    <input type="hidden" name="confirm_checkbox" value="1">
                    <button type="submit" class="wb-btn-ghost py-1.5 px-3 text-[11px] text-red-300 border-red-500/35 hover:bg-red-950/60">
                      Delete Demo (<?= (int) $row['demo_count'] ?>)
                    </button>
                  </form>
                <?php else: ?>
                  <span class="wb-badge bg-emerald-950/70 text-emerald-300 border border-emerald-500/30">Clean (0)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Right Column: Delete All / Multi-Scope Batch Purge -->
  <div class="lg:col-span-4 min-w-0 space-y-6">
    <div class="wb-card p-6 border-red-500/35 space-y-4 text-xs">
      <div class="flex items-center gap-2 text-red-300">
        <?= icon('trash', 'w-5 h-5 shrink-0') ?>
        <h2 class="font-serif text-xl">Delete All Demo Data</h2>
      </div>
      <p class="text-silver leading-relaxed">
        Clears all <strong class="text-champagne"><?= (int) $totalDemo ?></strong> remaining sample records across all 7 modules in one safe database transaction.
      </p>

      <?php if ($hasDemo): ?>
        <form action="<?= e(url('/admin/settings/demo-data/purge')) ?>" method="post" data-confirm="Permanently delete ALL remaining demonstration data? Real records stay protected." class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="scope" value="all">
          <label class="flex items-start gap-2.5 rounded-xl border border-red-500/25 bg-obsidian/70 p-3 cursor-pointer">
            <input type="checkbox" name="confirm_checkbox" value="1" required class="mt-0.5 accent-red-500">
            <span class="text-silver leading-relaxed">I confirm permanent removal of all <code>is_demo = 1</code> sample data before launch.</span>
          </label>
          <button type="submit" class="wb-btn-ghost w-full border-red-500/50 bg-red-950/40 text-red-200 hover:bg-red-900/60 font-semibold">
            Delete All Demo Data (<?= (int) $totalDemo ?>)
          </button>
        </form>
      <?php else: ?>
        <div class="rounded-xl border border-emerald-500/35 bg-forest-dark/40 p-4 text-emerald-200">
          Your database contains zero demonstration records. Ready for live production orders!
        </div>
      <?php endif; ?>
    </div>

    <?php if ($hasDemo): ?>
    <div class="wb-card p-6 space-y-3 text-xs">
      <h3 class="font-serif text-lg text-gold">Custom Selective Removal</h3>
      <p class="text-[11px] text-silver">Choose specific modules to purge while keeping other sample items (such as demo catalog blades) temporarily visible.</p>
      <form action="<?= e(url('/admin/settings/demo-data/purge')) ?>" method="post" class="space-y-3">
        <?= csrf_field() ?>
        <input type="hidden" name="confirm_checkbox" value="1">
        <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
          <?php foreach ($summary as $row): if ($row['demo_count'] === 0) continue; ?>
            <label class="flex items-center justify-between gap-2 rounded-lg border border-white/10 bg-obsidian/60 px-3 py-2 cursor-pointer hover:border-gold/30">
              <span class="flex items-center gap-2 text-champagne">
                <input type="checkbox" name="scopes[]" value="<?= e($row['key']) ?>" class="accent-gold">
                <span><?= e($row['label']) ?></span>
              </span>
              <span class="text-[11px] font-semibold text-amber-300 tabular-nums"><?= (int) $row['demo_count'] ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="wb-btn-secondary w-full text-xs">Delete Selected Modules</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>


<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div><span class="wb-label">Permission-Based Subscribers</span><h1 class="wb-heading text-3xl font-semibold">Newsletter List (<?= count($subscribers) ?>)</h1></div>
  <a href="<?= e(url('/admin/marketing/newsletter/export/csv')) ?>" class="wb-btn-secondary text-xs">Export Subscribers CSV</a>
</div>

<div class="wb-card overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="border-b border-white/10 bg-obsidian/70 text-[10px] uppercase text-silver">
      <tr><th class="p-3.5">Email</th><th class="p-3.5">Source</th><th class="p-3.5">Consent Recorded</th><th class="p-3.5">Status</th><th class="p-3.5">Subscribed</th></tr>
    </thead>
    <tbody class="divide-y divide-white/5">
      <?php foreach ($subscribers as $s): ?>
        <tr>
          <td class="p-3.5 font-medium text-champagne"><?= e($s['email']) ?></td>
          <td class="p-3.5 text-silver"><?= e($s['source']) ?></td>
          <td class="p-3.5 text-emerald-400"><?= $s['consent_given'] ? 'Yes (' . e($s['consent_ip']) . ')' : 'No' ?></td>
          <td class="p-3.5"><?= $s['is_active'] ? 'Active' : 'Unsubscribed' ?></td>
          <td class="p-3.5 text-silver"><?= e(format_dt($s['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


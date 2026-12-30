<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div><span class="wb-label">Financial Analytics</span><h1 class="wb-heading text-3xl font-semibold">Revenue Reports</h1></div>
  <form method="get" class="flex gap-2">
    <input type="date" name="start" value="<?= e($range['start']) ?>" class="wb-input text-xs">
    <input type="date" name="end" value="<?= e($range['end']) ?>" class="wb-input text-xs">
    <button class="wb-btn-primary text-xs">Update</button>
  </form>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-6">
  <div class="wb-card p-6"><h2 class="font-serif text-xl text-gold mb-3">Daily Verified Revenue</h2><canvas data-chart-series="<?= e(json_encode($daily)) ?>"></canvas></div>
  <div class="wb-card p-6"><h2 class="font-serif text-xl text-gold mb-3">Monthly Verified Revenue (<?= gmdate('Y') ?>)</h2><canvas data-chart-series="<?= e(json_encode($monthly)) ?>"></canvas></div>
</div>


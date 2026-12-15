<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h3 class="mb-3"><?= user_role() === 'admin' ? 'Admin' : 'Organizer' ?> Dashboard</h3>
<div class="row g-3 mb-4">
    <?php foreach ([['Events', $s['events']], ['Tickets sold', $s['sold']], ['Paid transactions', $s['trx']], ['Revenue', rupiah($s['revenue'])],
        ['Quota / available', $s['quota'] . ' / ' . $s['available']], ['Check-in', $s['used'] . ' of ' . $s['issued'] . ($s['issued'] ? ' (' . round($s['used'] / $s['issued'] * 100) . '%)' : '')]] as [$l, $v]): ?>
        <div class="col-6 col-lg-4"><div class="card stat"><div class="card-body"><div class="text-muted small"><?= $l ?></div><div class="fs-4"><?= $v ?></div></div></div></div>
    <?php endforeach ?>
</div>
<div class="row g-4">
    <div class="col-lg-7"><div class="card"><div class="card-body"><h5>Revenue, last 14 days</h5><canvas id="chart" height="120"></canvas></div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-body"><h5>Popular events</h5>
        <?php foreach ($s['popular'] as $p): ?><div class="d-flex justify-content-between border-bottom py-1"><span><?= esc($p['event_name']) ?></span><strong><?= (int) $p['sold'] ?> tickets</strong></div><?php endforeach ?>
        <?php if (! $s['popular']): ?><p class="text-muted mb-0">No sales yet.</p><?php endif ?></div></div></div>
    <div class="col-12"><div class="card"><div class="card-body"><h5>Latest transactions</h5>
        <table class="table table-sm mb-0"><?php foreach ($s['recent'] as $r): ?><tr><td><?= esc($r['booking_code']) ?></td><td><?= esc($r['booker_name']) ?></td><td><?= esc($r['event_name']) ?></td><td><?= rupiah($r['total_amount']) ?></td><td><?= status_badge($r['status']) ?></td><td class="text-muted"><?= esc($r['booking_date']) ?></td></tr><?php endforeach ?></table></div></div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const rows = <?= json_encode($s['chart']) ?>;
const chart = new Chart(document.getElementById('chart'), { type: 'bar', data: { labels: rows.map(r => r.d), datasets: [{ label: 'Revenue (Rp)', data: rows.map(r => +r.total), borderRadius: 6 }] }, options: { plugins: { legend: { display: false } } } });
function paintChart() {
  const css = getComputedStyle(document.documentElement), v = n => css.getPropertyValue(n).trim();
  chart.data.datasets[0].backgroundColor = v('--accent');
  Object.values(chart.options.scales).forEach(s => { s.ticks = {...s.ticks, color: v('--muted')}; s.grid = {...s.grid, color: v('--line')}; });
  chart.update('none');
}
paintChart();
document.addEventListener('themechange', paintChart);
</script>
<?= $this->endSection() ?>

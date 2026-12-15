<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h3 class="mb-3">Welcome, <?= esc(session('name')) ?></h3>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card stat"><div class="card-body"><div class="text-muted small">Total bookings</div><div class="fs-3"><?= (int) $counts['total'] ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat"><div class="card-body"><div class="text-muted small">Waiting for payment</div><div class="fs-3"><?= (int) $counts['pending'] ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat"><div class="card-body"><div class="text-muted small">Paid</div><div class="fs-3"><?= (int) $counts['paid'] ?></div></div></div></div>
</div>
<div class="row g-4">
    <div class="col-md-6"><div class="card"><div class="card-body"><h5>Recent bookings</h5>
        <table class="table table-sm"><?php foreach ($recent as $b): ?><tr><td><a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a><br><small><?= esc($b['event_name']) ?></small></td><td class="text-end"><?= rupiah($b['total_amount']) ?><br><?= status_badge($b['status']) ?></td></tr><?php endforeach ?></table>
        <?php if (! $recent): ?><p class="text-muted">No bookings yet. <a href="<?= site_url('events') ?>">Browse events</a></p><?php endif ?></div></div></div>
    <div class="col-md-6"><div class="card"><div class="card-body"><h5>Upcoming tickets</h5>
        <?php foreach ($upcoming as $t): ?><div class="border-bottom py-2"><strong><?= esc($t['event_name']) ?></strong><br><small><?= esc($t['event_date']) ?> &middot; <?= esc($t['ticket_name']) ?> &middot; <?= esc($t['ticket_code']) ?></small></div><?php endforeach ?>
        <?php if (! $upcoming): ?><p class="text-muted">No upcoming tickets.</p><?php else: ?><a href="<?= site_url('customer/tickets') ?>" class="btn btn-sm btn-primary mt-2">Open my tickets</a><?php endif ?></div></div></div>
</div>
<?= $this->endSection() ?>

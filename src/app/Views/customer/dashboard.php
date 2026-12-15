<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="welcome mb-4">
    <h1>Welcome, <?= esc(session('name')) ?></h1>
    <a class="btn btn-primary" href="<?= site_url('events') ?>">Explore events <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
</div>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Total bookings', 'total', 'calendar-event'],
        ['Waiting for payment', 'pending', 'clock'],
        ['Paid', 'paid', 'check-circle'],
    ] as [$label, $key, $icon]): ?>
        <div class="col-md-4">
            <div class="card stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="stat-icon bi bi-<?= $icon ?>" aria-hidden="true"></i>
                    <div class="text-muted small me-auto"><?= $label ?></div>
                    <div class="fs-3"><?= (int) $counts[$key] ?></div>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
<div class="row g-4">
    <div class="col-md-6">
        <section class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h5 mb-0">Recent bookings</h2>
                    <a class="small" href="<?= site_url('customer/bookings') ?>">My bookings</a>
                </div>
                <?php foreach ($recent as $b): ?>
                    <div class="d-flex justify-content-between gap-3 border-top py-3">
                        <div>
                            <a class="fw-bold" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>"><?= esc($b['event_name']) ?></a>
                            <div class="small text-muted"><?= esc($b['booking_code']) ?></div>
                        </div>
                        <div class="text-end small">
                            <?= rupiah($b['total_amount']) ?><br><?= status_badge($b['status']) ?>
                        </div>
                    </div>
                <?php endforeach ?>
                <?php if (! $recent): ?><p class="text-muted small mb-0">Your bookings will appear here once you reserve tickets.</p><?php endif ?>
            </div>
        </section>
    </div>
    <div class="col-md-6">
        <section class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h5 mb-0">Upcoming tickets</h2>
                    <a class="small" href="<?= site_url('customer/tickets') ?>">My tickets</a>
                </div>
                <?php foreach ($upcoming as $t): ?>
                    <div class="border-top py-3">
                        <strong><?= esc($t['event_name']) ?></strong>
                        <div class="small text-muted"><?= date('D, j M Y', strtotime($t['event_date'])) ?> · <?= esc($t['ticket_name']) ?> · <?= esc($t['ticket_code']) ?></div>
                    </div>
                <?php endforeach ?>
                <?php if (! $upcoming): ?><p class="text-muted small mb-0">No upcoming tickets yet. Your tickets will be ready here after payment.</p><?php endif ?>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>

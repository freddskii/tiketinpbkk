<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h3 class="mb-3">My Tickets</h3>
<div class="row g-3">
<?php foreach ($tickets as $t): ?>
    <div class="col-md-6"><div class="card"><div class="card-body d-flex gap-3 qr-row">
        <img class="qr" src="<?= $t['qr'] ?>" width="130" height="130" alt="QR">
        <div>
            <h6 class="mb-1"><?= esc($t['event_name']) ?></h6>
            <div class="small text-muted"><?= esc($t['event_date']) ?>, <?= esc(substr($t['start_time'], 0, 5)) ?> &middot; <?= esc($t['venue']) ?></div>
            <div class="small mt-1"><?= esc($t['ticket_name']) ?> &middot; <strong><?= esc($t['ticket_code']) ?></strong><br>
                <?= esc($t['attendee_name']) ?> &middot; Booking <?= esc($t['booking_code']) ?></div>
            <details class="small mt-1"><summary class="text-muted">QR token (for manual check-in)</summary><code><?= esc($t['qr_token']) ?></code></details>
            <div class="mt-2"><?= status_badge($t['status']) ?> <a class="btn btn-sm btn-primary ms-2" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a></div>
        </div>
    </div></div></div>
<?php endforeach ?>
</div>
<?php if (! $tickets): ?><p class="text-muted">No tickets yet. Tickets appear here after a payment is verified.</p><?php endif ?>
<?= $this->endSection() ?>

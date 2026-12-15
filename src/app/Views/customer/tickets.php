<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('customer/dashboard'), 'label' => 'Dashboard']) ?>
<div class="section-heading"><h1>My tickets</h1></div>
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
<?php if (! $tickets): ?>
    <div class="card text-center py-5 px-3">
        <i class="bi bi-ticket-perforated fs-1 text-muted" aria-hidden="true"></i>
        <h2 class="h4 mt-3">No tickets yet</h2>
        <p class="text-muted">Your e-tickets will appear here after payment is confirmed.</p>
        <a class="btn btn-primary mx-auto" href="<?= site_url('customer/bookings') ?>">View my bookings</a>
    </div>
<?php endif ?>
<?= $this->endSection() ?>

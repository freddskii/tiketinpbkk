<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('customer/dashboard'), 'label' => 'Dashboard']) ?>
<div class="section-heading"><h1>My bookings</h1></div>
<?php if (! $bookings): ?>
    <div class="card text-center py-5">
        <i class="bi bi-calendar-event fs-1 text-muted" aria-hidden="true"></i>
        <h2 class="h4 mt-3 mb-4">No bookings yet</h2>
        <a class="btn btn-primary mx-auto" href="<?= site_url('events') ?>">Explore events</a>
    </div>
<?php else: ?>
<div class="card"><div class="card-body"><table class="table dt booking-list">
    <thead><tr><th>Code</th><th>Event</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($bookings as $b): ?><tr>
        <td data-label="Code"><?= esc($b['booking_code']) ?></td>
        <td data-label="Event"><?= esc($b['event_name']) ?></td>
        <td data-label="Date"><?= esc($b['booking_date']) ?></td>
        <td data-label="Total"><?= rupiah($b['total_amount']) ?></td>
        <td data-label="Status"><?= status_badge($b['status']) ?></td>
        <td><a class="btn btn-sm btn-primary" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">View details</a></td></tr><?php endforeach ?></tbody>
</table></div></div>
<?php endif ?>
<?= $this->endSection() ?>

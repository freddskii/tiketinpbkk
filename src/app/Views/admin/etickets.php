<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url(area() . '/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">E-Tickets</h3>
<div class="card"><div class="card-body"><table class="table dt">
    <thead><tr><th>Ticket</th><th>Attendee</th><th>Event</th><th>Category</th><th>Booking</th><th>Status</th><th>Issued</th></tr></thead>
    <tbody><?php foreach ($tickets as $t): ?><tr><td><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['event_name']) ?></td><td><?= esc($t['ticket_name']) ?></td><td><?= esc($t['booking_code']) ?></td><td><?= status_badge($t['status']) ?></td><td><?= esc($t['issued_at']) ?></td></tr><?php endforeach ?></tbody>
</table></div></div>
<?= $this->endSection() ?>

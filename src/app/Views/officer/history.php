<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('officer/scan'), 'label' => 'Check-in']) ?>
<h3 class="mb-3">Check-in history</h3>
<div class="card"><div class="card-body"><table class="table table-sm dt">
    <thead><tr><th>Time</th><th>Result</th><th>Ticket</th><th>Attendee</th><th>Event</th><th>Officer</th></tr></thead>
    <tbody><?php foreach ($history as $h): ?><tr><td><?= esc($h['checkin_time']) ?></td><td><?= status_badge($h['status']) ?></td><td><?= esc($h['ticket_code'] ?? '-') ?></td><td><?= esc($h['attendee_name'] ?? '-') ?></td><td><?= esc($h['event_name'] ?? '-') ?></td><td><?= esc($h['officer']) ?></td></tr><?php endforeach ?></tbody>
</table></div></div>
<?= $this->endSection() ?>

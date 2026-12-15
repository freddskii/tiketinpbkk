<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h3 class="mb-3">My Bookings</h3>
<div class="card"><div class="card-body"><table class="table dt">
    <thead><tr><th>Code</th><th>Event</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($bookings as $b): ?><tr>
        <td><?= esc($b['booking_code']) ?></td><td><?= esc($b['event_name']) ?></td><td><?= esc($b['booking_date']) ?></td>
        <td><?= rupiah($b['total_amount']) ?></td><td><?= status_badge($b['status']) ?></td>
        <td><a class="btn btn-sm btn-primary" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Detail</a></td></tr><?php endforeach ?></tbody>
</table></div></div>
<?= $this->endSection() ?>

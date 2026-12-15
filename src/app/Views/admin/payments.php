<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url(area() . '/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">Payments</h3>
<div class="card"><div class="card-body"><table class="table dt align-middle">
    <thead><tr><th>Reference</th><th>Booking</th><th>Event</th><th>Method</th><th>Amount</th><th>Status</th><th>Paid at</th><th></th></tr></thead>
    <tbody><?php foreach ($payments as $p): ?><tr>
        <td><?= esc($p['payment_reference']) ?></td><td><?= esc($p['booking_code']) ?> <?= status_badge($p['booking_status']) ?></td><td><?= esc($p['event_name']) ?></td><td><?= esc($p['payment_method']) ?></td>
        <td><?= rupiah($p['amount']) ?></td><td><?= status_badge($p['payment_status']) ?></td><td><?= esc($p['paid_at']) ?></td>
        <td><?php if ($p['payment_status'] === 'pending' && $p['booking_status'] === 'pending'): ?>
            <form method="post" action="<?= site_url(area() . "/payments/{$p['id']}/confirm") ?>" onsubmit="return confirm('Confirm this payment manually?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-success">Confirm manually</button></form>
        <?php elseif ($p['payment_status'] === 'paid' && user_role() === 'admin'): ?>
            <form class="d-flex gap-1" method="post" action="<?= site_url("admin/payments/{$p['id']}/refund") ?>" onsubmit="return confirm('Record a refund for this payment?')"><?= csrf_field() ?>
                <input class="form-control form-control-sm" name="reason" placeholder="Refund reason" maxlength="255" required><button class="btn btn-sm btn-outline-danger">Refund</button></form>
        <?php elseif ($p['payment_status'] === 'refunded'): ?><small class="text-muted"><?= esc($p['refund_note']) ?></small><?php endif ?></td></tr><?php endforeach ?></tbody>
</table></div></div>
<?= $this->endSection() ?>

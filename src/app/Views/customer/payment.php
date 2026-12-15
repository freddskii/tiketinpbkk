<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center"><div class="col-md-6"><div class="card"><div class="card-body p-4">
    <h4>Payment <?= status_badge($p['payment_status']) ?></h4>
    <table class="table table-sm">
        <tr><td>Reference</td><td><?= esc($p['payment_reference']) ?></td></tr>
        <tr><td>Booking</td><td><a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td></tr>
        <tr><td>Method</td><td><?= esc($p['payment_method']) ?></td></tr>
        <tr><td>Amount</td><td class="fw-bold"><?= rupiah($p['amount']) ?></td></tr>
        <tr><td>Created</td><td><?= esc($p['created_at']) ?></td></tr>
        <?php if ($p['paid_at']): ?><tr><td>Paid at</td><td><?= esc($p['paid_at']) ?></td></tr><?php endif ?>
    </table>
    <?php if ($p['payment_status'] === 'pending' && ! config('Tiketin')->simulatorEnabled()): ?>
        <div class="alert alert-info small mb-0">Waiting for the payment gateway to confirm this payment. Reload this page after paying.</div>
    <?php elseif ($p['payment_status'] === 'pending'): ?>
        <div class="alert alert-warning small">Sandbox gateway. In production the payment provider calls <code>POST /webhooks/payment</code>; here the buttons send the same signed callback.</div>
        <form method="post" action="<?= site_url('customer/payments/' . $p['payment_reference'] . '/simulate') ?>" class="d-flex flex-wrap gap-2"><?= csrf_field() ?>
            <button name="result" value="paid" class="btn btn-success flex-fill">Simulate: pay</button>
            <button name="result" value="failed" class="btn btn-outline-danger flex-fill">Simulate: fail</button>
        </form>
    <?php elseif ($p['payment_status'] === 'paid'): ?>
        <a class="btn btn-primary w-100 mb-2" href="<?= site_url('customer/tickets') ?>">View my e-tickets</a>
        <button class="btn btn-outline-secondary w-100" onclick="window.print()"><i class="bi bi-printer"></i> Print receipt</button>
    <?php else: ?><a class="btn btn-primary w-100" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Back to booking</a><?php endif ?>
</div></div></div></div>
<?= $this->endSection() ?>

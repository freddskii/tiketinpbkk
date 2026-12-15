<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('customer/bookings'), 'label' => 'My bookings']) ?>
<h3>Booking <?= esc($b['booking_code']) ?> <?= status_badge($b['status']) ?></h3>
<p class="text-muted"><?= esc($event['event_name']) ?> &middot; <?= esc($event['event_date']) ?> &middot; <?= esc($event['venue']) ?></p>
<div class="row g-4">
    <div class="col-md-7"><div class="card mb-3"><div class="card-body"><h5>Order summary</h5>
        <table class="table table-sm">
            <?php foreach ($items as $i): ?><tr><td><?= esc($i['ticket_name']) ?> &times; <?= $i['quantity'] ?></td><td class="text-end"><?= rupiah($i['unit_price']) ?> each</td><td class="text-end"><?= rupiah($i['subtotal']) ?></td></tr><?php endforeach ?>
            <tr><td colspan="2">Subtotal</td><td class="text-end"><?= rupiah($b['subtotal']) ?></td></tr>
            <tr><td colspan="2">Admin fee</td><td class="text-end"><?= rupiah($b['admin_fee']) ?></td></tr>
            <tr><td colspan="2">Discount<?php if ($b['referral_code']): ?> (referral <?= esc($b['referral_code']) ?>)<?php endif ?></td><td class="text-end">- <?= rupiah($b['discount']) ?></td></tr>
            <tr class="fw-bold"><td colspan="2">Total</td><td class="text-end"><?= rupiah($b['total_amount']) ?></td></tr>
        </table>
        <p class="small text-muted mb-0">Booked by <?= esc($b['booker_name']) ?> (<?= esc($b['booker_email']) ?>)</p>
    </div></div>
    <?php if ($payments): ?><div class="card"><div class="card-body"><h5>Payment history</h5><table class="table table-sm mb-0">
        <?php foreach ($payments as $p): ?><tr><td><a href="<?= site_url('customer/payments/' . $p['payment_reference']) ?>"><?= esc($p['payment_reference']) ?></a></td><td><?= esc($p['payment_method']) ?></td><td><?= rupiah($p['amount']) ?></td><td><?= status_badge($p['payment_status']) ?></td><td><?= esc($p['paid_at']) ?></td></tr><?php endforeach ?></table></div></div><?php endif ?></div>
    <div class="col-md-5"><div class="card"><div class="card-body">
        <?php if ($b['status'] === 'pending'): ?>
            <h5>Pay now</h5>
            <p class="small">Pay before <strong id="deadline" data-t="<?= esc($b['expired_at']) ?>"><?= esc($b['expired_at']) ?></strong> <span class="badge bg-warning text-dark" id="left"></span></p>
            <form method="post" action="<?= site_url('customer/payments') ?>"><?= csrf_field() ?>
                <input type="hidden" name="booking_code" value="<?= esc($b['booking_code']) ?>">
                <select class="form-select mb-2" name="method"><?php foreach ($methods as $m): ?><option><?= esc($m) ?></option><?php endforeach ?></select>
                <button class="btn btn-primary w-100">Continue to payment</button>
            </form>
            <form method="post" action="<?= site_url('customer/bookings/' . $b['booking_code'] . '/cancel') ?>" class="mt-2" onsubmit="return confirm('Cancel this booking?')"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm w-100">Cancel booking</button></form>
        <?php elseif ($b['status'] === 'paid'): ?>
            <h5>Paid</h5><p>Your e-tickets are ready.</p><a class="btn btn-primary w-100" href="<?= site_url('customer/tickets') ?>">View e-tickets</a>
        <?php else: ?><p class="mb-0">This booking is <?= esc($b['status']) ?>. <a href="<?= site_url('events') ?>">Book again</a></p><?php endif ?>
    </div></div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const d = document.getElementById('deadline');
if (d) { const end = new Date(d.dataset.t.replace(' ', 'T')); const l = document.getElementById('left');
  setInterval(() => { const s = Math.floor((end - new Date()) / 1000); l.textContent = s > 0 ? Math.floor(s/60) + 'm ' + (s%60) + 's left' : 'expired - reload'; }, 1000); }
</script>
<?= $this->endSection() ?>

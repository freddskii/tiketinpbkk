<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-7">
        <?php if ($event['poster']): ?><img class="event-poster" src="<?= base_url('uploads/' . esc($event['poster'], 'url')) ?>" alt=""><?php endif ?>
        <div class="eyebrow"><?= esc($event['category_name']) ?></div>
        <h1 class="event-title"><?= esc($event['event_name']) ?></h1>
        <p class="text-muted"><i class="bi bi-calendar-event"></i> <?= esc(date('l, j F Y', strtotime($event['event_date']))) ?>, <?= esc(substr($event['start_time'], 0, 5)) ?> - <?= esc(substr($event['end_time'], 0, 5)) ?><br>
            <i class="bi bi-geo-alt"></i> <?= esc($event['venue']) ?>, <?= esc($event['address']) ?></p>
        <div><?= nl2br(esc($event['description'])) ?></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <h5>Tickets</h5>
            <?php $canBook = user_role() === 'customer'; ?>
            <form method="post" action="<?= site_url('customer/bookings') ?>" id="bookForm"><?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                <table class="table align-middle">
                    <?php foreach ($tickets as $t):
                        $left = $t['quota'] - $t['reserved_qty'] - $t['sold_qty'];
                        $onSale = $now >= $t['sale_start'] && $now <= $t['sale_end'];
                        $max = min((int) $t['max_per_order'], $left); ?>
                        <tr>
                            <td><strong><?= esc($t['ticket_name']) ?></strong><br><span class="small text-muted"><?= rupiah($t['price']) ?> &middot; max <?= $t['max_per_order'] ?>/order</span></td>
                            <td class="text-end">
                                <?php if ($left <= 0): ?><span class="badge bg-danger">Sold out</span>
                                <?php elseif (! $onSale): ?><span class="badge bg-secondary"><?= $now < $t['sale_start'] ? 'Not yet on sale' : 'Sale ended' ?></span>
                                <?php else: ?><span class="small text-muted d-block"><?= $left ?> left</span>
                                    <?php if ($canBook): ?><input type="number" class="form-control form-control-sm d-inline-block qty" name="qty[<?= $t['id'] ?>]" value="0" min="0" max="<?= $max ?>" data-price="<?= (int) $t['price'] ?>"><?php endif ?>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </table>
                <?php if ($canBook): ?>
                    <div class="mb-2"><label class="form-label small">Name</label><input class="form-control" name="name" required value="<?= esc(oldv('name', session('name'))) ?>"></div>
                    <div class="mb-2"><label class="form-label small">E-mail (tickets are sent here)</label><input type="email" class="form-control" name="email" required value="<?= esc(oldv('email', $email)) ?>"></div>
                    <div class="mb-2"><label class="form-label small">Phone</label><input class="form-control" name="phone" value="<?= esc(oldv('phone')) ?>"></div>
                    <div class="mb-3"><label class="form-label small">Attendees (optional): one &quot;name, e-mail&quot; per line, in ticket order</label><textarea class="form-control" name="attendees" rows="2" placeholder="Budi Santoso, budi@example.com"><?= esc(oldv('attendees')) ?></textarea></div>
                    <div class="mb-3"><label class="form-label small">Referral code (optional)</label><input class="form-control text-uppercase" name="referral_code" id="referral" maxlength="12" value="<?= esc(oldv('referral_code')) ?>">
                        <div class="form-text"><?= (int) config('Tiketin')->referralPercent ?>% off tickets, up to <?= rupiah(config('Tiketin')->referralMaxDiscount) ?>. Checked when you book.</div></div>
                    <p class="small text-muted mb-1">Estimated subtotal: <strong id="sub">Rp0</strong> + admin fee <?= rupiah(config('Tiketin')->adminFee) ?> (final total is calculated by the server)</p>
                    <button class="btn btn-primary w-100">Book now</button>
                <?php elseif (! user_role()): ?><a class="btn btn-primary w-100" href="<?= site_url('login') ?>">Log in to book</a>
                <?php else: ?><p class="small text-muted mb-0">Only customer accounts can book tickets.</p><?php endif ?>
            </form>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const qs = document.querySelectorAll('.qty'), sub = document.getElementById('sub');
function calc(){ let t=0; qs.forEach(q=>t+=(+q.value||0)*q.dataset.price); if(sub) sub.textContent='Rp'+t.toLocaleString('id-ID'); }
qs.forEach(q=>q.addEventListener('input',calc));
</script>
<?= $this->endSection() ?>

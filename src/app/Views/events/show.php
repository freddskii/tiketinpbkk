<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$poster = event_poster($event);
$canBook = user_role() === 'customer';
$quantities = (array) oldv('qty', []);
?>
<a class="event-action d-inline-block mb-3" href="<?= site_url('events') ?>">
    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Explore events
</a>
<div class="row g-4">
    <div class="col-lg-7 text-break">
        <?php if ($poster): ?>
            <img class="event-poster" src="<?= esc($poster) ?>" alt="">
        <?php endif ?>
        <div class="eyebrow">
            <i class="bi bi-<?= category_icon($event['category_name']) ?> me-1" aria-hidden="true"></i>
            <?= esc($event['category_name']) ?>
        </div>
        <h1 class="event-title"><?= esc($event['event_name']) ?></h1>
        <div class="event-meta d-flex gap-2 mb-3">
            <i class="bi bi-calendar-event text-primary" aria-hidden="true"></i>
            <div>
                <time class="d-block fw-bold text-body" datetime="<?= esc($event['event_date']) ?>"><?= date('l, j F Y', strtotime($event['event_date'])) ?></time>
                <?= esc(substr($event['start_time'], 0, 5)) ?> – <?= esc(substr($event['end_time'], 0, 5)) ?>
            </div>
        </div>
        <div class="event-meta d-flex gap-2">
            <i class="bi bi-geo-alt text-primary" aria-hidden="true"></i>
            <div>
                <strong class="d-block text-body"><?= esc($event['venue']) ?></strong>
                <?= esc($event['address']) ?>
            </div>
        </div>
        <?php if ($event['description']): ?>
            <div class="border-top mt-4 pt-4">
                <h2 class="h5">About this event</h2>
                <?= nl2br(esc($event['description'])) ?>
            </div>
        <?php endif ?>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-1"><i class="bi bi-ticket-perforated text-primary me-1" aria-hidden="true"></i> Tickets</h2>
                <form method="post" action="<?= site_url('customer/bookings') ?>" id="bookForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                    <?php if (! $tickets): ?>
                        <p class="text-muted mt-3 mb-0">No tickets are available yet.</p>
                    <?php endif ?>
                    <?php foreach ($tickets as $t):
                        $id = (int) $t['id'];
                        $left = $t['quota'] - $t['reserved_qty'] - $t['sold_qty'];
                        $onSale = $now >= $t['sale_start'] && $now <= $t['sale_end'];
                        $max = min((int) $t['max_per_order'], $left); ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
                            <div class="text-break ticket-info">
                                <strong><?= esc($t['ticket_name']) ?></strong>
                                <div class="small text-muted" id="price-<?= $id ?>"><?= rupiah($t['price']) ?><span class="ticket-dot"> · </span><span class="ticket-limit">Max <?= (int) $t['max_per_order'] ?> per order</span></div>
                            </div>
                            <div class="ms-auto text-end">
                                <?php if ($left <= 0): ?>
                                    <span class="badge bg-danger">Sold out</span>
                                <?php elseif (! $onSale): ?>
                                    <span class="badge bg-secondary"><?= $now < $t['sale_start'] ? 'Not yet on sale' : 'Sale ended' ?></span>
                                <?php else: ?>
                                    <?php if ($canBook): ?>
                                        <div class="d-flex align-items-center gap-1">
                                            <button hidden type="button" class="btn btn-outline-secondary px-2" data-step="-1" aria-label="Remove one <?= esc($t['ticket_name']) ?> ticket"><i class="bi bi-dash"></i></button>
                                            <input type="number" inputmode="numeric" class="form-control text-center px-1 qty" name="qty[<?= $id ?>]"
                                                   aria-label="<?= esc($t['ticket_name']) ?> quantity" aria-describedby="price-<?= $id ?> left-<?= $id ?>"
                                                   value="<?= (int) ($quantities[$id] ?? 0) ?>" min="0" max="<?= $max ?>" data-price="<?= (int) $t['price'] ?>">
                                            <button hidden type="button" class="btn btn-outline-secondary px-2" data-step="1" aria-label="Add one <?= esc($t['ticket_name']) ?> ticket"><i class="bi bi-plus"></i></button>
                                        </div>
                                    <?php endif ?>
                                    <span class="small text-muted" id="left-<?= $id ?>"><?= $left ?> left</span>
                                <?php endif ?>
                            </div>
                        </div>
                    <?php endforeach ?>
                    <?php if ($tickets && $canBook): ?>
                        <h2 class="h5 mt-4 mb-3">Contact details</h2>
                        <div class="mb-3">
                            <label class="form-label" for="name">Full name</label>
                            <input class="form-control" id="name" name="name" autocomplete="name" required minlength="3" maxlength="100" value="<?= esc(oldv('name', session('name'))) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email address</label>
                            <input type="email" class="form-control" id="email" name="email" autocomplete="email" required maxlength="191" value="<?= esc(oldv('email', $email)) ?>" aria-describedby="email-hint">
                            <div class="form-text" id="email-hint">We’ll send your tickets here after payment.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="phone">Phone number <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="tel" class="form-control" id="phone" name="phone" autocomplete="tel" maxlength="20" value="<?= esc(oldv('phone')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="attendees">Attendees <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea class="form-control" id="attendees" name="attendees" rows="2" placeholder="Budi Santoso, budi@example.com" aria-describedby="attendee-hint"><?= esc(oldv('attendees')) ?></textarea>
                            <div class="form-text" id="attendee-hint">Enter one name and email per line, separated by a comma, in ticket order.</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="referral">Referral code <span class="text-muted fw-normal">(optional)</span></label>
                            <input class="form-control text-uppercase" name="referral_code" id="referral" maxlength="12" value="<?= esc(oldv('referral_code')) ?>" aria-describedby="referral-hint">
                            <div class="form-text" id="referral-hint">A valid code takes <?= (int) config('Tiketin')->referralPercent ?>% off tickets, up to <?= rupiah(config('Tiketin')->referralMaxDiscount) ?>.</div>
                        </div>
                        <div class="event-price mb-2">
                            <span>Ticket subtotal</span>
                            <strong id="sub" aria-live="polite">Rp0</strong>
                        </div>
                        <div class="small text-muted d-flex justify-content-between">
                            <span>Admin fee</span>
                            <span><?= rupiah(config('Tiketin')->adminFee) ?></span>
                        </div>
                        <p class="form-text my-3">You’ll see the final total and any discount before payment.</p>
                        <button class="btn btn-primary w-100">Book now</button>
                    <?php elseif ($tickets && ! user_role()): ?>
                        <a class="btn btn-primary w-100 mt-4" href="<?= site_url('login') ?>">Log in to book</a>
                    <?php elseif ($tickets): ?>
                        <p class="small text-muted mt-3 mb-0">Only customer accounts can book tickets.</p>
                    <?php endif ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($canBook && $tickets): ?>
<script>
const quantities = document.querySelectorAll('#bookForm .qty');
function updateTickets() {
    let subtotal = 0;
    quantities.forEach(input => {
        const count = input.valueAsNumber || 0;
        subtotal += count * input.dataset.price;
        input.previousElementSibling.disabled = count <= 0;
        input.nextElementSibling.disabled = count >= Number(input.max);
    });
    document.getElementById('sub').textContent = 'Rp' + subtotal.toLocaleString('id-ID');
}

document.querySelectorAll('#bookForm [data-step]').forEach(button => {
    button.hidden = false;
    button.addEventListener('click', () => {
        button.parentElement.querySelector('.qty').stepUp(Number(button.dataset.step));
        updateTickets();
    });
});
quantities.forEach(input => input.addEventListener('input', updateTickets));
updateTickets();
</script>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url(user_role() === 'officer' ? 'officer/scan' : user_role() . '/dashboard'), 'label' => user_role() === 'officer' ? 'Check-in' : 'Dashboard']) ?>
<div class="row g-4">
    <div class="col-md-6"><div class="card"><div class="card-body">
        <h5>My profile</h5>
        <form method="post" action="<?= site_url('profile') ?>"><?= csrf_field() ?>
            <div class="mb-2"><label class="form-label small">E-mail</label><input class="form-control" value="<?= esc($user['email']) ?>" disabled></div>
            <div class="mb-2"><label class="form-label small">Name</label><input class="form-control" name="name" value="<?= esc(oldv('name', $user['name'])) ?>" required></div>
            <div class="mb-3"><label class="form-label small">Phone</label><input class="form-control" name="phone" value="<?= esc(oldv('phone', $user['phone'])) ?>"></div>
            <hr><p class="small text-muted">Change password (leave empty to keep)</p>
            <div class="mb-2"><input type="password" class="form-control" name="old_password" placeholder="Current password"></div>
            <div class="mb-3"><input type="password" class="form-control" name="new_password" placeholder="New password (min 8)"></div>
            <button class="btn btn-primary">Save</button>
        </form>
    </div></div></div>
    <div class="col-md-6">
    <?php if ($referral): $cfg = config('Tiketin'); ?><div class="card mb-3"><div class="card-body">
        <h5>My referral code</h5>
        <p class="fs-3 fw-bold mb-1"><code><?= esc($referral['code']) ?></code></p>
        <p class="small text-muted mb-0">Friends get <?= (int) $cfg->referralPercent ?>% off tickets (up to <?= rupiah($cfg->referralMaxDiscount) ?>) on one booking. Used in <?= (int) $referral['uses'] ?> paid booking(s).</p>
    </div></div><?php endif ?>
    <div class="card"><div class="card-body">
        <h5>Recent activity</h5>
        <ul class="list-unstyled small mb-0"><?php foreach ($logs as $l): ?><li><span class="text-muted"><?= esc($l['created_at']) ?></span> &middot; <?= esc($l['activity']) ?> <?= esc($l['description']) ?></li><?php endforeach ?></ul>
    </div></div></div>
</div>
<?= $this->endSection() ?>

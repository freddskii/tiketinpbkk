<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center auth"><div class="col-md-7 col-lg-5"><div class="card"><div class="card-body p-4">
    <h4 class="mb-3">Choose a new password</h4>
    <form method="post" action="<?= site_url('reset-password') ?>"><?= csrf_field() ?><input type="hidden" name="token" value="<?= esc($token) ?>">
        <div class="mb-3"><label class="form-label">New password</label><input type="password" class="form-control" name="password" required></div>
        <div class="mb-3"><label class="form-label">Confirm</label><input type="password" class="form-control" name="confirm" required></div>
        <button class="btn btn-primary w-100">Save password</button>
    </form>
</div></div></div></div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center auth"><div class="col-md-7 col-lg-5"><div class="card"><div class="card-body p-4">
    <h4 class="mb-3">Forgot password</h4>
    <form method="post" action="<?= site_url('forgot-password') ?>"><?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Your e-mail</label><input type="email" class="form-control" name="email" required></div>
        <button class="btn btn-primary w-100">Send reset link</button>
    </form>
</div></div></div></div>
<?= $this->endSection() ?>

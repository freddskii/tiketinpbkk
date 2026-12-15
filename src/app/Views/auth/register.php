<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center auth"><div class="col-md-7 col-lg-5"><div class="card"><div class="card-body p-4">
    <h4 class="mb-3">Create account</h4>
    <form method="post" action="<?= site_url('auth/register') ?>"><?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Full name</label><input class="form-control" name="name" value="<?= esc(oldv('name')) ?>" required></div>
        <div class="mb-3"><label class="form-label">E-mail</label><input type="email" class="form-control" name="email" value="<?= esc(oldv('email')) ?>" required></div>
        <div class="mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= esc(oldv('phone')) ?>"></div>
        <div class="mb-3"><label class="form-label">Password (min 8 characters)</label><input type="password" class="form-control" name="password" required></div>
        <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" class="form-control" name="confirm" required></div>
        <button class="btn btn-primary w-100">Register</button>
    </form>
</div></div></div></div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center auth"><div class="col-md-7 col-lg-5"><div class="card"><div class="card-body p-4">
    <h4 class="mb-3">Login</h4>
    <form method="post" action="<?= site_url('auth/login') ?>"><?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">E-mail</label><input type="email" class="form-control" name="email" value="<?= esc(oldv('email')) ?>" required autofocus></div>
        <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
        <button class="btn btn-primary w-100">Login</button>
    </form>
    <p class="small mt-3 mb-0"><a href="<?= site_url('forgot-password') ?>">Forgot password?</a> &middot; <a href="<?= site_url('register') ?>">Create account</a></p>
</div></div></div></div>
<?= $this->endSection() ?>

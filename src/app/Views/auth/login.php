<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="auth col-md-7 col-lg-5 mx-auto">
    <div class="card">
        <div class="card-body">
            <h1 class="h4 text-center mb-4">Welcome back</h1>
            <form method="post" action="<?= site_url('auth/login') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" autocomplete="username" value="<?= esc(oldv('email')) ?>" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                    <div class="text-end small mt-2"><a href="<?= site_url('forgot-password') ?>">Forgot password?</a></div>
                </div>
                <button class="btn btn-primary w-100">Log in</button>
            </form>
            <p class="small text-center text-muted mt-4 mb-0">New to Tiketin? <a href="<?= site_url('register') ?>">Create an account</a></p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="auth col-md-7 col-lg-5 mx-auto">
    <div class="card">
        <div class="card-body">
            <h1 class="h4 text-center mb-4">Create your account</h1>
            <form method="post" action="<?= site_url('auth/register') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control" id="name" name="name" autocomplete="name" value="<?= esc(oldv('name')) ?>" minlength="3" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="<?= esc(oldv('email')) ?>" maxlength="191" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Phone number <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="tel" class="form-control" id="phone" name="phone" autocomplete="tel" value="<?= esc(oldv('phone')) ?>" maxlength="20">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
                    <div class="form-text" id="password-hint">Use at least 8 characters.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="confirm">Confirm password</label>
                    <input type="password" class="form-control" id="confirm" name="confirm" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary w-100">Sign up</button>
            </form>
            <p class="small text-center text-muted mt-4 mb-0">Already have an account? <a href="<?= site_url('login') ?>">Log in</a></p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="auth col-md-7 col-lg-5 mx-auto">
    <div class="card">
        <div class="card-body">
            <h1 class="h4 text-center mb-4">Choose a new password</h1>
            <form method="post" action="<?= site_url('reset-password') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= esc($token) ?>">
                <div class="mb-3">
                    <label class="form-label" for="password">New password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
                    <div class="form-text" id="password-hint">Use at least 8 characters.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="confirm">Confirm new password</label>
                    <input type="password" class="form-control" id="confirm" name="confirm" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary w-100">Save password</button>
            </form>
            <p class="small text-center mt-4 mb-0"><a href="<?= site_url('login') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to login</a></p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

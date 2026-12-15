<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="auth col-md-7 col-lg-5 mx-auto">
    <div class="card">
        <div class="card-body">
            <h1 class="h4 text-center mb-2">Forgot your password?</h1>
            <p class="small text-center text-muted mb-4">Enter the email address you used to sign up. We’ll send you a link to reset your password.</p>
            <form method="post" action="<?= site_url('forgot-password') ?>">
                <?= csrf_field() ?>
                <div class="mb-4">
                    <label class="form-label" for="email">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" autocomplete="email" required>
                </div>
                <button class="btn btn-primary w-100">Send reset link</button>
            </form>
            <p class="small text-center mt-4 mb-0"><a href="<?= site_url('login') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to login</a></p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

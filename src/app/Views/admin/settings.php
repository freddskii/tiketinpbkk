<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('admin/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">Settings</h3>
<div class="card"><div class="card-body">
    <table class="table mb-2">
        <tr><td>Admin fee per booking</td><td><?= rupiah($cfg->adminFee) ?></td></tr>
        <tr><td>Referral discount</td><td><?= (int) $cfg->referralPercent ?>%, up to <?= rupiah($cfg->referralMaxDiscount) ?></td></tr>
        <tr><td>Payment deadline</td><td><?= (int) $cfg->paymentMinutes ?> minutes</td></tr>
        <tr><td>Payment gateway</td><td><?= $cfg->midtransServerKey !== '' ? 'Midtrans sandbox' : ($cfg->simulatorEnabled() ? 'Built-in simulator' : 'Not configured') ?></td></tr>
        <tr><td>Signed webhook secret</td><td><?= $cfg->webhookSecret !== '' ? 'Set' : 'Not set' ?></td></tr>
        <tr><td>E-mail server</td><td><?= $email->SMTPHost !== '' ? esc($email->SMTPHost) : 'Not set' ?></td></tr>
    </table>
    <p class="small text-muted mb-0">These values are read from <code>.env</code>. Change them there.</p>
</div></div>
<?= $this->endSection() ?>

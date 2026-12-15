<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('admin/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">Activity log <small class="text-muted fs-6">(latest 200)</small></h3>
<div class="card"><div class="card-body"><table class="table table-sm dt">
    <thead><tr><th>Time</th><th>User</th><th>Activity</th><th>Description</th><th>IP</th></tr></thead>
    <tbody><?php foreach ($logs as $l): ?><tr><td><?= esc($l['created_at']) ?></td><td><?= esc($l['name'] ?? '-') ?></td><td><?= esc($l['activity']) ?></td><td><?= esc($l['description']) ?></td><td><?= esc($l['ip_address']) ?></td></tr><?php endforeach ?></tbody>
</table></div></div>
<?= $this->endSection() ?>

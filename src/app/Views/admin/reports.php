<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url(area() . '/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">Reports</h3>
<div class="card mb-3"><div class="card-body">
    <form class="row g-2" method="get">
        <div class="col-md-3"><label class="form-label small">From</label><input type="date" class="form-control" name="from" value="<?= esc($f['from']) ?>"></div>
        <div class="col-md-3"><label class="form-label small">To</label><input type="date" class="form-control" name="to" value="<?= esc($f['to']) ?>"></div>
        <div class="col-md-4"><label class="form-label small">Event</label><select class="form-select" name="event_id"><option value="">All events</option>
            <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $f['event_id'] == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Apply filter</button></div>
    </form>
</div></div>
<?php $qs = http_build_query(array_filter($f)); ?>
<div class="card"><div class="card-body"><table class="table align-middle mb-0">
    <?php foreach ($types as $k => $label): ?><tr><td><?= esc($label) ?></td><td class="text-end">
        <a class="btn btn-sm btn-outline-danger" href="<?= site_url(area() . "/reports/export/{$k}/pdf") . '?' . $qs ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
        <a class="btn btn-sm btn-outline-success" href="<?= site_url(area() . "/reports/export/{$k}/xlsx") . '?' . $qs ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a></td></tr><?php endforeach ?>
</table></div></div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h3 class="mb-4">Events</h3>
<form class="row g-2 mb-4" method="get">
    <div class="col-md-4"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Search name or venue"></div>
    <div class="col-md-3"><select class="form-select" name="category"><option value="">All categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><input type="date" class="form-control" name="date" value="<?= esc($date) ?>" title="From date"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
</form>
<div class="row g-4"><?php foreach ($events as $e) echo view('events/_card', ['e' => $e]); ?></div>
<?php if (! $events): ?><p class="text-muted">No events found.</p><?php endif ?>
<?= $this->endSection() ?>

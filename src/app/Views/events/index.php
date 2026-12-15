<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => base_url(), 'label' => 'Home']) ?>
<div class="section-heading">
    <h1>Explore events</h1>
    <?php if ($q !== '' || $cat || $date): ?><a href="<?= site_url('events') ?>">Clear filters</a><?php endif ?>
</div>
<form class="card mb-4" method="get" role="search">
    <div class="card-body row g-3 align-items-end">
        <div class="col-lg-4">
            <label for="q" class="form-label">Event or venue</label>
            <input type="search" id="q" class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Search by event or venue">
        </div>
        <div class="col-md-5 col-lg-3">
            <label for="category" class="form-label">Category</label>
            <select id="category" class="form-select" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-4 col-lg-3">
            <label for="date" class="form-label">From date</label>
            <input type="date" id="date" class="form-control" name="date" value="<?= esc($date) ?>">
        </div>
        <div class="col-md-3 col-lg-2"><button class="btn btn-primary w-100">Search</button></div>
    </div>
</form>
<?php if ($events): ?>
    <?= view('events/_grid', ['events' => $events]) ?>
<?php else: ?>
    <div class="text-center py-5">
        <i class="bi bi-calendar2-event fs-1 text-muted"></i>
        <h2 class="h4 mt-3">No events found</h2>
        <p class="text-muted">Try another name, category, or date.</p>
        <a class="btn btn-outline-primary" href="<?= site_url('events') ?>">Browse all events</a>
    </div>
<?php endif ?>
<?= $this->endSection() ?>

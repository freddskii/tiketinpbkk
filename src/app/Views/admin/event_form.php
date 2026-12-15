<?php $v = fn ($k, $d = '') => oldv($k, $event[$k] ?? $d); ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url(area() . '/events'), 'label' => 'Manage events']) ?>
<h3 class="mb-3"><?= $event ? 'Edit event' : 'New event' ?></h3>
<div class="card"><div class="card-body">
<form method="post" enctype="multipart/form-data" action="<?= site_url(area() . '/events' . ($event ? '/' . $event['id'] : '')) ?>"><?= csrf_field() ?>
    <?php if ($event): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Event name</label><input class="form-control" name="event_name" value="<?= esc($v('event_name')) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category_id" required>
            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $v('category_id') == $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-4"><label class="form-label">Date</label><input type="date" class="form-control" name="event_date" value="<?= esc($v('event_date')) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Start</label><input type="time" class="form-control" name="start_time" value="<?= esc(substr($v('start_time'), 0, 5)) ?>" required></div>
        <div class="col-md-4"><label class="form-label">End</label><input type="time" class="form-control" name="end_time" value="<?= esc(substr($v('end_time'), 0, 5)) ?>" required></div>
        <div class="col-md-5"><label class="form-label">Venue</label><input class="form-control" name="venue" value="<?= esc($v('venue')) ?>" required></div>
        <div class="col-md-7"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= esc($v('address')) ?>" required></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" rows="4" name="description"><?= esc($v('description')) ?></textarea></div>
        <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status">
            <?php foreach (['draft', 'published', 'completed', 'cancelled', 'archived'] as $s): ?><option <?= $v('status', 'draft') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></div>
        <div class="col-md-4"><label class="form-label">Poster (JPG/PNG, max 2 MB)</label><input type="file" class="form-control" name="poster" accept=".jpg,.jpeg,.png"></div>
        <?php if ($organizers): ?><div class="col-md-4"><label class="form-label">Organizer</label><select class="form-select" name="organizer_id">
            <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= ($event['organizer_id'] ?? 0) == $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option><?php endforeach ?></select></div><?php endif ?>
    </div>
    <div class="mt-4"><button class="btn btn-primary">Save</button> <a class="btn btn-link" href="<?= site_url(area() . '/events') ?>">Cancel</a></div>
</form></div></div>
<?= $this->endSection() ?>

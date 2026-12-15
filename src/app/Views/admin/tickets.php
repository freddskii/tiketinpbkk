<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url(area() . '/events'), 'label' => 'Manage events']) ?>
<h3>Ticket categories <small class="text-muted fs-6">- <?= esc($event['event_name']) ?></small></h3>
<p class="small text-muted">Available = quota - reserved - sold. Quota cannot be set below reserved + sold. Set a category to <em>inactive</em> to stop selling it.</p>
<div class="card mb-4"><div class="card-body">
<?php foreach (array_merge($tickets, [['id' => '', 'ticket_name' => '', 'price' => '', 'quota' => '', 'max_per_order' => 5, 'sale_start' => '', 'sale_end' => '', 'status' => 'active', 'reserved_qty' => 0, 'sold_qty' => 0]]) as $t): ?>
<form class="row g-2 align-items-end border-bottom pb-3 mb-3" method="post" action="<?= site_url(area() . "/events/{$event['id']}/tickets" . ($t['id'] ? "/{$t['id']}" : '')) ?>"><?= csrf_field() ?><?php if ($t['id']): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="col-md-3"><label class="form-label small mb-0">Name</label><input class="form-control form-control-sm" name="ticket_name" value="<?= esc($t['ticket_name']) ?>" placeholder="<?= $t['id'] ? '' : 'New category (Early Bird, VIP...)' ?>" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Price (Rp)</label><input type="number" min="0" class="form-control form-control-sm" name="price" value="<?= esc($t['price']) ?>" required></div>
    <div class="col-md-1"><label class="form-label small mb-0">Quota</label><input type="number" min="1" class="form-control form-control-sm" name="quota" value="<?= esc($t['quota']) ?>" required></div>
    <div class="col-md-1"><label class="form-label small mb-0">Max/order</label><input type="number" min="1" class="form-control form-control-sm" name="max_per_order" value="<?= esc($t['max_per_order']) ?>" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Sale start</label><input type="datetime-local" class="form-control form-control-sm" name="sale_start" value="<?= $t['sale_start'] ? esc(str_replace(' ', 'T', substr($t['sale_start'], 0, 16))) : '' ?>" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Sale end</label><input type="datetime-local" class="form-control form-control-sm" name="sale_end" value="<?= $t['sale_end'] ? esc(str_replace(' ', 'T', substr($t['sale_end'], 0, 16))) : '' ?>" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Status</label><select class="form-select form-select-sm" name="status"><option <?= $t['status'] === 'active' ? 'selected' : '' ?>>active</option><option <?= $t['status'] === 'inactive' ? 'selected' : '' ?>>inactive</option></select></div>
    <div class="col-md-6 small text-muted"><?php if ($t['id']): ?>Reserved <strong><?= $t['reserved_qty'] ?></strong> &middot; Sold <strong><?= $t['sold_qty'] ?></strong> &middot; Available <strong><?= $t['quota'] - $t['reserved_qty'] - $t['sold_qty'] ?></strong><?php endif ?></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><?= $t['id'] ? 'Save' : 'Add category' ?></button></div>
</form>
<?php endforeach ?>
</div></div>

<h4>Ticket officers</h4>
<div class="card"><div class="card-body">
    <?php foreach ($officers as $o): ?>
        <form class="d-inline" method="post" action="<?= site_url(area() . "/events/{$event['id']}/officers/{$o['id']}") ?>"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE">
            <span class="officer-chip d-inline-block me-1 mb-1"><?= esc($o['name']) ?> (<?= esc($o['email']) ?>) <button class="btn btn-sm btn-link text-reset p-0 ms-1" title="Remove">&times;</button></span></form>
    <?php endforeach ?>
    <?php if (! $officers): ?><p class="text-muted">No officers assigned.</p><?php endif ?>
    <form class="row g-2 mt-2" method="post" action="<?= site_url(area() . "/events/{$event['id']}/officers") ?>"><?= csrf_field() ?>
        <div class="col-auto"><select class="form-select" name="officer_id"><?php foreach ($allOfficers as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['name']) ?> (<?= esc($o['email']) ?>)</option><?php endforeach ?></select></div>
        <div class="col-auto"><button class="btn btn-outline-primary">Assign officer</button></div>
    </form>
</div></div>
<?= $this->endSection() ?>

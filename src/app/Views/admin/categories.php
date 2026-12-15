<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('admin/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">Event categories</h3>
<div class="card"><div class="card-body">
<?php foreach (array_merge($cats, [['id' => '', 'category_name' => '', 'description' => '']]) as $c): ?>
<form class="row g-2 mb-2" method="post" action="<?= site_url('admin/event-categories' . ($c['id'] ? '/' . $c['id'] : '')) ?>"><?= csrf_field() ?><?php if ($c['id']): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="col-md-4"><input class="form-control form-control-sm" name="category_name" value="<?= esc($c['category_name']) ?>" placeholder="<?= $c['id'] ? '' : 'New category...' ?>" required></div>
    <div class="col-md-6"><input class="form-control form-control-sm" name="description" value="<?= esc($c['description']) ?>" placeholder="Description"></div>
    <div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-primary flex-fill"><?= $c['id'] ? 'Save' : 'Add' ?></button><?php if ($c['id']): ?><button class="btn btn-sm btn-outline-danger" name="_method" value="DELETE" onclick="return confirm('Delete this category?')">Delete</button><?php endif ?></div>
</form>
<?php endforeach ?>
</div></div>
<?= $this->endSection() ?>

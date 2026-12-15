<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/back', ['url' => site_url('admin/dashboard'), 'label' => 'Dashboard']) ?>
<h3 class="mb-3">Users</h3>
<div class="card"><div class="card-body">
<?php foreach (array_merge($users, [['id' => '', 'name' => '', 'email' => '', 'phone' => '', 'role_id' => role_id('customer'), 'status' => 'active']]) as $u): ?>
<form class="row g-2 align-items-end border-bottom pb-3 mb-3" method="post" action="<?= site_url('admin/users' . ($u['id'] ? '/' . $u['id'] : '')) ?>"><?= csrf_field() ?><?php if ($u['id']): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="col-md-2"><label class="form-label small mb-0">Name</label><input class="form-control form-control-sm" name="name" value="<?= esc($u['name']) ?>" placeholder="<?= $u['id'] ? '' : 'New user...' ?>" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">E-mail</label><input type="email" class="form-control form-control-sm" name="email" value="<?= esc($u['email']) ?>" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Phone</label><input class="form-control form-control-sm" name="phone" value="<?= esc($u['phone']) ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-0">Role</label><select class="form-select form-select-sm" name="role_id"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $u['role_id'] == $r['id'] ? 'selected' : '' ?>><?= esc($r['role_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-1"><label class="form-label small mb-0">Status</label><select class="form-select form-select-sm" name="status"><option <?= $u['status'] === 'active' ? 'selected' : '' ?>>active</option><option <?= $u['status'] === 'inactive' ? 'selected' : '' ?>>inactive</option></select></div>
    <div class="col-md-2"><label class="form-label small mb-0">Password</label><input type="password" class="form-control form-control-sm" name="password" placeholder="<?= $u['id'] ? 'unchanged' : 'required' ?>" <?= $u['id'] ? '' : 'required' ?>></div>
    <div class="col-md-1"><button class="btn btn-sm btn-primary w-100"><?= $u['id'] ? 'Save' : 'Add' ?></button></div>
</form>
<?php endforeach ?>
</div></div>
<?= $this->endSection() ?>

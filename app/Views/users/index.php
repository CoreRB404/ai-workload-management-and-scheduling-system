<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1>Users <span class="badge bg-primary ms-2"><?= isset($users) ? count($users) : 0 ?></span></h1>
        <div class="mt-2">
            <a href="<?= base_url('users') ?>" class="btn btn-sm btn-outline-secondary <?= empty($roleFilter) ? 'active' : '' ?>">All</a>
            <a href="<?= base_url('users') ?>?role=admin" class="btn btn-sm btn-outline-secondary <?= $roleFilter === 'admin' ? 'active' : '' ?>">Admin</a>
            <a href="<?= base_url('users') ?>?role=teacher" class="btn btn-sm btn-outline-secondary <?= $roleFilter === 'teacher' ? 'active' : '' ?>">Teachers</a>
            <a href="<?= base_url('users') ?>?role=dean" class="btn btn-sm btn-outline-secondary <?= $roleFilter === 'dean' ? 'active' : '' ?>">Dean</a>
            <a href="<?= base_url('users') ?>?role=program_chair" class="btn btn-sm btn-outline-secondary <?= $roleFilter === 'program_chair' ? 'active' : '' ?>">Program Chair</a>
        </div>
    </div>
    <div>
        <a href="<?= base_url('users/create') ?>" class="btn btn-primary">Create User</a>
        <form method="post" action="<?= base_url('users/seed-teachers') ?>" class="d-inline ms-2">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-success">Create Teacher Accounts</button>
        </form>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Teacher</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= esc($u['email']) ?></td>
                        <td><?= esc($u['role']) ?></td>
                        <td>
                            <?php if (!empty($u['teacher_id']) && isset($teacherMap[$u['teacher_id']])): ?>
                                <?= esc($teacherMap[$u['teacher_id']]) ?>
                            <?php elseif (!empty($u['teacher_id'])): ?>
                                <?= esc($u['teacher_id']) ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= base_url('users/edit/' . $u['id']) ?>" class="btn btn-sm btn-primary me-2">Edit</a>
                            <?php if ($u['id'] != session()->get('user_id')): ?>
                                <a href="<?= base_url('users/delete/' . $u['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">Delete</a>
                            <?php else: ?>
                                <span class="text-muted">(you)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

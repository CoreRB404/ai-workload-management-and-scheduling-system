<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-chalkboard-teacher"></i> Teachers <span class="badge bg-primary ms-2"><?= isset($teachers) ? count($teachers) : 0 ?></span></h1>
        <p class="text-muted">Manage teacher information</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('teachers/create') ?>" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Teacher
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= session()->getFlashdata('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Title</th>
                        <th>Max Hours/Week</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($teachers)): ?>
                        <?php foreach ($teachers as $teacher): ?>
                        <tr>
                            <td><?= $teacher['id'] ?></td>
                            <td><?= esc($teacher['employee_id']) ?></td>
                            <td><?= esc($teacher['first_name'] . ' ' . $teacher['last_name']) ?></td>
                            <td><?= esc($teacher['email']) ?></td>
                            <td><?= esc($teacher['department']) ?></td>
                            <td><?= $teacher['max_hours_per_week'] ?></td>
                            <td>
                                <?php if ($teacher['status'] == 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= base_url('teachers/edit/' . $teacher['id']) ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= base_url('teachers/delete/' . $teacher['id']) ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this teacher?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="<?= base_url('teachers/schedule/' . $teacher['id']) ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-calendar"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No teachers found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

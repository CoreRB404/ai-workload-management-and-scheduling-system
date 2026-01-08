<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-book"></i> Subjects <span class="badge bg-primary ms-2"><?= isset($subjects) ? count($subjects) : 0 ?></span></h1>
        <p class="text-muted">Manage subject information</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('subjects/create') ?>" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Subject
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
                        <th>Code</th>
                        <th>Name</th>
                        <th>Level</th>
                        <th>Units</th>
                        <th>Hours/Week</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($subjects)): ?>
                        <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td><?= $subject['id'] ?></td>
                            <td><code><?= esc($subject['subject_code']) ?></code></td>
                            <td><?= esc($subject['subject_name']) ?></td>
                            <td><?= esc($subject['level']) ?></td>
                            <td><?= $subject['units'] ?></td>
                            <td><?= $subject['hours_per_week'] ?></td>
                            <td>
                                <a href="<?= base_url('subjects/edit/' . $subject['id']) ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= base_url('subjects/delete/' . $subject['id']) ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this subject?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No subjects found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

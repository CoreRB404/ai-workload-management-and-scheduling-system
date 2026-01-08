<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-users"></i> Sections <span class="badge bg-primary ms-2"><?= isset($sections) ? count($sections) : 0 ?></span></h1>
        <p class="text-muted">Manage section information</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('sections/create') ?>" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Section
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
                        <th>Section Name</th>
                        <th>Level</th>
                        <th>Program</th>
                        <th>Student Count</th>
                        <th>Assigned Subjects</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($sections)): ?>
                        <?php foreach ($sections as $section): ?>
                        <tr>
                            <td><?= $section['id'] ?></td>
                            <td><strong><?= esc($section['section_name']) ?></strong></td>
                            <td><?= esc($section['level']) ?></td>
                            <td><?= esc($section['program']) ?></td>
                            <td><?= $section['student_count'] ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#assignModal<?= $section['id'] ?>">
                                    <i class="fas fa-book"></i> 
                                    <?= count($section['subjects']) ?> Subjects
                                </button>
                            </td>
                            <td>
                                <a href="<?= base_url('sections/edit/' . $section['id']) ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= base_url('sections/delete/' . $section['id']) ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this section?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No sections found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals for Assigning Subjects -->
<?php if (!empty($sections)): ?>
    <?php foreach ($sections as $section): ?>
        <div class="modal fade" id="assignModal<?= $section['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="<?= site_url('sections/assign/' . $section['id']) ?>">
                        <?= csrf_field() ?>
                        <div class="modal-header">
                            <h5 class="modal-title">Assign Subjects to <?= esc($section['section_name']) ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <?php if (empty($all_subjects)): ?>
                                <p class="text-muted">No subjects available. Please add subjects first.</p>
                            <?php else: ?>
                                <?php 
                                $assignedSubjectIds = array_column($section['subjects'], 'id');
                                foreach ($all_subjects as $subject): 
                                ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="subject_ids[]" 
                                               value="<?= $subject['id'] ?>" 
                                               id="subject<?= $section['id'] ?>_<?= $subject['id'] ?>"
                                               <?= in_array($subject['id'], $assignedSubjectIds) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="subject<?= $section['id'] ?>_<?= $subject['id'] ?>">
                                            <strong><?= esc($subject['subject_code']) ?></strong> - <?= esc($subject['subject_name']) ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Subjects
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->endSection() ?>

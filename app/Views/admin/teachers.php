<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="fas fa-chalkboard-teacher me-2 text-primary"></i>Teachers Management</h2>
        <a href="<?= base_url('admin/add-teacher') ?>" class="btn btn-gradient px-4 py-2 fw-bold"><i class="fas fa-plus me-2"></i>Add Teacher</a>
    </div>

    <div class="row g-4">
        <?php if (!empty($teachers)): ?>
            <?php foreach ($teachers as $teacher): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between position-relative">
                        <div class="d-flex align-items-center mb-3">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($teacher['name']) ?>&background=6c63ff&color=fff&size=64" class="avatar me-3" alt="Avatar">
                            <div>
                                <div class="fw-bold fs-5 text-dark mb-1"><?= esc($teacher['name']) ?></div>
                                <span class="badge bg-light text-dark mb-1"><i class="fas fa-envelope me-1"></i><?= esc($teacher['email']) ?></span>
                            </div>
                        </div>
                        <div class="mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary me-2"><i class="fas fa-book-open me-1"></i><?= esc($teacher['specialization']) ?></span>
                            <span class="badge bg-info bg-opacity-10 text-info"><i class="fas fa-clock me-1"></i><?= esc($teacher['max_hours_per_week']) ?> hrs/wk</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mt-auto">
                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2"><i class="fas fa-check-circle me-1"></i>Active</span>
                            <div>
                                <a href="<?= base_url('admin/edit-teacher/' . $teacher['teacher_id']) ?>" class="btn btn-sm btn-warning me-1"><i class="fas fa-edit"></i></a>
                                <a href="<?= base_url('admin/delete-teacher/' . $teacher['teacher_id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this teacher?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="glass-card p-4 text-center">
                    <i class="fas fa-user-times fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No teachers found.</h5>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
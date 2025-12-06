<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-book-reader"></i> Edit Subject</h2>
        <a href="<?= base_url('subjects') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="<?= base_url('subjects/update/' . $subject['id']) ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="subject_code" class="form-label">Subject Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subject_code" name="subject_code" 
                               value="<?= old('subject_code', $subject['subject_code']) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="subject_name" class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subject_name" name="subject_name" 
                               value="<?= old('subject_name', $subject['subject_name']) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="units" class="form-label">Units <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="units" name="units" 
                               value="<?= old('units', $subject['units']) ?>" required min="1" max="10">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="hours_per_week" class="form-label">Hours Per Week <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="hours_per_week" name="hours_per_week" 
                               value="<?= old('hours_per_week', $subject['hours_per_week']) ?>" required min="1" max="10">
                        <small class="text-muted">Number of 1-hour sessions per week</small>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="level" class="form-label">Level</label>
                        <input type="text" class="form-control" id="level" name="level" 
                               value="<?= old('level', $subject['level']) ?>" placeholder="e.g., 1st Year, 2nd Year">
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('subjects') ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Subject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users-cog"></i> Add New Section</h2>
        <a href="<?= base_url('sections') ?>" class="btn btn-secondary">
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
            <form action="<?= base_url('sections/store') ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="section_name" class="form-label">Section Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="section_name" name="section_name" 
                               value="<?= old('section_name') ?>" required placeholder="e.g., BSCS 1A, BSIT 2B">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="program" class="form-label">Program <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="program" name="program" 
                               value="<?= old('program') ?>" required placeholder="e.g., BSCS, BSIT, BSIS">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="level" class="form-label">Level <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="level" name="level" 
                               value="<?= old('level') ?>" required placeholder="e.g., 1st Year, 2nd Year">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                        <select class="form-select" id="semester" name="semester" required>
                            <option value="">Select Semester</option>
                            <option value="First Semester" <?= old('semester') == 'First Semester' ? 'selected' : '' ?>>First Semester</option>
                            <option value="Second Semester" <?= old('semester') == 'Second Semester' ? 'selected' : '' ?>>Second Semester</option>
                            <option value="Summer" <?= old('semester') == 'Summer' ? 'selected' : '' ?>>Summer</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="school_year" class="form-label">School Year <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="school_year" name="school_year" 
                               value="<?= old('school_year', '2024-2025') ?>" required placeholder="e.g., 2024-2025">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="student_count" class="form-label">Student Count</label>
                    <input type="number" class="form-control" id="student_count" name="student_count" 
                           value="<?= old('student_count', 30) ?>" min="1" max="100">
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('sections') ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Section
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

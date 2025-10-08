<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">
                        <i class="fas fa-edit me-2"></i>Edit Section
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($validation)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?= $validation->listErrors() ?>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?= session()->getFlashdata('error') ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="section_code" class="form-label">
                                        <i class="fas fa-code me-1"></i>Section Code
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="section_code" 
                                           name="section_code" 
                                           value="<?= esc($section['section_code']) ?>"
                                           placeholder="e.g., 1BSIT-A"
                                           required>
                                    <div class="form-text">Enter the complete section code (Year + Course + Section)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="year_level" class="form-label">
                                        <i class="fas fa-layer-group me-1"></i>Year Level
                                    </label>
                                    <select class="form-control" id="year_level" name="year_level" required>
                                        <option value="">Select Year Level</option>
                                        <option value="1" <?= $section['year_level'] == 1 ? 'selected' : '' ?>>1st Year</option>
                                        <option value="2" <?= $section['year_level'] == 2 ? 'selected' : '' ?>>2nd Year</option>
                                        <option value="3" <?= $section['year_level'] == 3 ? 'selected' : '' ?>>3rd Year</option>
                                        <option value="4" <?= $section['year_level'] == 4 ? 'selected' : '' ?>>4th Year</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="course" class="form-label">
                                        <i class="fas fa-book me-1"></i>Course
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="course" 
                                           name="course" 
                                           value="<?= esc($section['course']) ?>"
                                           placeholder="e.g., BSIT, BSCS"
                                           required>
                                    <div class="form-text">Course abbreviation (e.g., BSIT, BSCS, BSIS)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="section_letter" class="form-label">
                                        <i class="fas fa-users me-1"></i>Section Letter
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="section_letter" 
                                           name="section_letter" 
                                           value="<?= esc($section['section_letter']) ?>"
                                           placeholder="e.g., A, B, C"
                                           maxlength="5"
                                           required>
                                    <div class="form-text">Section identifier (A, B, C, etc.)</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="student_count" class="form-label">
                                        <i class="fas fa-user-friends me-1"></i>Student Count
                                    </label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="student_count" 
                                           name="student_count" 
                                           value="<?= esc($section['student_count']) ?>"
                                           placeholder="e.g., 35"
                                           min="1"
                                           max="100"
                                           required>
                                    <div class="form-text">Number of students in this section</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">
                                        <i class="fas fa-toggle-on me-1"></i>Status
                                    </label>
                                    <select class="form-control" id="status" name="status">
                                        <option value="active" <?= $section['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $section['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="<?= base_url('admin/sections') ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Sections
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save me-2"></i>Update Section
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-generate section code
document.addEventListener('DOMContentLoaded', function() {
    const yearLevel = document.getElementById('year_level');
    const course = document.getElementById('course');
    const sectionLetter = document.getElementById('section_letter');
    const sectionCode = document.getElementById('section_code');

    function generateSectionCode() {
        const year = yearLevel.value;
        const courseVal = course.value.toUpperCase();
        const section = sectionLetter.value.toUpperCase();
        
        if (year && courseVal && section) {
            sectionCode.value = year + courseVal + '-' + section;
        }
    }

    yearLevel.addEventListener('change', generateSectionCode);
    course.addEventListener('input', generateSectionCode);
    sectionLetter.addEventListener('input', generateSectionCode);
});
</script>

<?= $this->endSection() ?>
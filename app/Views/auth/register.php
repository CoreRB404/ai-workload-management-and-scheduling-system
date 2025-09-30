<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <div class="row justify-content-center min-vh-100 align-items-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h3 class="fw-bold text-primary">
                            <i class="fas fa-user-plus me-2"></i>
                            Create Account
                        </h3>
                        <p class="text-muted">Join the AI Workload Management System</p>
                    </div>

                    <?= form_open('/auth/register') ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?= old('name') ?>" required>
                                    <?php if (isset($validation) && $validation->hasError('name')): ?>
                                        <div class="text-danger small mt-1"><?= $validation->getError('name') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= old('email') ?>" required>
                                    <?php if (isset($validation) && $validation->hasError('email')): ?>
                                        <div class="text-danger small mt-1"><?= $validation->getError('email') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <?php if (isset($validation) && $validation->hasError('password')): ?>
                                        <div class="text-danger small mt-1"><?= $validation->getError('password') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <?php if (isset($validation) && $validation->hasError('confirm_password')): ?>
                                        <div class="text-danger small mt-1"><?= $validation->getError('confirm_password') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required onchange="toggleTeacherFields()">
                                <option value="">Select Role</option>
                                <option value="admin" <?= (old('role') == 'admin') ? 'selected' : '' ?>>Administrator</option>
                                <option value="teacher" <?= (old('role') == 'teacher') ? 'selected' : '' ?>>Teacher</option>
                                <option value="staff" <?= (old('role') == 'staff') ? 'selected' : '' ?>>Staff</option>
                            </select>
                            <?php if (isset($validation) && $validation->hasError('role')): ?>
                                <div class="text-danger small mt-1"><?= $validation->getError('role') ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Teacher-specific fields -->
                        <div id="teacherFields" style="display: none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="specialization" class="form-label">Specialization</label>
                                        <input type="text" class="form-control" id="specialization" name="specialization" 
                                               value="<?= old('specialization') ?>" placeholder="e.g., Mathematics, Physics">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="max_hours_per_week" class="form-label">Max Hours/Week</label>
                                        <input type="number" class="form-control" id="max_hours_per_week" name="max_hours_per_week" 
                                               value="<?= old('max_hours_per_week') ?: 20 ?>" min="1" max="40">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="availability" class="form-label">Availability</label>
                                <textarea class="form-control" id="availability" name="availability" rows="3" 
                                          placeholder="e.g., Monday AM, Tuesday PM, Wednesday Full Day"><?= old('availability') ?></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-user-plus me-2"></i>
                            Create Account
                        </button>
                    <?= form_close() ?>

                    <div class="text-center">
                        <p class="text-muted">Already have an account? 
                            <a href="/auth/login" class="text-primary">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleTeacherFields() {
    const role = document.getElementById('role').value;
    const teacherFields = document.getElementById('teacherFields');
    
    if (role === 'teacher') {
        teacherFields.style.display = 'block';
    } else {
        teacherFields.style.display = 'none';
    }
}

// Show teacher fields if role is already selected (for form validation errors)
document.addEventListener('DOMContentLoaded', function() {
    toggleTeacherFields();
});
</script>
<?= $this->endSection() ?>
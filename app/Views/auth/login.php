<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <div class="row justify-content-center min-vh-100 align-items-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h3 class="fw-bold text-primary">
                            <i class="fas fa-brain me-2"></i>
                            AI Workload Management
                        </h3>
                        <p class="text-muted">Sign in to your account</p>
                    </div>

                    <?= form_open('/auth/login') ?>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= old('email') ?>" required>
                            </div>
                            <?php if (isset($validation) && $validation->hasError('email')): ?>
                                <div class="text-danger small mt-1"><?= $validation->getError('email') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <?php if (isset($validation) && $validation->hasError('password')): ?>
                                <div class="text-danger small mt-1"><?= $validation->getError('password') ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-sign-in-alt me-2"></i>
                            Sign In
                        </button>
                    <?= form_close() ?>

                    <div class="text-center">
                        <p class="text-muted">Don't have an account? 
                            <a href="/auth/register" class="text-primary">Sign up</a>
                        </p>
                    </div>

                    <!-- Demo Accounts -->
                    <div class="mt-4 pt-3 border-top">
                        <p class="text-center text-muted small mb-2">Demo Accounts:</p>
                        <div class="row text-center">
                            <div class="col-4">
                                <small class="text-muted">Admin</small><br>
                                <small><strong>admin@example.com</strong></small>
                            </div>
                            <div class="col-4">
                                <small class="text-muted">Teacher</small><br>
                                <small><strong>jdoe@example.com</strong></small>
                            </div>
                            <div class="col-4">
                                <small class="text-muted">Staff</small><br>
                                <small><strong>jsmith@example.com</strong></small>
                            </div>
                        </div>
                        <p class="text-center text-muted small mt-1">Password: <strong>password123</strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
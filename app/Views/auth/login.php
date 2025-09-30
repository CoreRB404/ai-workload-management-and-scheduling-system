
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<style>
    body {
        background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
    }
    .glass-card {
        background: rgba(255,255,255,0.85);
        border-radius: 1.25rem;
        box-shadow: 0 4px 24px rgba(99,102,241,0.07);
        border: 1px solid #e0e7ff;
        transition: box-shadow 0.2s;
    }
    .glass-card:hover {
        box-shadow: 0 8px 32px rgba(99,102,241,0.13);
    }
    .login-logo {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: linear-gradient(90deg, #6366f1 60%, #38bdf8 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem auto;
        box-shadow: 0 2px 8px rgba(99,102,241,0.13);
        color: #fff;
        font-size: 2.5rem;
    }
    .divider {
        border-top: 1px solid #e0e7ff;
        margin: 2rem 0 1.5rem 0;
    }
</style>
<div class="container">
    <div class="row justify-content-center min-vh-100 align-items-center">
        <div class="col-md-6 col-lg-4">
            <div class="glass-card p-5">
                <!-- Logo & Title -->
                <div class="login-logo mb-3">
                    <i class="fas fa-brain"></i>
                </div>
                <div class="text-center mb-4">
                    <h3 class="fw-bold mb-1" style="letter-spacing: -1px; color: #6366f1;">AI Workload Management</h3>
                    <div class="fs-6 fw-light text-muted">Sign in to your account</div>
                </div>
                <!-- Login Form -->
                <?= form_open('/auth/login') ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" required>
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
                <!-- Register Link -->
                <div class="text-center mb-3">
                    <p class="text-muted mb-0">Don't have an account? <a href="/auth/register" class="text-primary">Sign up</a></p>
                </div>
                <!-- Divider -->
                <div class="divider"></div>
                <!-- Demo Accounts Section -->
               <!-- <div class="mb-2">
                    <p class="text-center text-muted small mb-2">Demo Accounts:</p>
                    <div class="row text-center">
                        <div class="col-6">
                            <small class="text-muted">Admin</small><br>
                            <small><strong>admin@example.com</strong></small>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Teacher</small><br>
                            <small><strong>jdoe@example.com</strong></small>
                        </div>
                    </div>
                    <p class="text-center text-muted small mt-1 mb-0">Password: <strong>password123</strong></p>
                </div>-->
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->extend('layout_auth') ?>

<?= $this->section('content') ?>
<style>
    .auth-bg {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        /* background intentionally left transparent to avoid doubling
           the page gradient (layout_auth already provides the body gradient) */
        background: transparent;
        padding: 60px 16px;
    }
    .auth-card {
        width: 100%;
        max-width: 520px;
        border-radius: 16px;
        overflow: visible;
        /* wrapper only - keep transparent so only inner .card renders the white box */
        background: transparent;
        box-shadow: none;
    }
    .auth-card .card {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 6px 18px rgba(16,24,40,0.06);
        overflow: hidden;
    }
    .auth-card .card-body { padding: 36px; }
    .auth-logo { display:flex;flex-direction:column;align-items:center;gap:.15rem;margin-bottom:6px }
    /* main title */
    .auth-title { margin:0 }
        /* bluish badge to wrap logo text (moderate size) */
        .auth-badge { display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg,#2b6ef6 0%,#06b6d4 100%); color:#fff; font-weight:900; font-size:36px; padding:10px 22px; border-radius:10px; box-shadow:0 8px 28px rgba(45,106,255,0.18); line-height:1; letter-spacing:-0.3px }
        .auth-sparkle { font-size:18px; opacity:.95 }
        /* responsive: reduce badge size on small screens */
        @media (max-width:800px) {
            .auth-badge { font-size:30px; padding:8px 18px }
            .auth-sparkle { font-size:16px }
        }
        @media (max-width:420px) {
            .auth-badge { font-size:22px; padding:6px 12px }
            .auth-sparkle { font-size:12px }
        }
    .auth-sub { color:#4b5563;margin-bottom:18px }
    .input-with-icon { position:relative; overflow:visible }
    /* Icons removed — restore normal left padding so inputs look clean */
    .input-with-icon input { padding-left:12px; min-height:48px; border-radius:10px; }
    /* hide decorative input icons entirely */
    .input-icon { display:none }
    .btn-gradient { background:linear-gradient(90deg,#1066ff 0%,#00bcd4 100%); border:none; color:#fff; padding:12px 18px; border-radius:10px; box-shadow: 0 8px 18px rgba(16,102,255,0.18); }
    .divider { display:flex;align-items:center;gap:.75rem;margin:20px 0;color:#94a3b8 }
    .divider:before, .divider:after { content:'';flex:1;height:1px;background:#e6eefb }
    .social-btn { border-radius:10px;padding:10px 14px;border:1px solid #e6eefb;background:#fff;display:flex;align-items:center;gap:.6rem }
    .small-link { color:#2563eb;font-weight:600 }
    .auth-footer { margin-top:18px;color:#94a3b8 }
</style>

<div class="auth-bg">
    <div class="auth-card">
        <div class="card">
            <div class="card-body">
                <div class="text-center">
                <div class="auth-logo">
                    <div class="auth-title"><span class="auth-badge">AI Scheduler <span class="auth-sparkle">✨</span></span></div>
                </div>
                <div class="auth-sub">Please sign in to continue.</div>
            </div>

            <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= esc($error) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('info')): ?>
                    <div class="alert alert-info"><?= esc(session()->getFlashdata('info')) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('auth/login') ?>" class="needs-validation" novalidate autocomplete="off">
                <?= csrf_field() ?>

                <!-- Hidden dummy inputs to capture browser autofill; keeps visible inputs empty -->
                <input type="text" name="fakeusernameremembered" autocomplete="username" tabindex="-1" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" />
                <input type="password" name="fakepasswordremembered" autocomplete="current-password" tabindex="-1" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" />

                <div class="mb-3 input-with-icon">
                    <label class="form-label small text-uppercase">Email Address</label>
                    <div class="input-icon">
                        <!-- mail icon -->
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 8.5L12 13.5L21 8.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <input type="email" name="email" class="form-control form-control-lg" required placeholder="" autocomplete="off">
                    <div class="invalid-feedback">Please enter a valid email.</div>
                </div>

                <div class="mb-3 input-with-icon">
                    <label class="form-label small text-uppercase">Password</label>
                    <div class="input-icon">
                        <!-- lock icon -->
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="11" width="18" height="10" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M7 11V8a5 5 0 0110 0v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <input type="password" name="password" class="form-control form-control-lg" required placeholder="" autocomplete="new-password">
                    <div class="invalid-feedback">Please enter your password.</div>
                </div>

                

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-gradient btn-lg">Sign In</button>
                </div>
            </form>

            

            

            <div class="text-center auth-footer">Powered by AI Scheduler</div>
            </div>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
// Bootstrap client-side validation
(function () {
  'use strict'
  var forms = document.querySelectorAll('.needs-validation')
  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add('was-validated')
    }, false)
  })
})()
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>

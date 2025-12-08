<?= $this->extend('layout_landing') ?>

<?= $this->section('content') ?>

<main class="landing-hero">
    <div class="hero-inner">
        <div class="hero-copy">
            <div style="margin-bottom:10px"><span class="logo-badge">AI Scheduler <span style="font-size:16px;opacity:.95;">✨</span></span></div>
            <h1>Smart scheduling — made simple</h1>
            <p class="lead">Let AI help you create and manage timetables faster. Try the demo or sign in to your account.</p>

            <div style="display:flex;gap:12px;align-items:center">
                <a class="btn-cta" href="<?= site_url('auth/login') ?>">Login</a>
                <a class="btn-secondary" href="#">Learn more</a>
            </div>
        </div>

        <div class="hero-visual">
            <div class="visual-card" aria-hidden="true">
                <!-- Improved decorative SVG illustration (abstract timetable + shapes) -->
                <svg width="440" height="320" viewBox="0 0 440 320" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
                    <defs>
                        <linearGradient id="g1" x1="0" x2="1"><stop offset="0" stop-color="#e6f4ff"/><stop offset="1" stop-color="#ffffff"/></linearGradient>
                        <linearGradient id="g2" x1="0" x2="1"><stop offset="0" stop-color="#dbeafe"/><stop offset="1" stop-color="#fff"/></linearGradient>
                    </defs>
                    <rect x="0" y="0" width="440" height="320" rx="18" fill="url(#g1)" />
                    <g transform="translate(32,28)">
                        <rect x="0" y="0" width="376" height="28" rx="8" fill="#1066ff" opacity="0.95"/>
                        <rect x="0" y="46" width="200" height="18" rx="8" fill="#fff"/>
                        <rect x="0" y="74" width="300" height="14" rx="8" fill="#fff"/>
                        <rect x="0" y="102" width="140" height="58" rx="10" fill="#06b6d4"/>
                        <circle cx="320" cy="160" r="36" fill="#fff" opacity="0.9" />
                        <rect x="60" y="170" width="240" height="12" rx="6" fill="#e6f4ff"/>
                        <rect x="60" y="192" width="180" height="12" rx="6" fill="#e6f4ff"/>
                    </g>
                </svg>
            </div>
        </div>
    
        <!-- Login modal (accessible) -->
        <div id="loginModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
            <div class="modal-panel fade-up" role="document">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                    <h3 id="loginTitle" style="margin:0;font-size:18px">Sign In</h3>
                    <button aria-label="Close login" id="closeModalBtn" style="background:none;border:none;font-size:20px;cursor:pointer">&times;</button>
                </div>
                <form id="modal-login-form" method="post" action="<?= site_url('auth/login') ?>" class="needs-validation" novalidate autocomplete="off">
                    <?= csrf_field() ?>
                    <div style="margin-bottom:12px">
                        <label class="form-label small text-uppercase">Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="you@example.com" autocomplete="off">
                    </div>
                    <div style="margin-bottom:12px">
                        <label class="form-label small text-uppercase">Password</label>
                        <input type="password" name="password" class="form-control" required placeholder="••••••••" autocomplete="new-password">
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:8px">
                        <button type="button" id="modalCancel" class="btn btn-secondary">Cancel</button>
                        <button type="submit" class="btn btn-cta">Sign In</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Modal logic: open/close, focus trap
var loginModal = document.getElementById('loginModal');
var modalPanel = loginModal && loginModal.querySelector('.modal-panel');
function openLoginModal(){
    loginModal.classList.add('show');
    modalPanel.classList.add('show');
    // save last focused
    window._lastFocus = document.activeElement;
    // focus first input
    var fi = loginModal.querySelector('input[name="email"]'); if(fi) fi.focus();
    document.body.style.overflow = 'hidden';
}
function closeLoginModal(){
    loginModal.classList.remove('show');
    modalPanel.classList.remove('show');
    document.body.style.overflow = '';
    if(window._lastFocus) window._lastFocus.focus();
}
document.getElementById('landing').querySelector('.btn-cta')?.addEventListener('click', function(e){ e.preventDefault(); openLoginModal(); });
// also wire public nav login button
document.querySelectorAll('.public-nav .btn-cta').forEach(function(btn){ btn.addEventListener('click', function(e){ e.preventDefault(); openLoginModal(); }); });
document.getElementById('closeModalBtn').addEventListener('click', closeLoginModal);
document.getElementById('modalCancel').addEventListener('click', closeLoginModal);
// close on overlay click
loginModal.addEventListener('click', function(e){ if(e.target===loginModal) closeLoginModal(); });
// close on ESC
document.addEventListener('keydown', function(e){ if(e.key==='Escape' && loginModal.classList.contains('show')) closeLoginModal(); });

// Basic client-side validation for modal form
(function(){
    var form = document.getElementById('modal-login-form');
    if(!form) return;
    form.addEventListener('submit', function(ev){ if(!form.checkValidity()){ ev.preventDefault(); ev.stopPropagation(); form.classList.add('was-validated'); } });
})();
</script>
<?= $this->endSection() ?>

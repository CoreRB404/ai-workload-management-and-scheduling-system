<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'AI Scheduler') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="description" content="AI Scheduler — Smart timetable creation and management powered by AI.">
    <meta property="og:title" content="AI Scheduler">
    <meta property="og:description" content="Smart scheduling — made simple with AI.">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <style>
        :root{--bg1:#e6f4ff;--bg2:#e8fbff;--accent1:#1066ff;--accent2:#00bcd4}
        html,body{height:100%;}
        body{margin:0;font-family:Inter,system-ui,-apple-system,'Segoe UI',Roboto,Helvetica,Arial;color:#071029;background:linear-gradient(180deg,var(--bg1) 0%,var(--bg2) 100%);}
        .landing-hero{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:60px 20px}
        .hero-inner{max-width:1200px;width:100%;display:grid;grid-template-columns:1fr 520px;gap:48px;align-items:center}
        /* Public nav */
        .public-nav{position:fixed;top:0;left:0;right:0;height:64px;display:flex;align-items:center;z-index:1200;padding:0 24px;background:transparent}
        .public-nav .nav-inner{max-width:1200px;margin:0 auto;width:100%;display:flex;align-items:center;justify-content:space-between}
        .public-nav a{color:#061226;text-decoration:none;font-weight:600}
        .public-nav .links a{margin-left:18px;color:#475569;font-weight:600}
        /* modal styles */
        .modal-overlay{position:fixed;inset:0;background:rgba(2,6,23,0.5);display:flex;align-items:center;justify-content:center;z-index:1300;opacity:0;visibility:hidden;transition:opacity .25s ease,visibility .25s}
        .modal-overlay.show{opacity:1;visibility:visible}
        .modal-panel{background:#fff;border-radius:12px;max-width:520px;width:100%;box-shadow:0 20px 60px rgba(2,6,23,0.12);padding:22px}
        .fade-up{transform:translateY(8px);opacity:0;transition:all .36s cubic-bezier(.2,.8,.2,1)}
        .fade-up.show{transform:none;opacity:1}
        .hero-copy h1{font-size:48px;margin:0 0 16px;line-height:1.05;font-weight:800;color:#061226}
        .hero-copy p{color:#475569;font-size:18px;margin-bottom:28px}
        .btn-cta{background:linear-gradient(90deg,var(--accent1) 0%,var(--accent2) 100%);color:#fff;border:none;padding:12px 22px;border-radius:10px;box-shadow:0 12px 30px rgba(16,102,255,0.12)}
        .btn-secondary{background:#fff;border:1px solid #e6eefb;color:#0f172a;padding:10px 18px;border-radius:10px}
        .hero-visual{display:flex;align-items:center;justify-content:center}
        .visual-card{width:100%;height:360px;border-radius:18px;background:linear-gradient(135deg,#f8fbff 0%,#ffffff 100%);box-shadow:0 20px 60px rgba(2,6,23,0.06);display:flex;align-items:center;justify-content:center}
        .logo-badge{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#2b6ef6 0%,#06b6d4 100%);color:#fff;font-weight:800;padding:10px 18px;border-radius:10px;font-size:20px}
        @media (max-width:992px){.hero-inner{grid-template-columns:1fr}.visual-card{height:280px}.hero-copy h1{font-size:34px}}
    </style>
</head>
<body>
    <header class="public-nav" role="banner" aria-label="Main site navigation">
        <div class="nav-inner">
            <a href="<?= site_url('/') ?>" style="display:inline-flex;align-items:center;gap:10px;font-size:18px;color:#061226;"><span style="display:inline-block;width:36px;height:36px;border-radius:8px;background:linear-gradient(135deg,#2b6ef6 0%,#06b6d4 100%);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800">AI</span><span style="font-weight:800">AI Scheduler</span></a>
            <nav class="links" aria-label="Primary">
                <a class="btn-cta" href="<?= site_url('auth/login') ?>" style="margin-left:12px;">Login</a>
            </nav>
        </div>
    </header>

    <?= $this->renderSection('content') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

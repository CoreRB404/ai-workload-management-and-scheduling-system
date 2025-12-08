<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'AI Scheduler - Login') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(180deg,#e6f4ff 0%,#e8fbff 60%); font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial; color: #0f172a; min-height:100vh; }
        .auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .auth-card { width: 100%; max-width: 720px; }
        .card { border: 0; border-radius:12px; box-shadow:0 6px 20px rgba(15,23,42,0.06); }
        .card-body { padding: 2rem; }

        /* Minimal, professional controls */
        .auth-card .form-control { min-height:46px; border-radius:8px; box-shadow:none; }
        .auth-card .form-label { font-size:12px; letter-spacing:.04em; color:#4b5563; }
        .auth-card .btn-primary { border-radius:8px; padding: .62rem 1rem; background: #0b63ff; border-color: #0b63ff; }
        .auth-card .btn-primary:active { background:#0953d6; }
        .auth-footer { margin-top:1.5rem; font-size:12px; color:#9aa6b6; }
    </style>
</head>
<body>
    <div class="container auth-wrapper">
        <div class="auth-card">
            <?= $this->renderSection('content') ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

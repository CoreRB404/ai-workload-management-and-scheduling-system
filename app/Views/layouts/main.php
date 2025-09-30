<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'AI Workload Management System' ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        body {
            background: linear-gradient(120deg, #f8fafc 0%, #e0e7ff 100%);
            min-height: 100vh;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 2px 0 24px 0 rgba(102,126,234,0.08);
            border-radius: 2rem 0 0 2rem;
        }
        .navbar-brand {
            font-weight: bold;
            letter-spacing: 1px;
        }
        .glass-card, .card, .table {
            background: rgba(255,255,255,0.85) !important;
            box-shadow: 0 8px 32px 0 rgba(31,38,135,0.10);
            border-radius: 1.25rem !important;
            border: 1px solid rgba(255,255,255,0.18) !important;
        }
        .stat-card, .stat-card-blue, .stat-card-green, .stat-card-orange {
            border-radius: 1.25rem;
            box-shadow: 0 4px 24px 0 rgba(31,38,135,0.10);
            border: none;
        }
        .stat-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        .stat-card-blue {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        .stat-card-green {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        .stat-card-orange {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: #333;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.85) !important;
            font-weight: 500;
            font-size: 1.08rem;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
            transition: all 0.2s cubic-bezier(.4,0,.2,1);
        }
        .nav-link:hover, .nav-link.active {
            color: #fff !important;
            background: rgba(255,255,255,0.18);
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px 0 rgba(102,126,234,0.10);
        }
        .btn-primary, .btn-success, .btn-warning, .btn-danger {
            border-radius: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px 0 rgba(102,126,234,0.10);
            transition: background 0.2s, color 0.2s, box-shadow 0.2s;
        }
        .btn-primary:hover {
            background: #5a67d8;
            color: #fff;
        }
        .btn-success:hover {
            background: #38b2ac;
            color: #fff;
        }
        .btn-warning:hover {
            background: #f6ad55;
            color: #fff;
        }
        .btn-danger:hover {
            background: #e53e3e;
            color: #fff;
        }
        h1, h2, h3, h4, h5 {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 2px 8px 0 rgba(102,126,234,0.10);
        }
        .fade-in {
            animation: fadeIn 0.7s cubic-bezier(.4,0,.2,1);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: none; }
        }
    </style>
</head>
<body class="bg-light">
    
    <?php if (isset($showSidebar) && $showSidebar): ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3">
                <div class="text-center mb-4">
                    <h4 class="text-white">
                        <i class="fas fa-brain me-2"></i>
                        AI Workload
                    </h4>
                    <p class="text-white-50 small">Management System</p>
                </div>
                
                <div class="text-center mb-4">
                    <div class="text-white">
                        <i class="fas fa-user-circle fa-2x mb-2"></i>
                        <p class="mb-0"><?= session()->get('name') ?></p>
                        <small class="text-white-50"><?= ucfirst(session()->get('role')) ?></small>
                    </div>
                </div>

                <ul class="nav nav-pills flex-column">
                    <?= $this->include('layouts/sidebar_' . session()->get('role')) ?>
                    
                    <li class="nav-item mt-3">
                        <a class="nav-link text-white" href="<?= base_url('auth/logout') ?>">
                            <i class="fas fa-sign-out-alt me-2"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><?= $title ?? 'Dashboard' ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-calendar me-1"></i>
                                <?= date('M d, Y') ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Flash Messages -->
                <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= session()->getFlashdata('success') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?= session()->getFlashdata('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('info')): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <?= session()->getFlashdata('info') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Page Content -->
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>
    <?php else: ?>
    <!-- No sidebar layout -->
    <div class="container-fluid">
        <!-- Flash Messages -->
        <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Page Content -->
        <?= $this->renderSection('content') ?>
    </div>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js for analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom JS -->
    <?= $this->renderSection('scripts') ?>
</body>
</html>
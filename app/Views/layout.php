<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'AI Schedule Management') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #06b6d4;
            --success-color: #10b981;
            --danger-color: #ef4444;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 0;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: white;
        }
        .sidebar .nav-link i {
            width: 25px;
            margin-right: 10px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }
        .ai-badge {
            background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .content-wrapper {
            padding: 30px;
        }
        .chatbot-float {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        .chatbot-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.4);
            font-size: 24px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .chatbot-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.6);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar">
                <div class="p-3">
                    <h3 class="navbar-brand mb-4">
                        <i class="fas fa-brain"></i> AI Scheduler
                    </h3>
                    <nav class="nav flex-column">
                        <?php $role = session()->get('user_role') ?? null; ?>

                        <?php if ($role !== 'teacher'): ?>
                        <a class="nav-link <?= uri_string() == 'dashboard' ? 'active' : '' ?>" href="<?= base_url('dashboard') ?>">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                        <?php else: ?>
                        <a class="nav-link <?= uri_string() == 'schedules/calendar' ? 'active' : '' ?>" href="<?= base_url('schedules/calendar') ?>">
                            <i class="fas fa-table"></i> Calendar of Schedules
                        </a>
                        <?php endif; ?>

                        <a class="nav-link <?= uri_string() == 'chatbot' ? 'active' : '' ?>" href="<?= base_url('chatbot') ?>">
                            <i class="fas fa-robot"></i> AI Assistant
                        </a>

                        <?php if ($role === 'admin'): ?>
                            <a class="nav-link <?= uri_string() == 'schedules' ? 'active' : '' ?>" href="<?= base_url('schedules') ?>">
                                <i class="fas fa-calendar-alt"></i> Active Schedules
                            </a>
                            <a class="nav-link <?= strpos(uri_string(), 'drafts') !== false ? 'active' : '' ?>" href="<?= base_url('dashboard/drafts') ?>">
                                <i class="fas fa-file-alt"></i> Draft Schedules
                                <span class="ai-badge ms-2">AI</span>
                            </a>
                            <a class="nav-link <?= uri_string() == 'schedules/calendar' ? 'active' : '' ?>" href="<?= base_url('schedules/calendar') ?>">
                                <i class="fas fa-table"></i> Calendar View
                            </a>
                            <hr class="text-white-50">
                            <a class="nav-link <?= strpos(uri_string(), 'teachers') !== false ? 'active' : '' ?>" href="<?= base_url('teachers') ?>">
                                <i class="fas fa-chalkboard-teacher"></i> Teachers
                            </a>
                            <a class="nav-link <?= strpos(uri_string(), 'users') !== false ? 'active' : '' ?>" href="<?= base_url('users') ?>">
                                <i class="fas fa-users-cog"></i> Users
                            </a>
                            <a class="nav-link <?= strpos(uri_string(), 'subjects') !== false ? 'active' : '' ?>" href="<?= base_url('subjects') ?>">
                                <i class="fas fa-book"></i> Subjects
                            </a>
                            <a class="nav-link <?= strpos(uri_string(), 'rooms') !== false ? 'active' : '' ?>" href="<?= base_url('rooms') ?>">
                                <i class="fas fa-door-open"></i> Rooms
                            </a>
                            <a class="nav-link <?= strpos(uri_string(), 'sections') !== false ? 'active' : '' ?>" href="<?= base_url('sections') ?>">
                                <i class="fas fa-users"></i> Sections
                            </a>
                            <hr class="text-white-50">
                            <a class="nav-link" href="<?= base_url('dashboard/generate') ?>">
                                <i class="fas fa-robot"></i> Generate AI Schedule
                            </a>

                        <?php elseif ($role === 'dean'): ?>
                            <a class="nav-link <?= uri_string() == 'schedules' ? 'active' : '' ?>" href="<?= base_url('schedules') ?>">
                                <i class="fas fa-calendar-alt"></i> Active Schedules
                            </a>
                            <a class="nav-link <?= uri_string() == 'schedules/calendar' ? 'active' : '' ?>" href="<?= base_url('schedules/calendar') ?>">
                                <i class="fas fa-table"></i> Calendar View
                            </a>
                            <hr class="text-white-50">
                            <!-- Dean has view-only access: no CRUD links shown -->

                        <?php elseif ($role === 'program_chair'): ?>
                            <a class="nav-link <?= uri_string() == 'schedules' ? 'active' : '' ?>" href="<?= base_url('schedules') ?>">
                                <i class="fas fa-calendar-alt"></i> Active Schedules
                            </a>
                            <a class="nav-link <?= uri_string() == 'schedules/calendar' ? 'active' : '' ?>" href="<?= base_url('schedules/calendar') ?>">
                                <i class="fas fa-table"></i> Calendar View
                            </a>
                            <hr class="text-white-50">
                            <!-- Program Chair has limited management: no Subjects/Sections CRUD in sidebar -->

                        <?php elseif ($role === 'teacher'): ?>
                            <?php if (session()->get('teacher_id')): ?>
                                <a class="nav-link" href="<?= base_url('teachers/schedule/' . session()->get('teacher_id')) ?>">
                                    <i class="fas fa-calendar-check"></i> My Schedule
                                </a>
                                <a class="nav-link" href="<?= base_url('schedules/request') ?>">
                                    <i class="fas fa-envelope-open-text"></i> Request Schedule
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <!-- Default (visitor) limited nav -->
                            <?php if (session()->get('teacher_id')): ?>
                                <a class="nav-link" href="<?= base_url('teachers/schedule/' . session()->get('teacher_id')) ?>">
                                    <i class="fas fa-calendar-check"></i> My Schedule
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <div class="content-wrapper">
                    <div class="d-flex justify-content-end mb-3">
                        <?php if (session()->get('user_id')): ?>
                        <a href="<?= base_url('auth/logout') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                        <?php endif; ?>
                    </div>
                    <!-- Alerts -->
                    <?php if (session()->has('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?= session('success') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->has('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> <?= session('error') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->has('errors')): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i>
                            <ul class="mb-0">
                                <?php foreach (session('errors') as $error): ?>
                                    <li><?= esc($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Page Content -->
                    <?= $this->renderSection('content') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Assistant button removed -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

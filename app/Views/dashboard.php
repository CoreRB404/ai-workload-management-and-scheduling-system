<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        <p class="text-muted">AI-Powered Schedule Management System</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('dashboard/generate') ?>" class="btn btn-primary">
            <i class="fas fa-robot"></i> Generate AI Schedule
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-chalkboard-teacher fa-3x mb-3"></i>
                <h3><?= $total_teachers ?></h3>
                <p class="mb-0">Active Teachers</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-book fa-3x mb-3"></i>
                <h3><?= $total_subjects ?></h3>
                <p class="mb-0">Subjects</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-door-open fa-3x mb-3"></i>
                <h3><?= $total_rooms ?></h3>
                <p class="mb-0">Available Rooms</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-users fa-3x mb-3"></i>
                <h3><?= $total_sections ?></h3>
                <p class="mb-0">Sections</p>
            </div>
        </div>
    </div>
</div>

<!-- AI Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-calendar-check text-success"></i> Active Schedules
                </h5>
                <h2 class="mb-0"><?= $active_schedules ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-brain text-primary"></i> AI Generated Schedules
                </h5>
                <h2 class="mb-0">
                    <?= $ai_generated_schedules ?>
                    <span class="ai-badge ms-2">AI POWERED</span>
                </h2>
            </div>
        </div>
    </div>
</div>

    <!-- Program Chair Approval Marker (read from writable/approvals.json) -->
    <?php
        $approvalsFile = WRITEPATH . 'approvals.json';
        $approvals = [];
        if (is_file($approvalsFile)) {
            $contents = @file_get_contents($approvalsFile);
            $approvals = json_decode($contents, true) ?? [];
        }
    ?>
    <?php if (!empty($approvals)): ?>
    <div class="row g-4 mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-check-circle text-success"></i> Program Chair Approvals</h5>
                    <div class="list-group">
                        <?php foreach ($approvals as $key => $rec): ?>
                            <div class="list-group-item">
                                <strong><?= esc($rec['semester'] ?? $key) ?> — <?= esc($rec['school_year'] ?? '') ?></strong>
                                <div class="text-muted small">Approved by: <?= esc($rec['approved_by'] ?? 'unknown') ?> (<?= esc($rec['approved_by_role'] ?? '') ?>) on <?= esc(date('M j, Y g:i A', strtotime($rec['approved_at'] ?? date('c')))) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

<!-- Quick Actions -->
<div class="row g-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="<?= base_url('teachers/create') ?>" class="btn btn-outline-primary w-100">
                            <i class="fas fa-user-plus"></i><br>Add Teacher
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?= base_url('subjects/create') ?>" class="btn btn-outline-primary w-100">
                            <i class="fas fa-book-medical"></i><br>Add Subject
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?= base_url('rooms/create') ?>" class="btn btn-outline-primary w-100">
                            <i class="fas fa-plus-square"></i><br>Add Room
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?= base_url('sections/create') ?>" class="btn btn-outline-primary w-100">
                            <i class="fas fa-user-friends"></i><br>Add Section
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Features Info -->
<div class="row g-4 mt-2">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> AI Scheduling Features</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h6><i class="fas fa-brain text-primary"></i> Machine Learning Based</h6>
                        <p class="text-muted">Uses historical data and patterns to generate optimal schedules</p>
                    </div>
                    <div class="col-md-4">
                        <h6><i class="fas fa-shield-alt text-success"></i> Conflict Prevention</h6>
                        <p class="text-muted">Automatically detects and prevents scheduling conflicts</p>
                    </div>
                    <div class="col-md-4">
                        <h6><i class="fas fa-chart-line text-info"></i> Performance Tracking</h6>
                        <p class="text-muted">Tracks schedule effectiveness to improve future recommendations</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row">
    <!-- Welcome Card -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h4 class="mb-1">Welcome back, <?= esc($teacher['name']) ?>!</h4>
                        <p class="text-muted mb-0">
                            <i class="fas fa-graduation-cap me-2"></i>
                            <?= esc($teacher['specialization'] ?: 'General Teaching') ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="text-primary">
                            <h5 class="mb-0"><?= $weekly_hours ?>/<?= $teacher['max_hours_per_week'] ?></h5>
                            <small class="text-muted">Weekly Hours</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Weekly Schedule Overview -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-calendar-week me-2"></i>This Week's Schedule</span>
                <a href="/teacher/schedule" class="btn btn-sm btn-outline-primary">View Full Schedule</a>
            </div>
            <div class="card-body">
                <?php if (empty($schedule)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                        <p>No classes scheduled yet</p>
                        <small>Your schedule will appear here once the admin creates it</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Day</th>
                                    <th>Time</th>
                                    <th>Class</th>
                                    <th>Room</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedule as $class): ?>
                                <tr>
                                    <td><span class="badge bg-primary"><?= $class['day_of_week'] ?></span></td>
                                    <td><?= $class['time_slot'] ?></td>
                                    <td>
                                        <strong><?= esc($class['class_name']) ?></strong><br>
                                        <small class="text-muted"><?= esc($class['subject']) ?></small>
                                    </td>
                                    <td><?= esc($class['room_name']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats & Actions -->
    <div class="col-lg-4 mb-4">
        <!-- Workload Stats -->
        <div class="card mb-3">
            <div class="card-header">
                <i class="fas fa-chart-pie me-2"></i>Workload Overview
            </div>
            <div class="card-body">
                <?php 
                $utilization = ($teacher['max_hours_per_week'] > 0) ? ($weekly_hours / $teacher['max_hours_per_week']) * 100 : 0;
                $utilizationClass = $utilization > 90 ? 'danger' : ($utilization > 70 ? 'warning' : 'success');
                ?>
                <div class="progress mb-3" style="height: 20px;">
                    <div class="progress-bar bg-<?= $utilizationClass ?>" style="width: <?= $utilization ?>%">
                        <?= round($utilization, 1) ?>%
                    </div>
                </div>
                <div class="row text-center">
                    <div class="col-6">
                        <div class="text-primary">
                            <h5 class="mb-0"><?= $weekly_hours ?></h5>
                            <small>Current Hours</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">
                            <h5 class="mb-0"><?= $teacher['max_hours_per_week'] ?></h5>
                            <small>Max Hours</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-bolt me-2"></i>Quick Actions
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/teacher/schedule" class="btn btn-outline-primary">
                        <i class="fas fa-calendar-alt me-2"></i>View Schedule
                    </a>
                    <a href="/teacher/availability" class="btn btn-outline-info">
                        <i class="fas fa-clock me-2"></i>Update Availability
                    </a>
                    <a href="/teacher/request-change" class="btn btn-outline-warning">
                        <i class="fas fa-exchange-alt me-2"></i>Request Changes
                    </a>
                    <a href="/teacher/profile" class="btn btn-outline-secondary">
                        <i class="fas fa-user me-2"></i>Edit Profile
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Classes -->
<?php if (!empty($upcoming_classes)): ?>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-clock me-2"></i>Today's Upcoming Classes
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($upcoming_classes as $class): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card border-left-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1"><?= esc($class['class_name']) ?></h6>
                                        <p class="text-muted small mb-1"><?= esc($class['subject']) ?></p>
                                        <p class="text-primary mb-0">
                                            <i class="fas fa-clock me-1"></i><?= $class['time_slot'] ?>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <i class="fas fa-door-open text-muted"></i>
                                        <small class="text-muted d-block"><?= esc($class['room_name']) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
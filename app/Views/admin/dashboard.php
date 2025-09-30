<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    body {
        background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
    }
    .hero-header {
        background: linear-gradient(90deg, #6366f1 60%, #38bdf8 100%);
        color: #fff;
        border-radius: 1.5rem;
        box-shadow: 0 8px 32px rgba(99,102,241,0.08);
        padding: 2.5rem 2rem 2rem 2rem;
        margin-bottom: 2.5rem;
        position: relative;
        overflow: hidden;
    }
    .hero-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        margin-right: 1.5rem;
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
    .stat-card .icon {
        font-size: 2.2rem;
        margin-bottom: 0.5rem;
    }
    .stat-card {
        min-height: 140px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .table thead th {
        background: #f1f5f9;
        border-top: none;
    }
</style>
<div class="hero-header d-flex align-items-center mb-5">
    <img src="https://ui-avatars.com/api/?name=<?= urlencode(session('name') ?? 'Admin') ?>&background=6366f1&color=fff&size=128" class="hero-avatar shadow" alt="Avatar">
    <div>
        <h1 class="fw-bold mb-1" style="letter-spacing: -1px;">Welcome, <?= esc(session('name') ?? 'Admin') ?>!</h1>
        <div class="fs-5 fw-light">Empowering your administration with smart scheduling and insights.</div>
    </div>
</div>
<div class="row mb-4 g-4">
    <div class="col-md-3 mb-3">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-chalkboard-teacher text-primary"></i></div>
            <div class="fw-bold text-muted">Teachers</div>
            <div class="fs-4 fw-bold text-primary"><?= $stats['total_teachers'] ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-book text-info"></i></div>
            <div class="fw-bold text-muted">Classes</div>
            <div class="fs-4 fw-bold text-info"><?= $stats['total_classes'] ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-door-open text-success"></i></div>
            <div class="fw-bold text-muted">Rooms</div>
            <div class="fs-4 fw-bold text-success"><?= $stats['total_rooms'] ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-calendar-alt text-warning"></i></div>
            <div class="fw-bold text-muted">Schedules</div>
            <div class="fs-4 fw-bold text-warning"><?= $stats['total_schedules'] ?></div>
        </div>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-6 mb-4">
        <div class="glass-card p-4 mb-3">
            <div class="fw-bold mb-2"><i class="fas fa-chart-pie me-2 text-primary"></i>Schedule Distribution</div>
            <canvas id="scheduleChart"></canvas>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="glass-card p-4 mb-3">
            <div class="fw-bold mb-2"><i class="fas fa-chart-bar me-2 text-info"></i>Weekly Schedule Distribution</div>
            <canvas id="weeklyChart"></canvas>
        </div>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-6 mb-4">
        <div class="glass-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Unscheduled Classes</span>
                <span class="badge bg-warning bg-opacity-10 text-warning px-2 py-1 ms-2"><?= count($unscheduled_classes) ?></span>
            </div>
            <?php if (empty($unscheduled_classes)): ?>
                <div class="text-center text-success">
                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                    <p>All classes are scheduled!</p>
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($unscheduled_classes as $class): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent">
                            <div>
                                <span class="fw-bold text-dark"><?= esc($class['class_name']) ?></span>
                                <span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($class['subject']) ?></span>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary ms-2"><?= $class['hours_per_week'] ?> hrs/wk</span>
                            </div>
                            <span class="badge bg-danger bg-opacity-10 text-danger">Unscheduled</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="mt-3 text-center">
                    <a href="/admin/generate-schedule" class="btn btn-gradient btn-lg px-4 py-2 fw-bold">
                        <i class="fas fa-robot me-2"></i>Generate AI Schedule
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="glass-card p-4 mb-3">
            <div class="fw-bold mb-3"><i class="fas fa-clock me-2 text-info"></i>Recent Schedule Activity</div>
            <?php if (empty($recent_schedules)): ?>
                <div class="text-center text-muted">
                    <i class="fas fa-calendar-times fa-3x mb-3"></i>
                    <p>No schedules created yet</p>
                    <a href="/admin/schedules" class="btn btn-outline-primary">View Schedules</a>
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($recent_schedules, 0, 5) as $schedule): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent">
                            <div>
                                <span class="fw-bold text-dark"><?= esc($schedule['class_name']) ?></span>
                                <span class="badge bg-primary bg-opacity-10 text-primary ms-2"><?= esc($schedule['teacher_name']) ?></span>
                                <span class="badge bg-success bg-opacity-10 text-success ms-2"><?= esc($schedule['room_name']) ?></span>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary mb-1"><?= $schedule['day_of_week'] ?></span><br>
                                <span class="badge bg-info bg-opacity-10 text-info"><?= $schedule['time_slot'] ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="mt-3 text-center">
                    <a href="/admin/schedules" class="btn btn-outline-primary">View All Schedules</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="glass-card p-4 mb-3">
            <div class="fw-bold mb-3"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <a href="/admin/add-teacher" class="btn btn-outline-primary w-100">
                        <i class="fas fa-user-plus d-block mb-2"></i>
                        Add Teacher
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="/admin/add-class" class="btn btn-outline-info w-100">
                        <i class="fas fa-book-plus d-block mb-2"></i>
                        Add Class
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="/admin/add-room" class="btn btn-outline-success w-100">
                        <i class="fas fa-door-open d-block mb-2"></i>
                        Add Room
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="/admin/generate-schedule" class="btn btn-gradient w-100 text-white">
                        <i class="fas fa-robot d-block mb-2"></i>
                        Generate Schedule
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Schedule Distribution Pie Chart
const scheduleCtx = document.getElementById('scheduleChart').getContext('2d');
new Chart(scheduleCtx, {
    type: 'pie',
    data: {
        labels: ['AI Assigned', 'Manual Adjusted'],
        datasets: [{
            data: [<?= $schedule_stats['ai_assigned'] ?>, <?= $schedule_stats['manual_adjusted'] ?>],
            backgroundColor: ['#36A2EB', '#FF6384'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Weekly Distribution Bar Chart
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
new Chart(weeklyCtx, {
    type: 'bar',
    data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        datasets: [{
            label: 'Scheduled Classes',
            data: [
                <?= $schedule_stats['by_day']['Monday'] ?>,
                <?= $schedule_stats['by_day']['Tuesday'] ?>,
                <?= $schedule_stats['by_day']['Wednesday'] ?>,
                <?= $schedule_stats['by_day']['Thursday'] ?>,
                <?= $schedule_stats['by_day']['Friday'] ?>,
                <?= $schedule_stats['by_day']['Saturday'] ?>
            ],
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>
<?= $this->endSection() ?>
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
    <img src="https://ui-avatars.com/api/?name=<?= urlencode($teacher['name'] ?? 'Teacher') ?>&background=6366f1&color=fff&size=128" class="hero-avatar shadow" alt="Avatar">
    <div>
        <h1 class="fw-bold mb-1" style="letter-spacing: -1px;">Welcome, <?= esc($teacher['name']) ?>!</h1>
        <div class="fs-5 fw-light">Empowering your teaching journey with smart scheduling and insights.</div>
    </div>
</div>
<div class="row mb-4 g-4">
    <div class="col-md-4">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-user text-primary"></i></div>
            <div class="fw-bold text-muted">Teacher</div>
            <div class="fs-4 fw-bold text-primary"><?= esc($teacher['name']) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-clock text-success"></i></div>
            <div class="fw-bold text-muted">Weekly Hours</div>
            <div class="fs-4 fw-bold text-success"><?= esc($weekly_hours) ?>/<?= esc($teacher['max_hours_per_week']) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card stat-card text-center p-4">
            <div class="icon"><i class="fas fa-book text-warning"></i></div>
            <div class="fw-bold text-muted">Specialization</div>
            <div class="fs-4 fw-bold text-warning"><?= esc($teacher['specialization'] ?: 'General Teaching') ?></div>
        </div>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-8 mb-4">
        <div class="glass-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold"><i class="fas fa-calendar-week me-2 text-info"></i>This Week's Schedule</span>
                <a href="<?= base_url('teacher/schedule') ?>" class="btn btn-sm btn-outline-primary">View Full Schedule</a>
            </div>
            <?php if (empty($schedule)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-calendar-times fa-3x mb-3"></i>
                    <p>No classes scheduled yet</p>
                    <small>Your schedule will appear here once the admin creates it</small>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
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
                                <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= esc($class['day_of_week']) ?></span></td>
                                <td><?= esc($class['time_slot']) ?></td>
                                <td><?= esc($class['class_name']) ?></td>
                                <td><span class="badge bg-success bg-opacity-10 text-success"><?= esc($class['room_name']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="glass-card p-4 h-100">
            <div class="fw-bold mb-2"><i class="fas fa-bolt me-2 text-info"></i>Upcoming Classes</div>
            <?php if (empty($upcoming_classes)): ?>
                <div class="text-muted">No upcoming classes for today.</div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($upcoming_classes as $class): ?>
                    <li class="list-group-item bg-transparent px-0">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fw-bold text-dark"><?= esc($class['class_name']) ?></span>
                                <span class="badge bg-info bg-opacity-10 text-info ms-2"><?= esc($class['time_slot']) ?></span>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success ms-2">Room <?= esc($class['room_name']) ?></span>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
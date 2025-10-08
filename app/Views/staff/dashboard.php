<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
.bg-gradient {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
.schedule-row {
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
}
.schedule-row:hover {
    background-color: #f8f9fa;
    border-left-color: #6366f1;
    transform: translateX(2px);
}
.card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
}
.card-header.bg-gradient {
    border: none;
}
.table th {
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.badge {
    font-size: 0.75rem;
    padding: 0.4rem 0.8rem;
}
</style>

<div class="row">
    <!-- Statistics Cards -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Total Rooms</div>
                        <div class="h5 mb-0"><?= $stats['total_rooms'] ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-door-open fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card-blue text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Scheduled Classes</div>
                        <div class="h5 mb-0"><?= $stats['total_schedules'] ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-calendar-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card-green text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Available Rooms</div>
                        <div class="h5 mb-0"><?= count($room_availability) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card-orange text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Today's Classes</div>
                        <div class="h5 mb-0"><?= count($todays_schedule) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-calendar-day fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Today's Schedule -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-gradient text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-calendar-day me-2"></i>Today's Class Schedule
                        <small class="d-block opacity-75"><?= date('l, M d, Y') ?></small>
                    </div>
                    <span class="badge bg-light text-dark"><?= count($todays_schedule) ?> classes</span>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($todays_schedule)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-calendar-times fa-4x mb-3 text-muted"></i>
                        <h5 class="text-muted">No Classes Today</h5>
                        <p class="text-muted">Enjoy your day off or use this time for preparation!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0 fw-bold text-dark px-4 py-3">Time</th>
                                    <th class="border-0 fw-bold text-dark px-4 py-3">Class Details</th>
                                    <th class="border-0 fw-bold text-dark px-4 py-3">Teacher</th>
                                    <th class="border-0 fw-bold text-dark px-4 py-3">Room</th>
                                    <th class="border-0 fw-bold text-dark px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($todays_schedule as $schedule): ?>
                                <tr class="schedule-row">
                                    <td class="px-4 py-3">
                                        <span class="badge bg-primary text-white px-3 py-2">
                                            <i class="fas fa-clock me-1"></i><?= $schedule['time_slot'] ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-info bg-opacity-10 rounded p-2 me-3">
                                                <i class="fas fa-chalkboard text-info"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= esc($schedule['class_name']) ?></div>
                                                <small class="text-muted"><?= esc($schedule['subject']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-secondary bg-opacity-10 rounded-circle p-2 me-2" style="width: 35px; height: 35px;">
                                                <i class="fas fa-user text-secondary small"></i>
                                            </div>
                                            <span class="fw-medium"><?= esc($schedule['teacher_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="badge bg-success text-white border">
                                            <i class="fas fa-door-open me-1"></i><?= esc($schedule['room_name']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <?php if ($schedule['status'] === 'AI_ASSIGNED'): ?>
                                            <span class="badge bg-success text-white px-3 py-2">
                                                <i class="fas fa-robot me-1"></i>AI Assigned
                                            </span>
                                        <?php elseif ($schedule['status'] === 'MANUAL_ADJUSTED'): ?>
                                            <span class="badge bg-warning text-dark px-3 py-2">
                                                <i class="fas fa-hand-paper me-1"></i>Manual
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white px-3 py-2">
                                                <i class="fas fa-check me-1"></i>Active
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Room Availability -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-door-open me-2"></i>Room Availability
            </div>
            <div class="card-body">
                <?php if (empty($room_availability)): ?>
                    <div class="text-center text-muted">
                        <i class="fas fa-times-circle fa-2x mb-2"></i>
                        <p>No room data available</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($room_availability as $availability): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1"><?= esc($availability['room']['room_name']) ?></h6>
                                <small class="text-muted">
                                    Capacity: <?= $availability['room']['capacity'] ?> | 
                                    Type: <?= ucfirst($availability['room']['type']) ?>
                                </small>
                            </div>
                            <?php if ($availability['available']): ?>
                                <span class="badge bg-success">Available</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Occupied</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Quick Actions -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-bolt me-2"></i>Quick Actions
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <a href="/staff/rooms" class="btn btn-outline-primary w-100">
                            <i class="fas fa-door-open d-block mb-2"></i>
                            Manage Rooms
                        </a>
                    </div>
                    <div class="col-md-6 mb-3">
                        <a href="/staff/attendance" class="btn btn-outline-info w-100">
                            <i class="fas fa-check-square d-block mb-2"></i>
                            Track Attendance
                        </a>
                    </div>
                    <div class="col-md-6 mb-3">
                        <a href="/staff/resources" class="btn btn-outline-success w-100">
                            <i class="fas fa-tools d-block mb-2"></i>
                            Resources
                        </a>
                    </div>
                    <div class="col-md-6 mb-3">
                        <a href="/staff/reports" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-chart-line d-block mb-2"></i>
                            View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Room Utilization Chart -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-pie me-2"></i>Room Utilization
            </div>
            <div class="card-body">
                <?php if (!empty($stats['room_utilization'])): ?>
                    <canvas id="roomUtilizationChart"></canvas>
                <?php else: ?>
                    <div class="text-center text-muted">
                        <i class="fas fa-chart-pie fa-3x mb-3"></i>
                        <p>No utilization data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
<?php if (!empty($stats['room_utilization'])): ?>
// Room Utilization Chart
const ctx = document.getElementById('roomUtilizationChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: [
            <?php foreach ($stats['room_utilization'] as $room): ?>
                '<?= esc($room['room_name']) ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($stats['room_utilization'] as $room): ?>
                    <?= $room['scheduled_slots'] ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                '#FF6384',
                '#36A2EB', 
                '#FFCE56',
                '#4BC0C0',
                '#9966FF',
                '#FF9F40'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed + ' classes';
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>
<?= $this->endSection() ?>
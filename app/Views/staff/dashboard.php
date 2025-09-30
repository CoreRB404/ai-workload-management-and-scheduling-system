<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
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
        <div class="card">
            <div class="card-header">
                <i class="fas fa-calendar-day me-2"></i>Today's Class Schedule - <?= date('l, M d, Y') ?>
            </div>
            <div class="card-body">
                <?php if (empty($todays_schedule)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                        <p>No classes scheduled for today</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Class</th>
                                    <th>Teacher</th>
                                    <th>Room</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($todays_schedule as $schedule): ?>
                                <tr>
                                    <td><span class="badge bg-primary"><?= $schedule['time_slot'] ?></span></td>
                                    <td>
                                        <strong><?= esc($schedule['class_name']) ?></strong><br>
                                        <small class="text-muted"><?= esc($schedule['subject']) ?></small>
                                    </td>
                                    <td><?= esc($schedule['teacher_name']) ?></td>
                                    <td>
                                        <i class="fas fa-door-open me-1"></i>
                                        <?= esc($schedule['room_name']) ?>
                                    </td>
                                    <td>
                                        <?php if ($schedule['status'] === 'AI_ASSIGNED'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Manual</span>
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
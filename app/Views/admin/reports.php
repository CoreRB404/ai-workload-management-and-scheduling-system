<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">📊 Reports & Analytics</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-success" onclick="refreshReports()">
                <i class="fas fa-sync-alt"></i> Refresh Data
            </button>
            <button class="btn btn-primary" onclick="exportReports()">
                <i class="fas fa-download"></i> Export PDF
            </button>
        </div>
    </div>

    <!-- Overview Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Teachers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= count($teacher_workloads ?? []) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Rooms</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= count($room_utilization ?? []) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-door-open fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Schedules</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $schedule_stats['total_schedules'] ?? 0 ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">AI Assigned</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $schedule_stats['ai_assigned'] ?? 0 ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-robot fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Room Utilization -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">🏠 Room Utilization</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($room_utilization)): ?>
                        <?php foreach ($room_utilization as $room): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="font-weight-bold"><?= esc($room['room_name']) ?></span>
                                    <span class="badge badge-primary"><?= esc($room['usage_percentage']) ?>%</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-primary" role="progressbar" 
                                         style="width: <?= esc($room['usage_percentage']) ?>%" 
                                         aria-valuenow="<?= esc($room['usage_percentage']) ?>" 
                                         aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted">
                                    <?= esc($room['scheduled_slots']) ?> of <?= esc($room['max_slots']) ?> slots used 
                                    | Capacity: <?= esc($room['capacity']) ?> students
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No room utilization data available.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Teacher Workload -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-success">👨‍🏫 Teacher Workload</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($teacher_workloads)): ?>
                        <?php foreach ($teacher_workloads as $teacher): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="font-weight-bold"><?= esc($teacher['teacher_name']) ?></span>
                                    <span class="badge <?= $teacher['is_overloaded'] ? 'badge-danger' : ($teacher['utilization_percentage'] > 80 ? 'badge-warning' : 'badge-success') ?>">
                                        <?= esc($teacher['utilization_percentage']) ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar <?= $teacher['is_overloaded'] ? 'bg-danger' : ($teacher['utilization_percentage'] > 80 ? 'bg-warning' : 'bg-success') ?>" 
                                         role="progressbar" 
                                         style="width: <?= min(100, $teacher['utilization_percentage']) ?>%" 
                                         aria-valuenow="<?= esc($teacher['utilization_percentage']) ?>" 
                                         aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted">
                                    <?= esc($teacher['current_hours']) ?>h of <?= esc($teacher['max_hours']) ?>h max 
                                    | <?= esc($teacher['schedule_count']) ?> classes 
                                    | <?= esc($teacher['status']) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No teacher workload data available.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Analytics -->
    <div class="row">
        <!-- Schedule Statistics -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">📊 Schedule Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-borderless">
                            <tbody>
                                <tr>
                                    <td><strong>Total Schedules:</strong></td>
                                    <td><?= $schedule_stats['total_schedules'] ?? 0 ?></td>
                                </tr>
                                <tr>
                                    <td><strong>AI Assigned:</strong></td>
                                    <td><span class="badge badge-success"><?= $schedule_stats['ai_assigned'] ?? 0 ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Manual Adjusted:</strong></td>
                                    <td><span class="badge badge-warning"><?= $schedule_stats['manual_adjusted'] ?? 0 ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Busiest Day:</strong></td>
                                    <td>
                                        <?php 
                                        if (isset($schedule_stats['by_day'])) {
                                            $maxDay = array_keys($schedule_stats['by_day'], max($schedule_stats['by_day']))[0];
                                            echo $maxDay . " (" . $schedule_stats['by_day'][$maxDay] . " classes)";
                                        } else {
                                            echo "N/A";
                                        }
                                        ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weekly Distribution -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-warning">📅 Weekly Distribution</h6>
                </div>
                <div class="card-body">
                    <?php if (isset($schedule_stats['by_day'])): ?>
                        <?php foreach ($schedule_stats['by_day'] as $day => $count): ?>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><?= esc($day) ?></span>
                                    <span class="badge badge-info"><?= esc($count) ?> classes</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <?php $percentage = $schedule_stats['total_schedules'] > 0 ? ($count / $schedule_stats['total_schedules']) * 100 : 0; ?>
                                    <div class="progress-bar bg-info" role="progressbar" 
                                         style="width: <?= $percentage ?>%" 
                                         aria-valuenow="<?= $percentage ?>" 
                                         aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No weekly distribution data available.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function refreshReports() {
    location.reload();
}

function exportReports() {
    window.open('<?= base_url('admin/export-reports') ?>', '_blank');
}
</script>

<?= $this->endSection() ?>
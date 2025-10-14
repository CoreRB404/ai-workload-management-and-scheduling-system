<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
body {
    background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
}
.professional-schedule {
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.08);
    overflow: hidden;
    max-width: 1000px;
    margin: 0 auto;
}
.schedule-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem;
    text-align: center;
}
.schedule-icon {
    font-size: 3rem;
    color: white;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    padding: 1rem;
    margin-bottom: 1rem;
    display: inline-block;
}
.schedule-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    letter-spacing: -0.5px;
}
.schedule-subtitle {
    opacity: 0.9;
    font-size: 1rem;
    margin-bottom: 0;
}
.table-container {
    padding: 2rem;
}
.week-summary {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
}
.summary-item {
    text-align: center;
    padding: 1rem;
}
.summary-number {
    font-size: 2rem;
    font-weight: 700;
    color: #6366f1;
    margin-bottom: 0.5rem;
}
.summary-label {
    color: #64748b;
    font-size: 0.9rem;
    font-weight: 500;
}
.professional-table {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0,0,0,0.04);
}
.table th {
    background: #f8f9fa;
    border: none;
    font-weight: 600;
    color: #495057;
    padding: 1.2rem 1rem;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.table td {
    padding: 1.2rem 1rem;
    vertical-align: middle;
    border-color: #f1f3f4;
}
.table tbody tr {
    transition: all 0.2s ease;
}
.table tbody tr:hover {
    background-color: #f8f9fa;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.day-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.85rem;
}
.time-slot {
    font-family: 'Courier New', monospace;
    font-weight: 600;
    color: #4f46e5;
    background: #eef2ff;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    display: inline-block;
}
.class-info {
    display: flex;
    align-items: center;
}
.class-icon {
    background: #6366f1;
    color: white;
    border-radius: 8px;
    padding: 0.5rem;
    margin-right: 0.75rem;
    font-size: 0.9rem;
}
.class-name {
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.room-badge {
    background: #10b981;
    color: white;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    font-weight: 500;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
}
.no-schedule {
    text-align: center;
    padding: 3rem 2rem;
    color: #64748b;
}
.no-schedule-icon {
    font-size: 4rem;
    color: #cbd5e1;
    margin-bottom: 1rem;
}
</style>

<div class="fade-in">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-calendar-alt me-2 text-info"></i>My Teaching Schedule</h2>
            <p class="text-muted mb-0">Your weekly class assignments and schedule overview</p>
        </div>
        <div class="text-end">
            <a href="<?= site_url('export/scheduleAsPDF') ?>" class="btn btn-sm btn-primary me-2" target="_blank">
                <i class="fas fa-file-pdf me-1"></i> Export as PDF
            </a>
            <small class="text-muted d-block mt-1">Last updated: <?= date('M d, Y \a\t H:i') ?></small>
        </div>
    </div>

    <div class="professional-schedule">
        <div class="schedule-header">
            <span class="schedule-icon"><i class="fas fa-chalkboard-teacher"></i></span>
            <div class="schedule-title">Weekly Teaching Schedule</div>
            <div class="schedule-subtitle">View your assigned classes and stay organized</div>
        </div>

        <div class="table-container">
            <?php if (!empty($schedule)): ?>
                <!-- Week Summary -->
                <div class="week-summary">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="summary-item">
                                <div class="summary-number"><?= count($schedule) ?></div>
                                <div class="summary-label">Total Classes</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <div class="summary-number"><?= count(array_unique(array_column($schedule, 'day_of_week'))) ?></div>
                                <div class="summary-label">Active Days</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <div class="summary-number"><?= count(array_unique(array_column($schedule, 'room_name'))) ?></div>
                                <div class="summary-label">Different Rooms</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <div class="summary-number">
                                    <?php 
                                    $totalHours = 0;
                                    foreach ($schedule as $class) {
                                        if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $class['time_slot'], $matches)) {
                                            $start = intval($matches[1]) + (intval($matches[2]) / 60);
                                            $end = intval($matches[3]) + (intval($matches[4]) / 60);
                                            $totalHours += ($end - $start);
                                        }
                                    }
                                    echo number_format($totalHours, 1);
                                    ?>
                                </div>
                                <div class="summary-label">Weekly Hours</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Schedule Table -->
                <div class="professional-table">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="15%">Day</th>
                                <th width="20%">Time</th>
                                <th width="40%">Class</th>
                                <th width="15%">Room</th>
                                <th width="10%">Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Sort schedule by day and time
                            $days_order = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                            usort($schedule, function($a, $b) use ($days_order) {
                                $day_a = array_search($a['day_of_week'], $days_order);
                                $day_b = array_search($b['day_of_week'], $days_order);
                                if ($day_a == $day_b) {
                                    return strcmp($a['time_slot'], $b['time_slot']);
                                }
                                return $day_a - $day_b;
                            });
                            
                            foreach ($schedule as $class): 
                            ?>
                            <tr>
                                <td>
                                    <span class="day-badge bg-primary bg-opacity-10 text-primary">
                                        <i class="fas fa-calendar-day me-2"></i><?= esc($class['day_of_week']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="time-slot">
                                        <i class="fas fa-clock me-1"></i><?= esc($class['time_slot']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="class-info">
                                        <div class="class-icon">
                                            <i class="fas fa-book"></i>
                                        </div>
                                        <div>
                                            <div class="class-name"><?= esc($class['class_name']) ?></div>
                                            <?php if (isset($class['subject'])): ?>
                                                <small class="text-muted"><?= esc($class['subject']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="room-badge">
                                        <i class="fas fa-door-open me-1"></i><?= esc($class['room_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted">
                                        <?php 
                                        if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $class['time_slot'], $matches)) {
                                            $start = intval($matches[1]) + (intval($matches[2]) / 60);
                                            $end = intval($matches[3]) + (intval($matches[4]) / 60);
                                            $duration = $end - $start;
                                            echo number_format($duration, 1) . 'h';
                                        } else {
                                            echo '2.0h';
                                        }
                                        ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-schedule">
                    <div class="no-schedule-icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <h5 class="text-muted mb-3">No Schedule Assigned Yet</h5>
                    <p class="text-muted mb-4">Your teaching schedule will appear here once the administrator creates it. Please check back later or contact the admin office for assistance.</p>
                    <div class="row justify-content-center">
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>What's Next?</strong><br>
                                Contact your administrator to get your classes scheduled, or check your profile to ensure all your information is up to date.
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
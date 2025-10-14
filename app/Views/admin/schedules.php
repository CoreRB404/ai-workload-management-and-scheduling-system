<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
.calendar-container {
    background: white;
    border-radius: 15px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    overflow: hidden;
    margin: 20px 0;
}

.calendar-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    text-align: center;
    box-shadow: 0 4px 20px rgba(102, 126, 234, 0.3);
}

.calendar-grid {
    display: grid;
    grid-template-columns: 100px repeat(7, 1fr); /* Made time column slightly smaller */
    gap: 1px; /* Added a small gap between cells */
    background: #f8f9fa;
}

.time-slot {
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    color: white;
    padding: 15px 10px;
    text-align: center;
    font-weight: bold;
    font-size: 14px;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
}

.day-header {
    background: linear-gradient(135deg, #3742fa 0%, #5352ed 100%);
    color: white;
    padding: 15px;
    text-align: center;
    font-weight: bold;
    font-size: 16px;
    box-shadow: 0 2px 10px rgba(55, 66, 250, 0.3);
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
}

.calendar-cell {
    background: white;
    min-height: 120px; /* Increased height */
    padding: 8px;
    border: 1px solid #dee2e6;
    position: relative;
    transition: all 0.3s ease;
}

.calendar-cell:hover {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    box-shadow: inset 0 0 15px rgba(102, 126, 234, 0.1);
    border-color: rgba(102, 126, 234, 0.3);
}

.schedule-block {
    background: linear-gradient(135deg, #00d4aa 0%, #00a8cc 100%);
    color: white;
    padding: 12px;
    margin: 3px 0;
    border-radius: 12px;
    font-size: 13px; /* Increased font size */
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(0, 212, 170, 0.4);
    transition: all 0.3s ease;
    border: 1px solid rgba(255,255,255,0.2);
    position: relative;
    overflow: hidden;
    min-height: 100px; /* Set minimum height */
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.schedule-block:before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.schedule-block:hover:before {
    left: 100%;
}

.schedule-block:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 212, 170, 0.6);
}

.schedule-block.MANUAL_ADJUSTED {
    background: linear-gradient(135deg, #ff6b6b 0%, #feca57 100%);
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
}

.schedule-block.MANUAL_ADJUSTED:hover {
    box-shadow: 0 8px 25px rgba(255, 107, 107, 0.6);
}

.schedule-title {
    font-weight: bold;
    margin-bottom: 6px;
    font-size: 14px; /* Increased font size */
    text-shadow: 0 1px 1px rgba(0,0,0,0.2);
}

.schedule-details {
    font-size: 12px; /* Increased font size */
    opacity: 0.95; /* Increased opacity for better readability */
    line-height: 1.5; /* Better line spacing */
}

.summary-stats {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 15px;
    padding: 25px;
    color: white;
    margin-bottom: 20px;
    box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
    border: 1px solid rgba(255,255,255,0.1);
}

.stat-card {
    text-align: center;
    padding: 20px;
    background: rgba(255,255,255,0.15);
    border-radius: 12px;
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255,255,255,0.2);
    transition: all 0.3s ease;
}

.stat-card:hover {
    background: rgba(255,255,255,0.25);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255,255,255,0.1);
}

.stat-number {
    font-size: 2.8rem;
    font-weight: bold;
    margin: 0;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    background: linear-gradient(45deg, #fff, #f0f0f0);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.stat-label {
    font-size: 0.95rem;
    opacity: 0.9;
    margin-top: 5px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
}

.view-toggles {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.legend {
    display: flex;
    gap: 20px;
    align-items: center;
    justify-content: center;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.legend-color {
    width: 16px;
    height: 16px;
    border-radius: 4px;
}

/* Responsive adjustments */
@media (max-width: 1200px) {
    .calendar-grid {
        grid-template-columns: 80px repeat(7, 1fr);
    }
    .schedule-block {
        padding: 10px;
    }
    .schedule-details {
        font-size: 11px;
    }
}

/* Make sure all content is visible */
.schedule-details div {
    margin-bottom: 4px;
    white-space: normal;
    word-break: break-word;
}
</style>

<div class="container-fluid px-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">📅 Schedule Calendar</h1>
        <div class="view-toggles">
            <a href="<?= site_url('export/scheduleAsPDF') ?>" class="btn btn-danger me-2" target="_blank">
                <i class="fas fa-file-pdf me-1"></i> Export PDF
            </a>
            <a href="<?= base_url('admin/schedules') ?>" 
               class="btn <?= ($current_view ?? 'today') == 'today' ? 'btn-primary' : 'btn-outline-primary' ?>">
                📅 Today
            </a>
            <a href="<?= base_url('admin/schedules?view=all') ?>" 
               class="btn <?= ($current_view ?? 'today') == 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
                📊 All Week
            </a>
            <a href="<?= base_url('admin/add-schedule') ?>" class="btn btn-success">
                <i class="fas fa-plus"></i> Add Schedule
            </a>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="summary-stats">
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?= count($schedules ?? []) ?></div>
                    <div class="stat-label">📊 Total Schedules</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?= count(array_filter($schedules ?? [], fn($s) => ($s['status'] ?? '') === 'AI_ASSIGNED')) ?></div>
                    <div class="stat-label">🤖 AI Generated</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?= count(array_filter($schedules ?? [], fn($s) => ($s['status'] ?? '') === 'MANUAL_ADJUSTED')) ?></div>
                    <div class="stat-label">✏️ Manual Adjusted</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?= count(array_unique(array_column($schedules ?? [], 'teacher_id'))) ?></div>
                    <div class="stat-label">👨‍🏫 Active Teachers</div>
                </div>
            </div>
        </div>
        
        <div class="legend mt-3">
            <div class="legend-item">
                <div class="legend-color" style="background: linear-gradient(135deg, #00d4aa 0%, #00a8cc 100%);"></div>
                <span>AI Generated</span>
            </div>
            <div class="legend-item">
                <div class="legend-color" style="background: linear-gradient(135deg, #ff6b6b 0%, #feca57 100%);"></div>
                <span>Manual Adjusted</span>
            </div>
        </div>
    </div>

    <!-- Calendar View -->
    <div class="calendar-container">
        <div class="calendar-header">
            <h2>📅 Weekly Schedule Calendar</h2>
            <p class="mb-0">Interactive schedule view - Click on any schedule to edit</p>
        </div>
        
        <div class="calendar-grid">
            <!-- Time column header -->
            <div class="time-slot">⏰ Time</div>
            
            <!-- Day headers -->
            <?php 
            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            foreach ($days as $day): ?>
                <div class="day-header"><?= $day ?></div>
            <?php endforeach; ?>
            
            <!-- Time slots and schedule cells -->
            <?php 
            $timeSlots = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
            foreach ($timeSlots as $timeSlot): ?>
                <div class="time-slot"><?= $timeSlot ?></div>
                <?php foreach ($days as $day): ?>
                    <div class="calendar-cell">
                        <?php
                        if (!empty($schedules)) {
                            foreach ($schedules as $schedule) {
                                if (($schedule['day_of_week'] ?? '') === $day) {
                                    $scheduleTime = substr($schedule['time_slot'] ?? '', 0, 5);
                                    
                                    $showInCell = false;
                                    
                                    // Parse time range if it contains a dash
                                    if (strpos($scheduleTime, '-') !== false) {
                                        $timeParts = explode('-', $scheduleTime);
                                        $startTime = trim($timeParts[0]);
                                        
                                        // Only show at the start time to prevent duplication
                                        if ($startTime === $timeSlot) {
                                            $showInCell = true;
                                            $blockHeight = 70; // Standard height for 1-hour blocks
                                        }
                                    } else {
                                        // Handle exact time match
                                        if ($scheduleTime === $timeSlot) {
                                            $showInCell = true;
                                            $blockHeight = 70; // Standard height for 1-hour blocks
                                        }
                                    }
                                    
                                    if ($showInCell) {
                                        ?>
                                        <div class="schedule-block <?= $schedule['status'] ?? '' ?>" 
                                             onclick="editSchedule(<?= $schedule['schedule_id'] ?? 0 ?>)"
                                             title="Click to edit"
                                             style="<?= isset($blockHeight) ? 'min-height: ' . max($blockHeight, 100) . 'px; z-index: 10; position: relative;' : '' ?>">
                                            <div class="schedule-title"><?= esc($schedule['class_name'] ?? 'Class') ?></div>
                                            <div class="schedule-details">
                                                <div><strong>👨‍🏫 Teacher:</strong> <?= esc($schedule['teacher_name'] ?? 'Not assigned') ?></div>
                                                <div><strong>🏠 Room:</strong> <?= esc($schedule['room_name'] ?? 'Not assigned') ?></div>
                                                <div><strong>📚 Section:</strong> <?= !empty($schedule['section_code']) ? esc($schedule['section_code']) : 'Not assigned' ?></div>
                                                <div><strong>⏰ Time:</strong> <?= esc($scheduleTime) ?></div>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                }
                            }
                        }
                        ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function editSchedule(scheduleId) {
    if (scheduleId > 0) {
        window.location.href = '<?= base_url('admin/edit-schedule/') ?>' + scheduleId;
    }
}

// Add click to empty cells for adding new schedules
document.addEventListener('DOMContentLoaded', function() {
    const cells = document.querySelectorAll('.calendar-cell');
    cells.forEach(cell => {
        if (!cell.querySelector('.schedule-block')) {
            cell.style.cursor = 'pointer';
            cell.title = 'Click to add schedule';
            cell.addEventListener('click', function() {
                // Add schedule functionality here
                alert('Add schedule functionality coming soon!');
            });
        }
    });
});
</script>

<?= $this->endSection() ?>
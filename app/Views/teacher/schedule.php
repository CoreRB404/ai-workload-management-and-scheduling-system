<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<style>
    body {
        background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
    }
    .glass-card {
        background: rgba(255,255,255,0.92);
        border-radius: 1.25rem;
        box-shadow: 0 4px 24px rgba(99,102,241,0.07);
        border: 1px solid #e0e7ff;
        transition: box-shadow 0.2s;
    }
    .glass-card:hover {
        box-shadow: 0 8px 32px rgba(99,102,241,0.13);
    }
    .schedule-icon {
        font-size: 2.5rem;
        color: #6366f1;
        background: #eef2ff;
        border-radius: 50%;
        padding: 0.7rem 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(99,102,241,0.08);
    }
    .schedule-header {
        font-size: 1.3rem;
        font-weight: 600;
        color: #6366f1;
        margin-bottom: 0.5rem;
        letter-spacing: -0.5px;
    }
    .schedule-helper {
        color: #64748b;
        font-size: 0.97rem;
        margin-bottom: 1.2rem;
    }
    .table thead th {
        background: #f1f5f9;
        border-top: none;
    }
</style>
<div class="d-flex align-items-center mb-4">
    <h2 class="mb-0"><i class="fas fa-calendar-alt me-2 text-info"></i>My Schedule</h2>
</div>
<div class="glass-card p-4" style="max-width: 800px; margin: 0 auto;">
    <div class="text-center">
        <span class="schedule-icon"><i class="fas fa-calendar-alt"></i></span>
        <div class="schedule-header">Your Weekly Teaching Schedule</div>
        <div class="schedule-helper">Here you can view all your assigned classes for the week. Stay organized and never miss a class!</div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mt-3">
            <thead class="table-light">
                <tr>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Class</th>
                    <th>Room</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($schedule)): foreach ($schedule as $class): ?>
                <tr>
                    <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= esc($class['day_of_week']) ?></span></td>
                    <td><?= esc($class['time_slot']) ?></td>
                    <td><?= esc($class['class_name']) ?></td>
                    <td><span class="badge bg-success bg-opacity-10 text-success"><?= esc($class['room_name']) ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-center text-muted">No schedule found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
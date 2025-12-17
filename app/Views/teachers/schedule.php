<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-calendar-alt"></i> <?= esc($teacher['first_name'] . ' ' . $teacher['last_name']) ?>'s Schedule</h1>
        <p class="text-muted">Semester: <?= esc($semester) ?> — School Year: <?= esc($school_year) ?></p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('teachers') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Teachers
        </a>
        <a href="<?= base_url('schedules/exportPdf?teacher_id=' . $teacher['id'] . '&semester=' . urlencode($semester) . '&school_year=' . urlencode($school_year)) ?>" class="btn btn-primary ms-2">
            <i class="fas fa-file-pdf"></i> Export PDF
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (!empty($schedules)): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Subject</th>
                            <th>Section</th>
                            <th>Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $s): ?>
                        <tr>
                            <td><?= esc($s['day_of_week']) ?></td>
                            <td><?= esc($s['start_time']) ?></td>
                            <td><?= esc($s['end_time']) ?></td>
                            <td><?= esc($s['subject_code'] . ' - ' . $s['subject_name']) ?></td>
                            <td><?= esc($s['section_name']) ?></td>
                            <td><?= esc($s['room_number']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                <p class="text-muted">No active schedules found for this teacher in the selected semester.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>

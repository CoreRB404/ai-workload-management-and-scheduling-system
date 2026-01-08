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
        <form method="get" action="<?= base_url('teachers/schedule/' . $teacher['id']) ?>" class="row g-2 mb-3 align-items-end">
            <div class="col-auto">
                <label class="form-label small mb-1">School Year</label>
                <select name="school_year" class="form-select">
                    <?php if (!empty($available_years)): ?>
                        <?php foreach ($available_years as $y): ?>
                            <option value="<?= esc($y) ?>" <?= $y == $school_year ? 'selected' : '' ?>><?= esc($y) ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="<?= esc($school_year) ?>"><?= esc($school_year) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">Semester</label>
                <select name="semester" class="form-select">
                    <?php if (!empty($available_semesters)): ?>
                        <?php foreach ($available_semesters as $sem): ?>
                            <option value="<?= esc($sem) ?>" <?= $sem == $semester ? 'selected' : '' ?>><?= esc($sem) ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="<?= esc($semester) ?>"><?= esc($semester) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
            <div class="col-auto ms-auto text-end">
                <?php if (!empty($approval_marker)): ?>
                    <div class="badge bg-success">Approved by <?= esc($approval_marker['approved_by']) ?> on <?= esc(date('M j, Y g:i A', strtotime($approval_marker['approved_at']))) ?></div>
                <?php else: ?>
                    <div class="badge bg-secondary">Not approved by Program Chair</div>
                <?php endif; ?>
            </div>
        </form>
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

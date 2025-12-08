<?php helper('form'); ?>
<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-edit"></i> Edit Schedule</h1>
        <p class="text-muted">Update the details of the schedule</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('schedules/view/' . $schedule['id']) ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Details
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach (session()->getFlashdata('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="<?= base_url('schedules/edit/' . $schedule['id']) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Teacher</label>
                <select name="teacher_id" class="form-select">
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $t['id'] == $schedule['teacher_id'] ? 'selected' : '' ?>>
                            <?= esc($t['first_name'] . ' ' . $t['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-select">
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $s['id'] == $schedule['subject_id'] ? 'selected' : '' ?>>
                            <?= esc($s['subject_code'] . ' - ' . $s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Section</label>
                <select name="section_id" class="form-select">
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= $sec['id'] ?>" <?= $sec['id'] == $schedule['section_id'] ? 'selected' : '' ?>>
                            <?= esc($sec['section_name'] . ' (' . $sec['level'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Room</label>
                <select name="room_id" class="form-select">
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $r['id'] == $schedule['room_id'] ? 'selected' : '' ?>>
                            <?= esc($r['room_number'] . ' - ' . ($r['building'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Day of Week</label>
                    <select name="day_of_week" class="form-select">
                        <?php $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']; ?>
                        <?php foreach ($days as $d): ?>
                        <option value="<?= $d ?>" <?= $schedule['day_of_week'] == $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control" value="<?= esc($schedule['start_time']) ?>">
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control" value="<?= esc($schedule['end_time']) ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Semester</label>
                    <input type="text" name="semester" class="form-control" value="<?= esc($schedule['semester']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">School Year</label>
                    <input type="text" name="school_year" class="form-control" value="<?= esc($schedule['school_year']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?= $schedule['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="draft" <?= $schedule['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="archived" <?= $schedule['status'] == 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Update Schedule</button>
            <a href="<?= base_url('schedules/view/' . $schedule['id']) ?>" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?= $this->endSection() ?>


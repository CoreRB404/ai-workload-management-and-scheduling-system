<?php helper('form'); ?>
<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-envelope-open-text"></i> Request Schedule</h1>
        <p class="text-muted">Use this form to request a schedule. Admin/Program Chair will review and approve.</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Schedules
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
        <form method="post" action="<?= base_url('schedules/request') ?>">
            <?= csrf_field() ?>

            <?php $userRole = session()->get('user_role') ?? 'guest'; ?>

            <div class="mb-3">
                <label class="form-label">Teacher</label>
                <?php if ($userRole === 'teacher' && !empty($teacher_id)): ?>
                    <?php $t = null; foreach ($teachers as $_t) { if ($_t['id'] == $teacher_id) { $t = $_t; break; } } ?>
                    <input type="hidden" name="teacher_id" value="<?= esc($teacher_id) ?>">
                    <input type="text" class="form-control" readonly value="<?= esc(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? '')) ?>">
                <?php else: ?>
                    <select name="teacher_id" class="form-select">
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= old('teacher_id') == $t['id'] ? 'selected' : '' ?> >
                                <?= esc($t['first_name'] . ' ' . $t['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-select">
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= old('subject_id') == $s['id'] ? 'selected' : '' ?> >
                            <?= esc($s['subject_code'] . ' - ' . $s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Section</label>
                <select name="section_id" class="form-select">
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= $sec['id'] ?>" <?= old('section_id') == $sec['id'] ? 'selected' : '' ?> >
                            <?= esc($sec['section_name'] . ' (' . $sec['level'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Room</label>
                <select name="room_id" class="form-select">
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= old('room_id') == $r['id'] ? 'selected' : '' ?> >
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
                        <option value="<?= $d ?>" <?= old('day_of_week') == $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control" value="<?= old('start_time') ?>">
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control" value="<?= old('end_time') ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Semester</label>
                    <input type="text" name="semester" class="form-control" value="<?= old('semester') ?: 'First Semester' ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">School Year</label>
                    <input type="text" name="school_year" class="form-control" value="<?= old('school_year') ?: '2024-2025' ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Submit Request</button>
            <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?php helper('form'); ?>
<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-plus"></i> Create Schedule</h1>
        <p class="text-muted">Create a new schedule entry</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Schedules
        </a>
    </div>
</div>

<?php if (!empty($errors) || session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php if (!empty($errors) && is_array($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            <?php else: ?>
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('debug_post_received')): ?>
    <div class="alert alert-info"><?= esc(session()->getFlashdata('debug_post_received')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('debug_conflicts')): ?>
    <div class="alert alert-warning">Debug conflicts: <?= esc(json_encode(session()->getFlashdata('debug_conflicts'))) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('debug_model_errors')): ?>
    <div class="alert alert-warning">Model errors: <?= esc(json_encode(session()->getFlashdata('debug_model_errors'))) ?></div>
<?php endif; ?>

<?php if (!empty($diagnostics)): ?>
    <div class="alert alert-secondary">
        <strong>Diagnostics</strong>
        <pre style="white-space:pre-wrap;word-break:break-word;margin:0;"><?= esc(json_encode($diagnostics, JSON_PRETTY_PRINT)) ?></pre>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('diagnostics')): ?>
    <div class="alert alert-secondary">
        <strong>Diagnostics</strong>
        <pre style="white-space:pre-wrap;word-break:break-word;margin:0;"><?= esc(session()->getFlashdata('diagnostics')) ?></pre>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form id="createScheduleForm" method="post" action="<?= base_url('schedules/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Teacher</label>
                <select name="teacher_id" class="form-select">
                    <?php foreach ($teachers as $t): ?>
                        <?php $selTeacher = old('teacher_id') ?: ($old_input['teacher_id'] ?? ''); ?>
                        <option value="<?= $t['id'] ?>" <?= $selTeacher == $t['id'] ? 'selected' : '' ?>>
                            <?= esc($t['first_name'] . ' ' . $t['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-select">
                    <?php foreach ($subjects as $s): ?>
                        <?php $selSubject = old('subject_id') ?: ($old_input['subject_id'] ?? ''); ?>
                        <option value="<?= $s['id'] ?>" <?= $selSubject == $s['id'] ? 'selected' : '' ?>>
                            <?= esc($s['subject_code'] . ' - ' . $s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Section</label>
                <select name="section_id" class="form-select">
                    <?php foreach ($sections as $sec): ?>
                        <?php $selSection = old('section_id') ?: ($old_input['section_id'] ?? ''); ?>
                        <option value="<?= $sec['id'] ?>" <?= $selSection == $sec['id'] ? 'selected' : '' ?>>
                            <?= esc($sec['section_name'] . ' (' . $sec['level'] . ')' . (!empty($sec['program']) ? ' — ' . $sec['program'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Room</label>
                <select name="room_id" class="form-select">
                    <?php foreach ($rooms as $r): ?>
                        <?php $selRoom = old('room_id') ?: ($old_input['room_id'] ?? ''); ?>
                        <option value="<?= $r['id'] ?>" <?= $selRoom == $r['id'] ? 'selected' : '' ?>>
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
                        <?php $selDay = old('day_of_week') ?: ($old_input['day_of_week'] ?? ''); ?>
                        <?php foreach ($days as $d): ?>
                        <option value="<?= $d ?>" <?= $selDay == $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control" value="<?= esc(old('start_time') ?: ($old_input['start_time'] ?? '')) ?>">
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control" value="<?= esc(old('end_time') ?: ($old_input['end_time'] ?? '')) ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Semester</label>
                    <?php $selSem = old('semester') ?: ($old_input['semester'] ?? 'First Semester'); ?>
                    <input name="semester" list="semesterList" class="form-control" value="<?= esc($selSem) ?>" placeholder="Type or choose a semester">
                    <datalist id="semesterList">
                        <?php if (!empty($available_semesters)): ?>
                            <?php foreach ($available_semesters as $sem): ?>
                                <option value="<?= esc($sem) ?>"></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="First Semester"></option>
                            <option value="Second Semester"></option>
                            <option value="Summer"></option>
                        <?php endif; ?>
                    </datalist>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">School Year</label>
                    <?php $selYear = old('school_year') ?: ($old_input['school_year'] ?? ($available_years[0] ?? '2024-2025')); ?>
                    <input name="school_year" list="yearList" class="form-control" value="<?= esc($selYear) ?>" placeholder="e.g. 2024-2025">
                    <datalist id="yearList">
                        <?php if (!empty($available_years)): ?>
                            <?php foreach ($available_years as $y): ?>
                                <option value="<?= esc($y) ?>"></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="<?= esc($selYear) ?>"></option>
                        <?php endif; ?>
                    </datalist>
                </div>
            </div>

            <button type="submit" id="createScheduleBtn" class="btn btn-primary">Create Schedule</button>
            <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?= $this->endSection() ?>


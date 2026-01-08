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

<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach (session()->getFlashdata('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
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

<div class="card">
    <div class="card-body">
        <form id="createScheduleForm" method="post" action="<?= base_url('schedules/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Teacher</label>
                <select name="teacher_id" class="form-select">
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= old('teacher_id') == $t['id'] ? 'selected' : '' ?>>
                            <?= esc($t['first_name'] . ' ' . $t['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-select">
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= old('subject_id') == $s['id'] ? 'selected' : '' ?>>
                            <?= esc($s['subject_code'] . ' - ' . $s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Section</label>
                <select name="section_id" class="form-select">
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= $sec['id'] ?>" <?= old('section_id') == $sec['id'] ? 'selected' : '' ?>>
                            <?= esc($sec['section_name'] . ' (' . $sec['level'] . ')' . (!empty($sec['program']) ? ' — ' . $sec['program'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Room</label>
                <select name="room_id" class="form-select">
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= old('room_id') == $r['id'] ? 'selected' : '' ?>>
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
                    <select name="semester" class="form-select">
                        <?php if (!empty($available_semesters)): ?>
                            <?php foreach ($available_semesters as $sem): ?>
                                <option value="<?= esc($sem) ?>" <?= (old('semester') ?: 'First Semester') == $sem ? 'selected' : '' ?>><?= esc($sem) ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="First Semester" <?= (old('semester') ?: 'First Semester') == 'First Semester' ? 'selected' : '' ?>>First Semester</option>
                            <option value="Second Semester" <?= (old('semester') ?: '') == 'Second Semester' ? 'selected' : '' ?>>Second Semester</option>
                            <option value="Summer" <?= (old('semester') ?: '') == 'Summer' ? 'selected' : '' ?>>Summer</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">School Year</label>
                    <select name="school_year" class="form-select">
                        <?php if (!empty($available_years)): ?>
                            <?php foreach ($available_years as $y): ?>
                                <option value="<?= esc($y) ?>" <?= (old('school_year') ?: $available_years[0] ?? '') == $y ? 'selected' : '' ?>><?= esc($y) ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="<?= esc(old('school_year') ?: '2024-2025') ?>"><?= esc(old('school_year') ?: '2024-2025') ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <button type="button" id="createScheduleBtn" class="btn btn-primary" onclick="document.getElementById('createScheduleForm').submit();">Create Schedule</button>
            <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">Cancel</a>
            <noscript>
                <button type="submit" class="btn btn-primary">Create Schedule</button>
            </noscript>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var f = document.querySelector('form');
    if (!f) return;
    f.addEventListener('submit', function(e){
        try {
            console.log('Create schedule form submit captured');
            var fd = new FormData(f);
            for (var pair of fd.entries()) {
                console.log('field:', pair[0], '=', pair[1]);
            }
        } catch(err) { console.error(err); }
    });
});
</script>

<script>
// Robust submit: use fetch to POST and handle redirect/errors
document.addEventListener('DOMContentLoaded', function(){
    var form = document.getElementById('createScheduleForm');
    if (!form) return;
    var submitBtn = document.getElementById('createScheduleBtn');

    form.addEventListener('submit', function(evt){
        evt.preventDefault();
        if (submitBtn) submitBtn.disabled = true;

        var url = form.action;
        var fd = new FormData(form);

        fetch(url, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        }).then(function(resp){
            // If server redirected (common after successful submit), follow it
            if (resp.redirected) {
                window.location.href = resp.url;
                return;
            }
            return resp.text().then(function(text){
                try {
                    var j = JSON.parse(text);
                    if (j && j.success && j.redirect) {
                        window.location.href = j.redirect;
                        return;
                    }
                } catch(e) {
                    // not JSON
                }

                // Otherwise, replace current document body with returned HTML (server likely returned view with errors)
                var parser = new DOMParser();
                var doc = parser.parseFromString(text, 'text/html');
                var newAlerts = doc.querySelectorAll('.alert');
                // Clear existing alerts
                document.querySelectorAll('.alert').forEach(function(n){ n.remove(); });
                // Insert any alerts from server near top of form
                var container = form.parentNode;
                newAlerts.forEach(function(a){ container.insertBefore(a, form); });
                // Also log to console
                console.log('Server responded with HTML; updated alerts if any.');
            });
        }).catch(function(err){
            console.error('Submit failed', err);
            alert('Submit failed. Check console for details.');
        }).finally(function(){ if (submitBtn) submitBtn.disabled = false; });
    });
});
</script>

<?= $this->endSection() ?>


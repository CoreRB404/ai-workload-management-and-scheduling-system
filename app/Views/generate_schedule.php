<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-robot"></i> Generate AI Schedule</h1>
        <p class="text-muted">Let AI create an optimal schedule based on historical patterns</p>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-magic"></i> Schedule Generation Settings</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?= base_url('dashboard/generate') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="semester" class="form-label">Semester</label>
                        <select class="form-select" id="semester" name="semester" required>
                            <option value="First Semester">First Semester</option>
                            <option value="Second Semester">Second Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </div>

                    <hr>
                    <div class="mt-3">
                        <h6>Scan Active Schedules</h6>
                        <p class="small text-muted">Quickly scan current <strong>ACTIVE</strong> schedules for teacher/room/section conflicts for the selected semester and school year.</p>
                        <div class="mt-1">
                            <div class="small text-muted">Live conflict detection runs automatically for the selected semester and school year.</div>
                        </div>
                        <div id="conflictsResult" class="mt-3" style="max-height:200px;overflow:auto"></div>
                        <div id="workloadResult" class="mt-3" style="max-height:200px;overflow:auto"></div>
                    </div>
                    <div class="mb-3">
                        <label for="school_year" class="form-label">School Year</label>
                        <input type="text" class="form-control" id="school_year" name="school_year" 
                               value="2024-2025" required placeholder="e.g., 2024-2025">
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <strong>Note:</strong>
                        The AI scheduler will analyze historical scheduling patterns to:
                        <ul class="mb-0 mt-2">
                            <li>Assign teachers based on past performance</li>
                            <li>Select optimal time slots</li>
                            <li>Match rooms to subjects effectively</li>
                            <li>Prevent scheduling conflicts</li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg" id="generateBtn">
                            <i class="fas fa-robot"></i> Generate AI Schedule
                        </button>
                        <button type="button" class="btn btn-outline-success btn-lg mt-2" id="trainBtn">
                            <i class="fas fa-fire"></i> Train ML Model
                        </button>
                        <div id="trainResult" class="mt-2" aria-live="polite">
                            <?php if (!empty($ml_status)): ?>
                                <?php
                                    // Determine timezone for display: use app timezone if set, otherwise fallback to Asia/Manila
                                    $appTZ = config('App')->appTimezone ?? 'UTC';
                                    $displayTZ = ($appTZ && $appTZ !== 'UTC') ? $appTZ : 'Asia/Manila';
                                    $trainedAt = $ml_status['trained_at'] ?? null;
                                    $trainedDisplay = '';
                                    if ($trainedAt) {
                                        try {
                                            $dt = new DateTime($trainedAt);
                                            $dt->setTimezone(new DateTimeZone($displayTZ));
                                            $trainedDisplay = $dt->format('Y-m-d H:i:s P');
                                        } catch (Exception $e) {
                                            $trainedDisplay = $trainedAt;
                                        }
                                    }
                                ?>
                                <div class="alert alert-success"><?= esc($ml_status['message'] ?? 'Model trained') ?></div>
                                <?php if (!empty($ml_status['accuracy'])): ?>
                                    <p><strong>In-sample Accuracy:</strong> <?= round((float)$ml_status['accuracy'] * 100, 2) ?>%</p>
                                <?php endif ?>
                                <?php if (!empty($ml_status['cv_mean'])): ?>
                                    <p><strong>Cross-Validation (CV) Accuracy:</strong> <?= round((float)$ml_status['cv_mean'] * 100, 2) ?>%</p>
                                <?php endif ?>
                                <?php if (!empty($ml_status['test_accuracy'])): ?>
                                    <p><strong>Test (time-split) Accuracy:</strong> <?= round((float)$ml_status['test_accuracy'] * 100, 2) ?>%</p>
                                <?php endif ?>
                                <?php if ($trainedDisplay): ?>
                                    <p><strong>Trained at:</strong> <?= esc($trainedDisplay) ?></p>
                                <?php endif ?>
                                <?php if (!empty($ml_status['files']) && is_array($ml_status['files'])): ?>
                                    <p><strong>Files:</strong></p>
                                    <ul>
                                        <?php foreach ($ml_status['files'] as $f): ?>
                                            <li><?= esc($f) ?></li>
                                        <?php endforeach ?>
                                    </ul>
                                <?php endif ?>
                            <?php endif ?>
                        </div>
                        <a href="<?= base_url('dashboard') ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
                
                <script>
                (function(){
                    // Console logging for generate form
                    document.querySelector('form').addEventListener('submit', function(e) {
                        console.log('Form submitting to:', this.action);
                        console.log('Semester:', document.getElementById('semester').value);
                        console.log('School Year:', document.getElementById('school_year').value);
                    });

                    // Train button AJAX handler
                    var trainBtn = document.getElementById('trainBtn');
                    var trainResult = document.getElementById('trainResult');
                    trainBtn.addEventListener('click', function () {
                        if (!confirm('Train the ML model now? This will run the training script on the server.')) return;
                        trainBtn.disabled = true;
                        var originalText = trainBtn.innerHTML;
                        trainBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Training...';

                        // Build form data including CSRF token
                        var data = new FormData();
                        // If CSRF helpers exist, include token pair
                        try {
                            var csrfName = '<?= csrf_token() ?>';
                            var csrfHash = '<?= csrf_hash() ?>';
                            data.append(csrfName, csrfHash);
                        } catch (e) {
                            // ignore if helpers not available
                        }

                        fetch('<?= base_url('dashboard/train') ?>', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            body: data
                        }).then(function(resp){
                            return resp.json();
                        }).then(function(json){
                            trainBtn.disabled = false;
                            trainBtn.innerHTML = originalText;
                            if (json.success) {
                                var html = '<div class="alert alert-success">' + (json.message || 'Training completed') + '</div>';
                                if (json.accuracy !== null && typeof json.accuracy !== 'undefined') {
                                    html += '<p><strong>Accuracy:</strong> ' + (Math.round(json.accuracy * 10000)/100) + '%</p>';
                                }
                                if (json.trained_at) {
                                    html += '<p><strong>Trained at:</strong> ' + json.trained_at + '</p>';
                                }
                                if (json.files && json.files.length) {
                                    html += '<p><strong>Files:</strong><ul>' + json.files.map(function(f){ return '<li>' + f + '</li>'; }).join('') + '</ul></p>';
                                }
                                trainResult.innerHTML = html;
                            } else {
                                trainResult.innerHTML = '<div class="alert alert-danger">' + (json.message || 'Training failed') + '</div>';
                            }
                        }).catch(function(err){
                            trainBtn.disabled = false;
                            trainBtn.innerHTML = originalText;
                            trainResult.innerHTML = '<div class="alert alert-danger">Request failed: ' + (err.message || err) + '</div>';
                        });
                    });

                    // Live scan conflicts: runs on page load and when semester/year changes (debounced)
                    var conflictsResult = document.getElementById('conflictsResult');
                    function renderConflictsResult(json, sem, year) {
                        if (!json || !json.success) {
                            conflictsResult.innerHTML = '<div class="alert alert-danger">Failed to scan conflicts.</div>';
                            return;
                        }
                        var conflicts = json.conflicts || [];
                        if (conflicts.length === 0) {
                            conflictsResult.innerHTML = '<div class="alert alert-success">No conflicts found among active schedules for ' + sem + ' ' + year + '.</div>';
                            // Still render workload summary even when there are no conflicts
                            if (json && json.workload) {
                                renderWorkloadResult(json.workload, json.workload_summary || {}, sem, year);
                            }
                            return;
                        }
                        var html = '<div class="list-group">';
                        conflicts.forEach(function(c){
                            var title = '';
                            if (c.type === 'teacher') title = 'Teacher conflict: ' + (c.teacher_name || c.teacher_id);
                            else if (c.type === 'room') title = 'Room conflict: ' + (c.room_name || c.room_id);
                            else if (c.type === 'section') title = 'Section conflict: ' + (c.section_name || c.section_id);

                            html += '<div class="list-group-item">';
                            html += '<div><strong>' + title + '</strong></div>';
                            html += '<div class="small text-muted">' + (c.day || '') + ' • ' + (c.time || '') + '</div>';
                            html += '<div class="mt-1 small">Schedules: ' + (c.schedules ? c.schedules.join(', ') : '') + '</div>';
                            html += '</div>';
                        });
                        html += '</div>';
                        conflictsResult.innerHTML = html;
                        // Also render workload if provided
                        if (json && json.workload) {
                            renderWorkloadResult(json.workload, json.workload_summary || {}, sem, year);
                        }
                    }

                    function renderWorkloadResult(list, summary, sem, year) {
                        var el = document.getElementById('workloadResult');
                        if (!el) return;
                        if (!list || list.length === 0) {
                            el.innerHTML = '<div class="alert alert-info">No workload data available.</div>';
                            return;
                        }

                        // Simple per-teacher list: only schedule count
                        var html = '<div class="list-group mt-2">';
                        list.forEach(function(w){
                            html += '<div class="list-group-item">';
                            html += '<div><strong>' + (w.teacher_name || w.teacher_id) + '</strong></div>';
                            html += '<div class="small text-muted">Schedules: ' + (w.schedules ? w.schedules.length : 0) + '</div>';
                            html += '</div>';
                        });
                        html += '</div>';

                        // Overall summary: show average assigned and a fairness label
                        var overloaded = summary.overloaded || 0;
                        var underloaded = summary.underloaded || 0;
                        var avgAssigned = summary.avg_sessions || summary.avg_assigned || null;
                        var totalTeachers = summary.total_teachers || list.length || (overloaded + underloaded) || 0;

                        // Determine fairness label
                        var fairnessLabel = 'Fair';
                        if (overloaded === 0 && underloaded === 0) {
                            fairnessLabel = 'Very fair';
                        } else {
                            var diff = Math.abs(overloaded - underloaded);
                            var denom = totalTeachers || (overloaded + underloaded) || 1;
                            var ratio = diff / denom;
                            if (ratio <= 0.10) fairnessLabel = 'Very fair';
                            else if (ratio <= 0.30) fairnessLabel = 'Fair';
                            else fairnessLabel = 'Poorly fair';
                        }

                        var avgText = '';
                        if (avgAssigned !== null && typeof avgAssigned !== 'undefined') {
                            // round to 2 decimals for display
                            var avgDisplay = Math.round(avgAssigned * 100) / 100;
                            avgText = '<div class="small text-muted">Average assigned: ' + avgDisplay + ' sessions</div>';
                        }

                        var overallHtml = '<div class="alert alert-info mt-3">'
                            + '<strong>Overall fairness:</strong> ' + fairnessLabel
                            + (avgText ? '<div class="mt-1">' + avgText + '</div>' : '')
                            + '</div>';

                        el.innerHTML = html + overallHtml;
                    }

                    var scanTimeout = null;
                    function scanConflictsLive() {
                        var semesterEl = document.getElementById('semester');
                        var yearEl = document.getElementById('school_year');
                        var sem = semesterEl ? semesterEl.value : 'First Semester';
                        var year = yearEl ? yearEl.value : '';

                        // show a subtle loading indicator
                        conflictsResult.innerHTML = '<div class="text-muted small"><i class="fas fa-spinner fa-spin"></i> Scanning active schedules...</div>';

                        var url = '<?= base_url('schedules/scanConflicts') ?>?semester=' + encodeURIComponent(sem) + '&school_year=' + encodeURIComponent(year);
                        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(function(resp){ return resp.json(); })
                            .then(function(json){ renderConflictsResult(json, sem, year); })
                            .catch(function(err){ conflictsResult.innerHTML = '<div class="alert alert-danger">Scan failed: ' + (err.message || err) + '</div>'; });
                    }

                    // Debounce helper
                    function scheduleScan() {
                        if (scanTimeout) clearTimeout(scanTimeout);
                        scanTimeout = setTimeout(scanConflictsLive, 350);
                    }

                    // Run on page load
                    scheduleScan();

                    // Run when semester or school_year change
                    var semesterEl = document.getElementById('semester');
                    var yearEl = document.getElementById('school_year');
                    if (semesterEl) semesterEl.addEventListener('change', scheduleScan);
                    if (yearEl) yearEl.addEventListener('input', scheduleScan);
                })();
                </script>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="fas fa-lightbulb"></i> How It Works</h6>
            </div>
            <div class="card-body">
                <ol class="ps-3">
                    <li class="mb-2">AI analyzes historical schedule data</li>
                    <li class="mb-2">Identifies successful patterns and preferences</li>
                    <li class="mb-2">Generates optimized schedule suggestions</li>
                    <li class="mb-2">Validates for conflicts and constraints</li>
                    <li class="mb-2">Creates draft schedules for review</li>
                </ol>
                
                <div class="alert alert-warning mb-0">
                    <small><i class="fas fa-exclamation-triangle"></i> Generated schedules will be in <strong>DRAFT</strong> status. Review and activate them from the Schedules page.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

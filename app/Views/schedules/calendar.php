<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-table"></i> Schedule Calendar</h1>
        <p class="text-muted">Weekly schedule overview</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">
            <i class="fas fa-list"></i> List View
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="<?= base_url('schedules/calendar') ?>" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Semester</label>
                <select class="form-select" name="semester">
                    <option value="First Semester" <?= $semester == 'First Semester' ? 'selected' : '' ?>>First Semester</option>
                    <option value="Second Semester" <?= $semester == 'Second Semester' ? 'selected' : '' ?>>Second Semester</option>
                    <option value="Summer" <?= $semester == 'Summer' ? 'selected' : '' ?>>Summer</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">School Year</label>
                <input type="text" class="form-control" name="school_year" value="<?= esc($school_year) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Calendar -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-primary">
                    <tr>
                        <th style="width: 100px;">Time</th>
                        <th>Monday</th>
                        <th>Tuesday</th>
                        <th>Wednesday</th>
                        <th>Thursday</th>
                        <th>Friday</th>
                        <th>Saturday</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    foreach ($timeSlots as $time): 
                    ?>
                    <tr>
                        <td class="fw-bold text-center align-middle">
                            <?= date('g:i A', strtotime($time)) ?>
                        </td>
                        <?php foreach ($days as $day): ?>
                        <td style="min-width: 150px;">
                            <?php 
                            if (isset($calendar[$day][$time])): 
                                foreach ($calendar[$day][$time] as $schedule):
                            ?>
                            <div class="card mb-2 schedule-card">
                                <div class="schedule-top">
                                    <div class="schedule-subject"><?= esc($schedule['subject_code'] ?? $schedule['subject_name'] ?? '') ?></div>
                                </div>
                                <div class="card-body p-2">
                                    <div class="schedule-content">
                                        <?php
                                            $sectionName = $schedule['section_name'] ?? $schedule['section'] ?? $schedule['section_id'] ?? null;
                                            $sectionLevel = $schedule['level'] ?? $schedule['section_level'] ?? null;
                                            $sectionProgram = $schedule['program'] ?? $schedule['section_program'] ?? null;
                                            $metaParts = [];
                                            if (!empty($sectionName)) $metaParts[] = $sectionName;
                                            if (!empty($sectionLevel)) $metaParts[] = $sectionLevel;
                                            if (!empty($sectionProgram)) $metaParts[] = $sectionProgram;
                                            $metaLine = implode(' • ', $metaParts);
                                        ?>
                                        <div class="fw-bold small mb-1"><?= esc($schedule['subject_code'] ?? $schedule['subject_name'] ?? '') ?></div>
                                        <?php if (!empty($metaLine)): ?>
                                            <div class="schedule-meta small text-muted"><?= esc($metaLine) ?></div>
                                        <?php endif; ?>
                                        <div class="schedule-room small text-muted mb-1"><?= esc($schedule['room_number'] ?? '') ?></div>
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($schedule['ai_generated'])): ?>
                                                <span class="ai-pill">AI</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
    .table-responsive {
        max-height: 800px;
        overflow-y: auto;
    }
    .table thead th {
        position: sticky;
        top: 0;
        background-color: #fff;
        z-index: 10;
    }
    /* Make calendar cells use fixed table layout so columns don't expand
       and allow schedule cards to wrap vertically instead of forcing horizontal scroll. */
    .table {
        table-layout: fixed;
        width: 100%;
    }
    .table td, .table th {
        overflow-wrap: break-word;
        word-wrap: break-word;
        hyphens: auto;
        vertical-align: top;
    }

    /* Schedule meta: allow wrapping and multiple lines (no forced single-line truncation) */
    .schedule-meta {
        font-size: 0.85rem;
        color: #6b7280; /* muted */
        white-space: normal;
        overflow: visible;
        display: block;
        line-height: 1.15;
        margin-bottom: 2px;
        max-width: 100%;
    }
    .schedule-room {
        display: block;
        font-size: 0.85rem;
        color: #6b7280;
    }

    /* Make the card inside the table cell fill the available width and wrap vertically */
    td > .card {
        width: 100%;
        max-width: 100%;
        white-space: normal;
    }

    /* Modern schedule card visuals */
    .schedule-card {
        border: none;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 6px 18px rgba(16, 24, 40, 0.06);
        background: #fff;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .schedule-card:hover { transform: translateY(-4px); box-shadow: 0 10px 30px rgba(16,24,40,0.12); }

    .schedule-top {
        padding: 8px 10px;
        background: linear-gradient(90deg, #6d28d9 0%, #06b6d4 100%);
    }
    .schedule-subject {
        color: white;
        font-weight: 700;
        font-size: 0.95rem;
        line-height: 1;
    }
    .schedule-content { padding: 6px 10px 10px 10px; }

    .ai-pill {
        display: inline-block;
        background: linear-gradient(90deg,#ec4899,#8b5cf6);
        color: white;
        padding: 4px 8px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        box-shadow: 0 4px 8px rgba(139,92,246,0.12);
    }

    /* Smaller text adjustments for compactness */
    .schedule-card .small { font-size: 0.78rem; }
</style>
<?= $this->endSection() ?>

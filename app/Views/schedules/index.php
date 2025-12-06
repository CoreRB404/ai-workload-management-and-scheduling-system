<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-calendar-alt"></i> Schedules</h1>
        <p class="text-muted">Manage and view all schedules</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('schedules/create') ?>" class="btn btn-primary">
            <i class="fas fa-plus"></i> Create Schedule
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="<?= base_url('schedules') ?>" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Semester</label>
                <select class="form-select" name="semester">
                    <option value="First Semester" <?= $semester == 'First Semester' ? 'selected' : '' ?>>First Semester</option>
                    <option value="Second Semester" <?= $semester == 'Second Semester' ? 'selected' : '' ?>>Second Semester</option>
                    <option value="Summer" <?= $semester == 'Summer' ? 'selected' : '' ?>>Summer</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">School Year</label>
                <input type="text" class="form-control" name="school_year" value="<?= esc($school_year) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="active" <?= $status == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="draft" <?= $status == 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="archived" <?= $status == 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Actions -->
<?php if ($status == 'draft' && count($schedules) > 0): ?>
<div class="card mb-4">
    <div class="card-body">
        <form method="post" action="<?= base_url('schedules/activate') ?>" class="d-inline">
            <input type="hidden" name="semester" value="<?= esc($semester) ?>">
            <input type="hidden" name="school_year" value="<?= esc($school_year) ?>">
            <button type="submit" class="btn btn-success" onclick="return confirm('Activate all draft schedules?')">
                <i class="fas fa-check"></i> Activate All Draft Schedules
            </button>
        </form>
        <form method="post" action="<?= base_url('schedules/optimize') ?>" class="d-inline ms-2">
            <input type="hidden" name="semester" value="<?= esc($semester) ?>">
            <input type="hidden" name="school_year" value="<?= esc($school_year) ?>">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-brain"></i> Optimize with AI
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Schedules Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Teacher</th>
                        <th>Subject</th>
                        <th>Section</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>AI</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($schedules) > 0): ?>
                        <?php foreach ($schedules as $schedule): ?>
                        <tr>
                            <td><?= esc($schedule['day_of_week']) ?></td>
                            <td>
                                <?= date('g:i A', strtotime($schedule['start_time'])) ?> - 
                                <?= date('g:i A', strtotime($schedule['end_time'])) ?>
                            </td>
                            <td><?= esc($schedule['first_name'] . ' ' . $schedule['last_name']) ?></td>
                            <td>
                                <strong><?= esc($schedule['subject_code']) ?></strong><br>
                                <small class="text-muted"><?= esc($schedule['subject_name']) ?></small>
                            </td>
                            <td>
                                <?= esc($schedule['section_name']) ?><br>
                                <small class="text-muted"><?= esc($schedule['level']) ?></small>
                            </td>
                            <td><?= esc($schedule['room_number']) ?></td>
                            <td>
                                <?php if ($schedule['status'] == 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php elseif ($schedule['status'] == 'draft'): ?>
                                    <span class="badge bg-warning">Draft</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Archived</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($schedule['ai_generated']): ?>
                                    <span class="ai-badge" title="Confidence: <?= $schedule['confidence_score'] ?>%">
                                        AI <?= round($schedule['confidence_score']) ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Manual</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= base_url('schedules/view/' . $schedule['id']) ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?= base_url('schedules/delete/' . $schedule['id']) ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this schedule?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No schedules found</p>
                                <a href="<?= base_url('dashboard/generate') ?>" class="btn btn-primary">
                                    <i class="fas fa-robot"></i> Generate with AI
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

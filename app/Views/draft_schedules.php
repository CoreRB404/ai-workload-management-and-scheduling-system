<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col-md-6">
        <h1><i class="fas fa-file-alt"></i> Draft Schedules</h1>
        <p class="text-muted"><?= esc($semester) ?> - <?= esc($school_year) ?></p>
    </div>
    <div class="col-md-6 text-end">
        <span class="badge bg-info fs-5">Total Drafts: <?= $total_drafts ?></span>
    </div>
</div>

<?php if ($total_drafts > 0): ?>
    <div class="card mb-4">
        <div class="card-body">
            <form action="<?= site_url('dashboard/activate-drafts') ?>" method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to activate all draft schedules? This will move them to active schedules.')">
                <?= csrf_field() ?>
                <input type="hidden" name="semester" value="<?= esc($semester) ?>">
                <input type="hidden" name="school_year" value="<?= esc($school_year) ?>">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check-circle"></i> Activate All Drafts
                </button>
            </form>

            <form action="<?= site_url('dashboard/delete-drafts') ?>" method="post" class="d-inline ms-2" onsubmit="return confirm('Are you sure you want to delete all draft schedules? This action cannot be undone.')">
                <?= csrf_field() ?>
                <input type="hidden" name="semester" value="<?= esc($semester) ?>">
                <input type="hidden" name="school_year" value="<?= esc($school_year) ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Delete All Drafts
                </button>
            </form>
        </div>
    </div>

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
                            <th>AI</th>
                            <th>Confidence</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($drafts as $draft): ?>
                            <tr>
                                <td><?= esc($draft['day_of_week']) ?></td>
                                <td>
                                    <?= date('g:i A', strtotime($draft['start_time'])) ?> - 
                                    <?= date('g:i A', strtotime($draft['end_time'])) ?>
                                </td>
                                <td>
                                    <i class="fas fa-user"></i>
                                    <?= esc($draft['teacher_name'] ?? 'N/A') ?>
                                </td>
                                <td>
                                    <i class="fas fa-book"></i>
                                    <?= esc($draft['subject_name'] ?? 'N/A') ?>
                                </td>
                                <td>
                                    <i class="fas fa-users"></i>
                                    <?= esc($draft['section_name'] ?? 'N/A') ?>
                                </td>
                                <td>
                                    <i class="fas fa-door-open"></i>
                                    <?= esc($draft['room_name'] ?? 'N/A') ?>
                                </td>
                                <td>
                                    <?php if ($draft['ai_generated']): ?>
                                        <span class="ai-badge">
                                            AI
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Manual</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($draft['confidence_score']): ?>
                                        <span class="ai-badge" title="Confidence: <?= round($draft['confidence_score']) ?>%">
                                            <?= round($draft['confidence_score']) ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
            <p class="text-muted">No draft schedules found for <?= esc($semester) ?> - <?= esc($school_year) ?>.</p>
            <a href="<?= site_url('dashboard/generate') ?>" class="btn btn-primary">
                <i class="fas fa-robot"></i> Generate AI Schedule
            </a>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

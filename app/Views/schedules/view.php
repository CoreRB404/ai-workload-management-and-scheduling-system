<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-eye"></i> Schedule Details</h1>
        <p class="text-muted">View details for this schedule</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('schedules') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Schedules
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <?php if (!empty($schedule)): ?>
            <div class="row">
                <div class="col-md-6">
                    <h5>Teacher</h5>
                    <p><?= esc($schedule['first_name'] . ' ' . $schedule['last_name']) ?></p>

                    <h5>Subject</h5>
                    <p><strong><?= esc($schedule['subject_code']) ?></strong> - <?= esc($schedule['subject_name']) ?></p>

                    <h5>Section</h5>
                    <p><?= esc($schedule['section_name']) ?> (<?= esc($schedule['level']) ?>)</p>
                </div>
                <div class="col-md-6">
                    <h5>Room</h5>
                    <p><?= esc($schedule['room_number']) ?> - <?= esc($schedule['building'] ?? '') ?></p>

                    <h5>When</h5>
                    <p><?= esc($schedule['day_of_week']) ?>, <?= date('g:i A', strtotime($schedule['start_time'])) ?> - <?= date('g:i A', strtotime($schedule['end_time'])) ?></p>

                    <h5>Status</h5>
                    <p>
                        <?php if ($schedule['status'] == 'active'): ?>
                            <span class="badge bg-success">Active</span>
                        <?php elseif ($schedule['status'] == 'draft'): ?>
                            <span class="badge bg-warning">Draft</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Archived</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <hr>
            <div class="mt-3">
                <?php $userRole = session()->get('user_role') ?? 'guest'; ?>
                <?php if (in_array($userRole, ['admin', 'program_chair'])): ?>
                    <a href="<?= base_url('schedules/edit/' . $schedule['id']) ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="<?= base_url('schedules/delete/' . $schedule['id']) ?>" class="btn btn-danger" onclick="return confirm('Delete this schedule?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="text-muted">Schedule not found.</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>


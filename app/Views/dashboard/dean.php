<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col">
        <h1><i class="fas fa-user-tie"></i> Dean Dashboard</h1>
        <p class="text-muted">Welcome, <?= esc($dean_name ?? 'Dean') ?> — overview of the department and scheduling tasks.</p>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Department Summary</h5>
                <ul>
                    <li>Total Teachers: <?= esc($total_teachers ?? 0) ?></li>
                    <li>Total Sections: <?= esc($total_sections ?? 0) ?></li>
                    <li>Active Schedules: <?= esc($active_schedules ?? 0) ?></li>
                </ul>
            </div>
        </div>
    </div>
    <!-- Pending AI Drafts card removed for Dean per request -->
</div>

<?= $this->endSection() ?>

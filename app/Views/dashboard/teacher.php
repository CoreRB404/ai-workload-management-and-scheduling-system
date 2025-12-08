<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-chalkboard-teacher"></i> Teacher Dashboard</h1>
        <p class="text-muted">Welcome, <?= esc($teacher_name ?? 'Teacher') ?></p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('teachers/schedule/' . (session()->get('teacher_id') ?? '')) ?>" class="btn btn-outline-primary me-2">
            <i class="fas fa-calendar-check"></i> My Schedule
        </a>
        <a href="<?= base_url('schedules/request') ?>" class="btn btn-outline-secondary">
            <i class="fas fa-envelope-open-text"></i> Request Schedule
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card p-4">
            <p class="mb-0 text-muted">Use the buttons above to view your schedule or request a schedule change.</p>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

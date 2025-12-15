<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-user-tie text-primary"></i> Dean Dashboard</h1>
        <p class="text-muted mb-0">Welcome, <?= esc($dean_name ?? 'Dean') ?> — department overview</p>
    </div>
    <div>
        <a href="<?= base_url('schedules/calendar') ?>" class="btn btn-outline-primary">Open Calendar</a>
    </div>
</div>

<div class="row gx-3 gy-3">
    <div class="col-12 col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex">
                <div class="me-3 align-self-center">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width:56px;height:56px;font-size:20px">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="text-muted small">Total Teachers</div>
                    <div class="h4 mb-0"><?= number_format($total_teachers ?? 0) ?></div>
                    <div class="small text-muted">Active teachers in the department</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex">
                <div class="me-3 align-self-center">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width:56px;height:56px;font-size:20px">
                        <i class="fas fa-layer-group"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="text-muted small">Total Sections</div>
                    <div class="h4 mb-0"><?= number_format($total_sections ?? 0) ?></div>
                    <div class="small text-muted">Course sections under your department</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex">
                <div class="me-3 align-self-center">
                    <div class="rounded-circle bg-warning text-white d-flex align-items-center justify-content-center" style="width:56px;height:56px;font-size:20px">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="text-muted small">Active Schedules</div>
                    <div class="h4 mb-0"><?= number_format($active_schedules ?? 0) ?></div>
                    <div class="small text-muted">Currently active schedules</div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="row mt-3 gx-3">
    <div class="col-12 col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex">
                <div class="me-3 align-self-center">
                    <div class="rounded-circle bg-info text-white d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:18px">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="text-muted small">Total Subjects</div>
                    <div class="h5 mb-0"><?= number_format($total_subjects ?? 0) ?></div>
                    <div class="small text-muted">All subjects in the system</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex">
                <div class="me-3 align-self-center">
                    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:18px">
                        <i class="fas fa-door-open"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="text-muted small">Total Rooms</div>
                    <div class="h5 mb-0"><?= number_format($total_rooms ?? 0) ?></div>
                    <div class="small text-muted">Available rooms configured</div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="row mt-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="mb-2">Pending Drafts</h5>
                <p class="text-muted mb-0">Draft schedules awaiting review for the selected semester/year: <strong><?= number_format($pending_drafts ?? 0) ?></strong></p>
            </div>
        </div>
    </div>
</div>



<?= $this->endSection() ?>

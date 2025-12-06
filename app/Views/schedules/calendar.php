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
                            <div class="card mb-2 border-primary">
                                <div class="card-body p-2">
                                    <small>
                                        <strong><?= esc($schedule['subject_code']) ?></strong><br>
                                        <?= esc($schedule['section_name']) ?><br>
                                        <span class="text-muted"><?= esc($schedule['room_number']) ?></span><br>
                                        <?php if ($schedule['ai_generated']): ?>
                                            <span class="ai-badge">AI</span>
                                        <?php endif; ?>
                                    </small>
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
</style>
<?= $this->endSection() ?>

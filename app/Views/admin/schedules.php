<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<div class="d-flex align-items-center">
			<h2 class="mb-0 me-3"><i class="fas fa-calendar-alt me-2 text-warning"></i>
				<?php if (isset($current_view) && $current_view === 'all'): ?>
					All Schedules
				<?php else: ?>
					Today's Schedules (<?= isset($today) ? esc($today) : date('l') ?>)
				<?php endif; ?>
			</h2>
			<div class="btn-group ms-2" role="group">
				<a href="<?= base_url('admin/schedules?view=today') ?>" class="btn btn-outline-primary<?= (!isset($current_view) || $current_view === 'today') ? ' active' : '' ?>">Today</a>
				<a href="<?= base_url('admin/schedules?view=all') ?>" class="btn btn-outline-secondary<?= (isset($current_view) && $current_view === 'all') ? ' active' : '' ?>">All</a>
			</div>
		</div>
		<a href="<?= base_url('admin/add-schedule') ?>" class="btn btn-gradient px-4 py-2 fw-bold"><i class="fas fa-plus me-2"></i>Add Schedule</a>
		<a href="<?= base_url('admin/export-schedules') ?>" class="btn btn-success px-4 py-2 fw-bold ms-2"><i class="fas fa-file-excel me-2"></i>Export XLSX</a>
	</div>

	<!-- Schedule Summary -->
	<div class="row mb-4">
		<div class="col-md-4">
			<div class="glass-card text-center p-3 mb-2">
				<div class="mb-2"><i class="fas fa-list fa-2x text-primary"></i></div>
				<div class="fw-bold text-muted">Total Schedules</div>
				<div class="display-6 fw-bold text-primary"><?= isset($schedule_count) ? esc($schedule_count) : (isset($schedules) ? count($schedules) : 0) ?></div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="glass-card text-center p-3 mb-2">
				<div class="mb-2"><i class="fas fa-check-circle fa-2x text-success"></i></div>
				<div class="fw-bold text-muted">Scheduled</div>
				<div class="display-6 fw-bold text-success"><?= isset($scheduled_count) ? esc($scheduled_count) : (isset($schedules) ? count($schedules) : 0) ?></div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="glass-card text-center p-3 mb-2">
				<div class="mb-2"><i class="fas fa-exclamation-triangle fa-2x text-warning"></i></div>
				<div class="fw-bold text-muted">Unscheduled</div>
				<div class="display-6 fw-bold text-warning"><?= isset($unscheduled_count) ? esc($unscheduled_count) : 0 ?></div>
			</div>
		</div>
	</div>

	<!-- Card Grid View -->
	<div class="row g-4">
		<?php if (!empty($schedules)): ?>
			<?php foreach ($schedules as $schedule): ?>
				<div class="col-md-6 col-lg-4">
					<div class="glass-card p-4 h-100 d-flex flex-column justify-content-between position-relative">
						<div class="mb-3">
							<div class="d-flex align-items-center mb-2">
								<i class="fas fa-chalkboard fa-lg text-info me-2"></i>
								<span class="fw-bold fs-5 text-dark"><?= esc($schedule['class_name']) ?></span>
							</div>
							<div class="mb-2">
								<span class="badge bg-light text-dark me-2"><i class="fas fa-user me-1"></i><?= esc($schedule['teacher_name']) ?></span>
								<span class="badge bg-success bg-opacity-10 text-success me-2"><i class="fas fa-door-open me-1"></i><?= esc($schedule['room_name']) ?></span>
							</div>
							<div class="mb-2">
								<span class="badge bg-primary bg-opacity-10 text-primary me-2"><i class="fas fa-calendar-day me-1"></i><?= isset($schedule['day_of_week']) ? esc($schedule['day_of_week']) : 'N/A' ?></span>
								<span class="badge bg-info bg-opacity-10 text-info"><i class="fas fa-clock me-1"></i><?= isset($schedule['time_slot']) ? esc($schedule['time_slot']) : 'N/A' ?></span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mt-auto">
							<span class="badge bg-success bg-opacity-10 text-success px-3 py-2"><i class="fas fa-check-circle me-1"></i>Scheduled</span>
							<div>
								<a href="<?= base_url('admin/edit-schedule/' . $schedule['schedule_id']) ?>" class="btn btn-sm btn-warning me-1"><i class="fas fa-edit"></i></a>
								<a href="<?= base_url('admin/delete-schedule/' . $schedule['schedule_id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this schedule?')"><i class="fas fa-trash"></i></a>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		<?php else: ?>
			<div class="col-12">
				<div class="glass-card p-4 text-center">
					<i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
					<h5 class="text-muted">No schedules found.</h5>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>
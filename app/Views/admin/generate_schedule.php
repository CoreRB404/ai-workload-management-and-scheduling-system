<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<h2 class="mb-4"><i class="fas fa-robot me-2 text-info"></i>Generate AI Schedule</h2>
	<div class="glass-card mb-4 p-4">
		<form method="post" action="<?= base_url('admin/generate-schedule') ?>">
			<div class="row mb-3">
				<div class="col-md-6">
					<label for="schedule_scope" class="form-label fw-bold">Schedule Scope</label>
					<select class="form-select" id="schedule_scope" name="schedule_scope">
						<option value="semester">Whole Semester</option>
						<option value="today">Today Only (<?= date('l') ?>)</option>
					</select>
				</div>
				<div class="col-md-6 d-flex align-items-end">
					<div class="form-check mb-3 ms-3">
						<input class="form-check-input" type="checkbox" name="clear_existing" value="1" id="clear_existing">
						<label class="form-check-label" for="clear_existing">
							Clear existing schedules before generating
						</label>
					</div>
				</div>
			</div>
			<button type="submit" class="btn btn-gradient btn-lg px-4 py-2 fw-bold">
				<i class="fas fa-magic me-2"></i>Run AI Scheduler
			</button>
		</form>

		<?php if (session()->getFlashdata('ai_result_details')): ?>
			<div class="alert alert-info mt-4">
				<h5 class="mb-2"><i class="fas fa-info-circle me-2"></i>AI Scheduling Insights & Conflicts</h5>
				<?= session()->getFlashdata('ai_result_details') ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="glass-card mb-4 p-4">
		<h4 class="mb-3"><i class="fas fa-exclamation-circle me-2 text-warning"></i>Unscheduled Classes</h4>
		<?php if (!empty($unscheduled_classes)): ?>
			<ul class="list-group list-group-flush">
				<?php foreach ($unscheduled_classes as $class): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($class['class_name']) ?></span>
						<span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($class['subject']) ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else: ?>
			<p class="text-muted">All classes are scheduled.</p>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>
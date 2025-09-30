<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<h2 class="mb-4"><i class="fas fa-robot me-2 text-info"></i>Generate AI Schedule</h2>
	<div class="glass-card mb-4 p-4">
<!-- Analyze/Balance/Suggest Buttons -->
<div class="mb-4 text-end d-flex flex-wrap gap-2 justify-content-end">
	<form method="get" action="" class="d-inline">
		<button type="submit" name="analyze_load" value="1" class="btn btn-outline-primary btn-lg fw-bold">
			<i class="fas fa-search me-2"></i>Analyze Teacher Load
		</button>
	</form>
	<button type="button" class="btn btn-warning btn-lg fw-bold" onclick="document.getElementById('manual-suggestion').classList.toggle('d-none')">
		<i class="fas fa-lightbulb me-2"></i>Show Manual Balancing Suggestions
	</button>
</div>
<!-- Manual Suggestion Section (hidden by default) -->
<div id="manual-suggestion" class="alert alert-warning d-none mb-4">
	<strong>Manual Balancing Suggestions:</strong>
	<div class="mb-0">
		<?= !empty($ai_suggestion) ? esc($ai_suggestion) : 'No specific suggestions at this time.' ?>
	</div>
</div>
<?php if (!empty($analyze_load)): ?>
	<?php if (!empty($ai_sentence)): ?>
		<div class="alert alert-primary mb-2 fw-bold">
			<i class="fas fa-robot me-2"></i><?= esc($ai_sentence) ?>
		</div>
	<?php endif; ?>
	<?php if (!empty($ai_suggestion)): ?>
		<div class="alert alert-info mb-4">
			<i class="fas fa-lightbulb me-2"></i><?= esc($ai_suggestion) ?>
		</div>
	<?php endif; ?>
	<?php if (!empty($unscheduled_teachers)): ?>
		<div class="glass-card mb-4 p-4">
			<h4 class="mb-3"><i class="fas fa-user-times me-2 text-danger"></i>Unscheduled Teachers</h4>
			<ul class="list-group list-group-flush">
				<?php foreach ($unscheduled_teachers as $teacher): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
						<span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($teacher['email']) ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
	<?php if (!empty($overloaded_teachers)): ?>
		<div class="glass-card mb-4 p-4">
			<h4 class="mb-3"><i class="fas fa-exclamation-triangle me-2 text-danger"></i>Overloaded Teachers</h4>
			<ul class="list-group list-group-flush">
				<?php foreach ($overloaded_teachers as $teacher): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
						<span class="badge bg-danger bg-opacity-10 text-danger ms-2">Workload: <?= esc($teacher['workload']) ?> / Max: <?= esc($teacher['max']) ?> hrs</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
	<?php if (!empty($underloaded_teachers)): ?>
		<div class="glass-card mb-4 p-4">
			<h4 class="mb-3"><i class="fas fa-balance-scale me-2 text-info"></i>Underloaded Teachers</h4>
			<ul class="list-group list-group-flush">
				<?php foreach ($underloaded_teachers as $teacher): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
						<span class="badge bg-info bg-opacity-10 text-info ms-2">Workload: <?= esc($teacher['workload']) ?> / Max: <?= esc($teacher['max']) ?> hrs</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
<?php endif; ?>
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

<?php $unscheduledTeachers = session()->getFlashdata('unscheduled_teachers'); ?>
<?php if (!empty($unscheduledTeachers)): ?>
	<div class="glass-card mb-4 p-4">
		<h4 class="mb-3"><i class="fas fa-user-times me-2 text-danger"></i>Unscheduled Teachers</h4>
		<ul class="list-group list-group-flush">
			<?php foreach ($unscheduledTeachers as $teacher): ?>
				<li class="list-group-item bg-transparent">
					<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
					<span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($teacher['email']) ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>
<?= $this->endSection() ?>
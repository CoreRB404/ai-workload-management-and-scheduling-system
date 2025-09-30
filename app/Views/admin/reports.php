<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<h2 class="mb-4"><i class="fas fa-chart-bar me-2 text-primary"></i>Reports & Analytics</h2>
	<div class="row mb-4">
		<div class="col-md-4">
			<div class="glass-card text-center p-4 mb-3">
				<h5 class="card-title text-muted">Total Teachers</h5>
				<p class="display-6 fw-bold text-primary"><?= isset($schedule_stats['total_teachers']) ? esc($schedule_stats['total_teachers']) : 0 ?></p>
			</div>
		</div>
		<div class="col-md-4">
			<div class="glass-card text-center p-4 mb-3">
				<h5 class="card-title text-muted">Total Classes</h5>
				<p class="display-6 fw-bold text-info"><?= isset($schedule_stats['total_classes']) ? esc($schedule_stats['total_classes']) : 0 ?></p>
			</div>
		</div>
		<div class="col-md-4">
			<div class="glass-card text-center p-4 mb-3">
				<h5 class="card-title text-muted">Total Schedules</h5>
				<p class="display-6 fw-bold text-success"><?= isset($schedule_stats['total_schedules']) ? esc($schedule_stats['total_schedules']) : 0 ?></p>
			</div>
		</div>
	</div>
	<div class="glass-card mb-4 p-4">
		<h5 class="card-title mb-3"><i class="fas fa-door-open me-2 text-success"></i>Room Utilization</h5>
		<?php if (!empty($room_utilization)): ?>
			<ul class="list-group list-group-flush">
				<?php foreach ($room_utilization as $room): ?>
					<li class="list-group-item d-flex justify-content-between align-items-center bg-transparent">
						<span class="fw-bold text-dark"><?= esc($room['room_name']) ?></span>
						<span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 ms-2"><?= isset($room['usage']) ? esc($room['usage']) . '%' : 'N/A' ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else: ?>
			<p class="text-muted">No room utilization data available.</p>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>
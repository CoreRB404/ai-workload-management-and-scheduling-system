<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row">
	<div class="col">
		<h1><i class="fas fa-user-shield"></i> Program Chair Dashboard</h1>
		<p class="text-muted">Welcome, <?= esc($user_email ?? 'Program Chair') ?> — overview of your program.</p>
	</div>
</div>

<div class="row mt-3">
	<div class="col-md-6">
		<div class="card">
			<div class="card-body">
				<h5 class="card-title">Program Overview</h5>
				<ul>
					<li>Total Sections: <?= esc($total_sections ?? 0) ?></li>
					<li>Active Schedules: <?= esc($active_schedules ?? 0) ?></li>
				</ul>
			</div>
		</div>
	</div>
</div>

<?= $this->endSection() ?>

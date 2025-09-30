<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<h2 class="mb-0"><i class="fas fa-book me-2 text-info"></i>Classes Management</h2>
		<a href="<?= base_url('admin/add-class') ?>" class="btn btn-gradient px-4 py-2 fw-bold"><i class="fas fa-plus me-2"></i>Add Class</a>
	</div>

	<div class="row g-4">
		<?php if (!empty($classes)): ?>
			<?php foreach ($classes as $class): ?>
				<div class="col-md-6 col-lg-4">
					<div class="glass-card p-4 h-100 d-flex flex-column justify-content-between position-relative">
						<div class="mb-3">
							<div class="d-flex align-items-center mb-2">
								<i class="fas fa-chalkboard fa-lg text-primary me-2"></i>
								<span class="fw-bold fs-5 text-dark"><?= esc($class['class_name']) ?></span>
							</div>
							<div class="mb-2">
								<span class="badge bg-light text-dark me-2"><i class="fas fa-book-open me-1"></i><?= esc($class['subject']) ?></span>
								<span class="badge bg-info bg-opacity-10 text-info me-2"><i class="fas fa-clock me-1"></i><?= esc($class['hours_per_week']) ?> hrs</span>
								<span class="badge bg-secondary bg-opacity-10 text-secondary"><i class="fas fa-clock me-1"></i><?= esc($class['preferred_time']) ?></span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mt-auto">
							<span class="badge bg-success bg-opacity-10 text-success px-3 py-2"><i class="fas fa-check-circle me-1"></i>Active</span>
							<div>
								<a href="<?= base_url('admin/edit-class/' . $class['class_id']) ?>" class="btn btn-sm btn-warning me-1"><i class="fas fa-edit"></i></a>
								<a href="<?= base_url('admin/delete-class/' . $class['class_id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this class?')"><i class="fas fa-trash"></i></a>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		<?php else: ?>
			<div class="col-12">
				<div class="glass-card p-4 text-center">
					<i class="fas fa-book-dead fa-3x text-muted mb-3"></i>
					<h5 class="text-muted">No classes found.</h5>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>
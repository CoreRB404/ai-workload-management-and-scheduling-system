<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<h2 class="mb-0"><i class="fas fa-door-open me-2 text-success"></i>Rooms Management</h2>
		<a href="<?= base_url('admin/add-room') ?>" class="btn btn-gradient px-4 py-2 fw-bold"><i class="fas fa-plus me-2"></i>Add Room</a>
	</div>

	<div class="row g-4">
		<?php if (!empty($rooms)): ?>
			<?php foreach ($rooms as $room): ?>
				<div class="col-md-6 col-lg-4">
					<div class="glass-card p-4 h-100 d-flex flex-column justify-content-between position-relative">
						<div class="mb-3">
							<div class="d-flex align-items-center mb-2">
								<i class="fas fa-door-open fa-lg text-success me-2"></i>
								<span class="fw-bold fs-5 text-dark"><?= esc($room['room_name']) ?></span>
							</div>
							<div class="mb-2">
								<span class="badge bg-light text-dark me-2"><i class="fas fa-users me-1"></i><?= esc($room['capacity']) ?></span>
								<span class="badge bg-success bg-opacity-10 text-success me-2"><i class="fas fa-cube me-1"></i><?= esc($room['type']) ?></span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mt-auto">
							<span class="badge bg-success bg-opacity-10 text-success px-3 py-2"><i class="fas fa-check-circle me-1"></i>Available</span>
							<div>
								<?php if (isset($room['room_id'])): ?>
									<a href="<?= base_url('admin/edit-room/' . $room['room_id']) ?>" class="btn btn-sm btn-warning me-1"><i class="fas fa-edit"></i></a>
									<a href="<?= base_url('admin/delete-room/' . $room['room_id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this room?')"><i class="fas fa-trash"></i></a>
								<?php else: ?>
									<span class="text-muted">N/A</span>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		<?php else: ?>
			<div class="col-12">
				<div class="glass-card p-4 text-center">
					<i class="fas fa-door-closed fa-3x text-muted mb-3"></i>
					<h5 class="text-muted">No rooms found.</h5>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
.professional-table {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
}
.table-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.5rem;
}
.search-bar {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 0;
}
.status-badge {
    font-size: 0.75rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
}
.action-buttons .btn {
    margin: 0 2px;
    padding: 0.4rem 0.8rem;
}
.table th {
    background: #f8f9fa;
    border-top: none;
    font-weight: 600;
    color: #495057;
    padding: 1rem 0.75rem;
}
.table td {
    padding: 1rem 0.75rem;
    vertical-align: middle;
}
.table tbody tr:hover {
    background-color: #f8f9fa;
    transition: all 0.2s ease;
}
</style>

<div class="fade-in">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<div>
			<h2 class="mb-1"><i class="fas fa-users-cog me-2 text-primary"></i>Manage Sections</h2>
			<p class="text-muted mb-0">Manage student sections and class codes</p>
		</div>
		<a href="<?= base_url('admin/add-section') ?>" class="btn btn-primary btn-lg">
			<i class="fas fa-plus me-2"></i>Add New Section
		</a>
	</div>

	<?php if (session()->getFlashdata('success')): ?>
		<div class="alert alert-success alert-dismissible fade show">
			<i class="fas fa-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>

	<?php if (session()->getFlashdata('error')): ?>
		<div class="alert alert-danger alert-dismissible fade show">
			<i class="fas fa-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>

	<div class="professional-table">
		<div class="table-header">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<h5 class="mb-1"><i class="fas fa-list me-2"></i>Sections List</h5>
					<p class="mb-0 opacity-75">Total: <?= count($sections) ?> sections</p>
				</div>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover mb-0">
				<thead>
					<tr>
						<th width="5%">#</th>
						<th width="20%">Section Code</th>
						<th width="15%">Year Level</th>
						<th width="15%">Course</th>
						<th width="10%">Section</th>
						<th width="15%">Student Count</th>
						<th width="10%">Status</th>
						<th width="10%">Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php $counter = 1; ?>
					<?php foreach ($sections as $section): ?>
					<tr>
						<td class="fw-bold text-muted"><?= $counter++ ?></td>
						<td>
							<div class="d-flex align-items-center">
								<div class="bg-primary bg-opacity-10 rounded p-2 me-3">
									<i class="fas fa-graduation-cap text-primary"></i>
								</div>
								<div>
									<div class="fw-bold text-dark"><?= esc($section['section_code']) ?></div>
								</div>
							</div>
						</td>
						<td>
							<span class="badge bg-info text-white">
								<i class="fas fa-layer-group me-1"></i>Year <?= esc($section['year_level']) ?>
							</span>
						</td>
						<td>
							<span class="badge bg-success text-white">
								<i class="fas fa-book me-1"></i><?= esc($section['course']) ?>
							</span>
						</td>
						<td>
							<span class="badge bg-warning text-dark">
								<i class="fas fa-users me-1"></i>Section <?= esc($section['section_letter']) ?>
							</span>
						</td>
						<td>
							<span class="badge bg-secondary text-white">
								<i class="fas fa-user-friends me-1"></i><?= esc($section['student_count']) ?> students
							</span>
						</td>
						<td class="text-center">
							<?php if ($section['status'] === 'active'): ?>
								<span class="badge bg-success text-white px-3 py-2">
									<i class="fas fa-check-circle me-1"></i>Active
								</span>
							<?php else: ?>
								<span class="badge bg-danger text-white px-3 py-2">
									<i class="fas fa-times-circle me-1"></i>Inactive
								</span>
							<?php endif; ?>
						</td>
						<td>
							<div class="action-buttons">
								<a href="<?= base_url('admin/edit-section/' . $section['section_id']) ?>" 
								   class="btn btn-warning btn-sm" 
								   data-bs-toggle="tooltip" 
								   title="Edit Section">
									<i class="fas fa-edit"></i>
								</a>
								<a href="<?= base_url('admin/delete-section/' . $section['section_id']) ?>" 
								   class="btn btn-danger btn-sm" 
								   data-bs-toggle="tooltip" 
								   title="Delete Section"
								   onclick="return confirm('Are you sure you want to delete this section?')">
									<i class="fas fa-trash"></i>
								</a>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if (empty($sections)): ?>
			<div class="text-center py-5">
				<i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
				<h5 class="text-muted">No sections found</h5>
				<p class="text-muted">Start by adding your first section.</p>
				<a href="<?= base_url('admin/add-section') ?>" class="btn btn-primary">
					<i class="fas fa-plus me-2"></i>Add Section
				</a>
			</div>
		<?php endif; ?>
	</div>
</div>

<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?= $this->endSection() ?>
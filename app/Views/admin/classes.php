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
			<h2 class="mb-1"><i class="fas fa-book me-2 text-info"></i>Classes Management</h2>
			<p class="text-muted mb-0">Manage and organize all academic classes</p>
		</div>
		<a href="<?= base_url('admin/add-class') ?>" class="btn btn-gradient px-4 py-2 fw-bold">
			<i class="fas fa-plus me-2"></i>Add New Class
		</a>
	</div>

	<div class="professional-table">
		<div class="table-header">
			<div class="row align-items-center">
				<div class="col-md-6">
					<h4 class="mb-0"><i class="fas fa-list-ul me-2"></i>All Classes</h4>
					<p class="mb-0 opacity-75">Total: <?= count($classes) ?> classes</p>
				</div>
				<div class="col-md-6">
					<div class="search-bar">
						<div class="input-group">
							<span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
							<input type="text" class="form-control border-0" id="searchClasses" placeholder="Search classes...">
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php if (!empty($classes)): ?>
		<div class="table-responsive">
			<table class="table table-hover mb-0" id="classesTable">
				<thead>
					<tr>
						<th width="5%">#</th>
						<th width="25%">Class Name</th>
						<th width="20%">Subject</th>
						<th width="15%">Hours/Week</th>
						<th width="15%">Preferred Time</th>
						<th width="10%">Status</th>
						<th width="10%">Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php $counter = 1; ?>
					<?php foreach ($classes as $class): ?>
					<tr>
						<td class="fw-bold text-muted"><?= $counter++ ?></td>
						<td>
							<div class="d-flex align-items-center">
								<div class="bg-primary bg-opacity-10 rounded p-2 me-3">
									<i class="fas fa-chalkboard text-primary"></i>
								</div>
								<div>
									<div class="fw-bold text-dark"><?= esc($class['class_name']) ?></div>
								</div>
							</div>
						</td>
						<td>
							<?php if (!empty($class['subject'])): ?>
								<span class="badge bg-light text-dark border">
									<i class="fas fa-book-open me-1"></i><?= esc($class['subject']) ?>
								</span>
							<?php else: ?>
								<span class="badge bg-secondary text-white">
									<i class="fas fa-question me-1"></i>No Subject
								</span>
							<?php endif; ?>
						</td>
						<td>
							<span class="badge bg-info text-white">
								<i class="fas fa-clock me-1"></i><?= esc($class['hours_per_week']) ?> hrs
							</span>
						</td>
						<td>
							<span class="badge bg-secondary text-white">
								<i class="fas fa-time me-1"></i><?= esc($class['preferred_time']) ?>
							</span>
						</td>
						<td class="text-center">
							<?php if (isset($class['schedule_count']) && $class['schedule_count'] > 0): ?>
								<span class="badge bg-success text-white px-3 py-2">
									<i class="fas fa-calendar-check me-1"></i>Scheduled (<?= $class['schedule_count'] ?>)
								</span>
							<?php else: ?>
								<span class="badge bg-warning text-dark px-3 py-2">
									<i class="fas fa-calendar-times me-1"></i>Unscheduled
								</span>
							<?php endif; ?>
						</td>
						<td>
							<div class="action-buttons">
								<a href="<?= base_url('admin/edit-class/' . $class['class_id']) ?>" 
								   class="btn btn-warning btn-sm" 
								   data-bs-toggle="tooltip" 
								   title="Edit Class">
									<i class="fas fa-edit"></i>
								</a>
								<a href="<?= base_url('admin/delete-class/' . $class['class_id']) ?>" 
								   class="btn btn-danger btn-sm" 
								   onclick="return confirm('Are you sure you want to delete this class?')"
								   data-bs-toggle="tooltip" 
								   title="Delete Class">
									<i class="fas fa-trash"></i>
								</a>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php else: ?>
		<div class="p-5 text-center">
			<div class="mb-4">
				<i class="fas fa-book-dead fa-4x text-muted"></i>
			</div>
			<h5 class="text-muted mb-3">No Classes Found</h5>
			<p class="text-muted mb-4">Start by adding your first class to the system.</p>
			<a href="<?= base_url('admin/add-class') ?>" class="btn btn-primary px-4">
				<i class="fas fa-plus me-2"></i>Add First Class
			</a>
		</div>
		<?php endif; ?>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchClasses');
    const table = document.getElementById('classesTable');
    
    if (searchInput && table) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < cells.length; j++) {
                    if (cells[j].textContent.toLowerCase().includes(filter)) {
                        found = true;
                        break;
                    }
                }
                
                row.style.display = found ? '' : 'none';
            }
        });
    }
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?= $this->endSection() ?>
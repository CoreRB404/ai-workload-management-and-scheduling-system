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
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    padding: 1.5rem;
}
.search-bar {
    background: rgba(255,255,255,0.15);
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
.room-icon {
    background: #10b981;
    color: white;
    border-radius: 8px;
    padding: 0.75rem;
    margin-right: 0.75rem;
    font-size: 1.1rem;
}
.room-info {
    display: flex;
    align-items: center;
}
.room-name {
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.utilization-bar {
    background: #e2e8f0;
    border-radius: 10px;
    height: 8px;
    overflow: hidden;
    position: relative;
}
.utilization-fill {
    height: 100%;
    border-radius: 10px;
    transition: width 0.3s ease;
}
</style>

<div class="fade-in">
	<div class="d-flex justify-content-between align-items-center mb-4">
		<div>
			<h2 class="mb-1"><i class="fas fa-door-open me-2 text-success"></i>Rooms Management</h2>
			<p class="text-muted mb-0">Manage facility rooms and their utilization</p>
		</div>
		<a href="<?= base_url('admin/add-room') ?>" class="btn btn-gradient px-4 py-2 fw-bold">
			<i class="fas fa-plus me-2"></i>Add New Room
		</a>
	</div>

	<div class="professional-table">
		<div class="table-header">
			<div class="row align-items-center">
				<div class="col-md-6">
					<h4 class="mb-0"><i class="fas fa-building me-2"></i>Facility Overview</h4>
					<p class="mb-0 opacity-75">Total: <?= count($rooms) ?> rooms</p>
				</div>
				<div class="col-md-6">
					<div class="search-bar">
						<div class="input-group">
							<span class="input-group-text bg-transparent border-0 text-white"><i class="fas fa-search"></i></span>
							<input type="text" class="form-control bg-transparent border-0 text-white" 
								   id="searchRooms" placeholder="Search rooms..." 
								   style="color: white !important;">
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php if (!empty($rooms)): ?>
		<div class="table-responsive">
			<table class="table table-hover mb-0" id="roomsTable">
				<thead>
					<tr>
						<th width="5%">#</th>
						<th width="25%">Room Information</th>
						<th width="15%">Capacity</th>
						<th width="15%">Type</th>
						<th width="20%">Utilization</th>
						<th width="10%">Status</th>
						<th width="10%">Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php $counter = 1; ?>
					<?php foreach ($rooms as $room): ?>
					<tr>
						<td class="fw-bold text-muted"><?= $counter++ ?></td>
						<td>
							<div class="room-info">
								<div class="room-icon">
									<i class="fas fa-door-open"></i>
								</div>
								<div>
									<div class="room-name"><?= esc($room['room_name']) ?></div>
									<small class="text-muted">
										<?php if (isset($room['room_id'])): ?>
											ID: <?= $room['room_id'] ?>
										<?php else: ?>
											Room Details
										<?php endif; ?>
									</small>
								</div>
							</div>
						</td>
						<td>
							<span class="badge bg-primary text-white border">
								<i class="fas fa-users me-1"></i><?= esc($room['capacity']) ?> seats
							</span>
						</td>
						<td>
							<span class="badge bg-secondary text-white">
								<i class="fas fa-cube me-1"></i><?= esc($room['type']) ?>
							</span>
						</td>
						<td>
							<?php 
							// Calculate utilization percentage (mock data for demonstration)
							$utilization = isset($room['utilization']) ? $room['utilization'] : rand(20, 85);
							$utilizationColor = $utilization >= 80 ? 'bg-danger' : ($utilization >= 60 ? 'bg-warning' : 'bg-success');
							?>
							<div class="d-flex align-items-center">
								<div class="utilization-bar flex-grow-1 me-2">
									<div class="utilization-fill <?= $utilizationColor ?>" style="width: <?= $utilization ?>%"></div>
								</div>
								<small class="fw-medium"><?= $utilization ?>%</small>
							</div>
						</td>
						<td>
							<span class="status-badge bg-success text-white">
								<i class="fas fa-check-circle me-1"></i>Available
							</span>
						</td>
						<td>
							<div class="action-buttons">
								<?php if (isset($room['room_id'])): ?>
									<a href="<?= base_url('admin/edit-room/' . $room['room_id']) ?>" 
									   class="btn btn-warning btn-sm" 
									   data-bs-toggle="tooltip" 
									   title="Edit Room">
										<i class="fas fa-edit"></i>
									</a>
									<a href="<?= base_url('admin/delete-room/' . $room['room_id']) ?>" 
									   class="btn btn-danger btn-sm" 
									   onclick="return confirm('Are you sure you want to delete this room?')"
									   data-bs-toggle="tooltip" 
									   title="Delete Room">
										<i class="fas fa-trash"></i>
									</a>
								<?php else: ?>
									<span class="text-muted small">N/A</span>
								<?php endif; ?>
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
				<i class="fas fa-door-closed fa-4x text-muted"></i>
			</div>
			<h5 class="text-muted mb-3">No Rooms Found</h5>
			<p class="text-muted mb-4">Start by adding your first room to the system.</p>
			<a href="<?= base_url('admin/add-room') ?>" class="btn btn-primary px-4">
				<i class="fas fa-plus me-2"></i>Add First Room
			</a>
		</div>
		<?php endif; ?>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchRooms');
    const table = document.getElementById('roomsTable');
    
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
    
    // Enhanced search placeholder animation
    if (searchInput) {
        const placeholders = [
            'Search by room name...',
            'Search by capacity...',
            'Search by type...',
            'Search rooms...'
        ];
        let currentIndex = 0;
        
        setInterval(() => {
            if (!searchInput.value) {
                searchInput.placeholder = placeholders[currentIndex];
                currentIndex = (currentIndex + 1) % placeholders.length;
            }
        }, 3000);
    }
});
</script>

<?= $this->endSection() ?>
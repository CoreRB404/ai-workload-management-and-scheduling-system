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
.teacher-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    border: 2px solid #e9ecef;
    object-fit: cover;
}
.teacher-info {
    display: flex;
    align-items: center;
}
.teacher-details {
    margin-left: 0.75rem;
}
.teacher-name {
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.teacher-email {
    font-size: 0.85rem;
    color: #64748b;
    margin: 0;
}
</style>

<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-chalkboard-teacher me-2 text-primary"></i>Teachers Management</h2>
            <p class="text-muted mb-0">Manage faculty members and their information</p>
        </div>
        <a href="<?= base_url('admin/add-teacher') ?>" class="btn btn-gradient px-4 py-2 fw-bold">
            <i class="fas fa-plus me-2"></i>Add New Teacher
        </a>
    </div>

    <div class="professional-table">
        <div class="table-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h4 class="mb-0"><i class="fas fa-users me-2"></i>Faculty Directory</h4>
                    <p class="mb-0 opacity-75">Total: <?= count($teachers) ?> teachers</p>
                </div>
                <div class="col-md-6">
                    <div class="search-bar">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 text-white"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control bg-transparent border-0 text-white" 
                                   id="searchTeachers" placeholder="Search teachers..." 
                                   style="color: white !important;">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($teachers)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="teachersTable">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="30%">Teacher Information</th>
                        <th width="25%">Specialization</th>
                        <th width="15%">Max Hours/Week</th>
                        <th width="15%">Status</th>
                        <th width="10%">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $counter = 1; ?>
                    <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td class="fw-bold text-muted"><?= $counter++ ?></td>
                        <td>
                            <div class="teacher-info">
                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($teacher['name']) ?>&background=6c63ff&color=fff&size=64" 
                                     class="teacher-avatar" alt="Avatar">
                                <div class="teacher-details">
                                    <div class="teacher-name"><?= esc($teacher['name']) ?></div>
                                    <div class="teacher-email">
                                        <i class="fas fa-envelope me-1"></i><?= esc($teacher['email']) ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-primary text-white border">
                                <i class="fas fa-book-open me-1"></i><?= esc($teacher['specialization']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-info text-white">
                                <i class="fas fa-clock me-1"></i><?= esc($teacher['max_hours_per_week']) ?> hrs
                            </span>
                        </td>
                        <td>
                            <span class="status-badge bg-success text-white">
                                <i class="fas fa-check-circle me-1"></i>Active
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="<?= base_url('admin/edit-teacher/' . $teacher['teacher_id']) ?>" 
                                   class="btn btn-warning btn-sm" 
                                   data-bs-toggle="tooltip" 
                                   title="Edit Teacher">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= base_url('admin/delete-teacher/' . $teacher['teacher_id']) ?>" 
                                   class="btn btn-danger btn-sm" 
                                   onclick="return confirm('Are you sure you want to delete this teacher?')"
                                   data-bs-toggle="tooltip" 
                                   title="Delete Teacher">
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
                <i class="fas fa-user-times fa-4x text-muted"></i>
            </div>
            <h5 class="text-muted mb-3">No Teachers Found</h5>
            <p class="text-muted mb-4">Start by adding your first teacher to the system.</p>
            <a href="<?= base_url('admin/add-teacher') ?>" class="btn btn-primary px-4">
                <i class="fas fa-plus me-2"></i>Add First Teacher
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchTeachers');
    const table = document.getElementById('teachersTable');
    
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
            'Search by name...',
            'Search by email...',
            'Search by specialization...',
            'Search teachers...'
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
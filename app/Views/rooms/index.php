<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-door-open"></i> Rooms <span class="badge bg-primary ms-2"><?= isset($rooms) ? count($rooms) : 0 ?></span></h1>
        <p class="text-muted">Manage room information</p>
    </div>
    <div class="col-auto">
        <a href="<?= base_url('rooms/create') ?>" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Room
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= session()->getFlashdata('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Room Number</th>
                        <th>Building</th>
                        <th>Capacity</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rooms)): ?>
                        <?php foreach ($rooms as $room): ?>
                        <tr>
                            <td><?= $room['id'] ?></td>
                            <td><strong><?= esc($room['room_number']) ?></strong></td>
                            <td><?= esc($room['building']) ?></td>
                            <td><?= $room['capacity'] ?> students</td>
                            <td><span class="badge bg-info"><?= esc($room['room_type']) ?></span></td>
                            <td>
                                <?php if ($room['status'] == 'available'): ?>
                                    <span class="badge bg-success">Available</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= base_url('rooms/edit/' . $room['id']) ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= base_url('rooms/delete/' . $room['id']) ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this room?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No rooms found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

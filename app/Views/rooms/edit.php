<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-door-closed"></i> Edit Room</h2>
        <a href="<?= base_url('rooms') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="<?= base_url('rooms/update/' . $room['id']) ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="room_number" class="form-label">Room Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="room_number" name="room_number" 
                               value="<?= old('room_number', $room['room_number']) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="room_type" class="form-label">Room Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="room_type" name="room_type" required>
                            <option value="lecture" <?= old('room_type', $room['room_type']) == 'lecture' ? 'selected' : '' ?>>Lecture Hall</option>
                            <option value="laboratory" <?= old('room_type', $room['room_type']) == 'laboratory' ? 'selected' : '' ?>>Laboratory</option>
                            <option value="mixed" <?= old('room_type', $room['room_type']) == 'mixed' ? 'selected' : '' ?>>Mixed Use</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="capacity" class="form-label">Capacity <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="capacity" name="capacity" 
                               value="<?= old('capacity', $room['capacity']) ?>" required min="1" max="200">
                        <small class="text-muted">Maximum number of students</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="building" class="form-label">Building</label>
                        <input type="text" class="form-control" id="building" name="building" 
                               value="<?= old('building', $room['building']) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="available" <?= old('status', $room['status']) == 'available' ? 'selected' : '' ?>>Available</option>
                        <option value="maintenance" <?= old('status', $room['status']) == 'maintenance' ? 'selected' : '' ?>>Under Maintenance</option>
                        <option value="unavailable" <?= old('status', $room['status']) == 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="facilities" class="form-label">Facilities</label>
                    <textarea class="form-control" id="facilities" name="facilities" 
                              rows="3"><?= old('facilities', $room['facilities']) ?></textarea>
                    <small class="text-muted">List available equipment (e.g., Projector, Whiteboard, Computers)</small>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('rooms') ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Room
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

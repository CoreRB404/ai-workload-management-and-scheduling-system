<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container mt-4">
    <h2>Edit Room</h2>
    <?php if (isset($validation)): ?>
        <div class="alert alert-danger">
            <?= $validation->listErrors() ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label for="room_name" class="form-label">Room Name</label>
            <input type="text" class="form-control" id="room_name" name="room_name" value="<?= esc($room['room_name']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="capacity" class="form-label">Capacity</label>
            <input type="number" class="form-control" id="capacity" name="capacity" value="<?= esc($room['capacity']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="type" class="form-label">Type</label>
            <select class="form-control" id="type" name="type" required>
                <option value="classroom" <?= $room['type'] === 'classroom' ? 'selected' : '' ?>>Classroom</option>
                <option value="lab" <?= $room['type'] === 'lab' ? 'selected' : '' ?>>Lab</option>
                <option value="hall" <?= $room['type'] === 'hall' ? 'selected' : '' ?>>Hall</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Update Room</button>
        <a href="<?= base_url('admin/rooms') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?= $this->endSection() ?>
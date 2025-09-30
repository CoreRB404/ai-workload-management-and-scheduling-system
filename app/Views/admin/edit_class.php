<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container mt-4">
    <h2>Edit Class</h2>
    <?php if (isset($validation)): ?>
        <div class="alert alert-danger">
            <?= $validation->listErrors() ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label for="class_name" class="form-label">Class Name</label>
            <input type="text" class="form-control" id="class_name" name="class_name" value="<?= esc($class['class_name']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" class="form-control" id="subject" name="subject" value="<?= esc($class['subject']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="hours_per_week" class="form-label">Hours per Week</label>
            <input type="number" class="form-control" id="hours_per_week" name="hours_per_week" value="<?= esc($class['hours_per_week']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="preferred_time" class="form-label">Preferred Time</label>
            <input type="text" class="form-control" id="preferred_time" name="preferred_time" value="<?= esc($class['preferred_time']) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Update Class</button>
        <a href="<?= base_url('admin/classes') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?= $this->endSection() ?>
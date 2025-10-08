<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container mt-4">
    <h2>Edit Schedule</h2>
    <?php if (isset($validation)): ?>
        <div class="alert alert-danger">
            <?= $validation->listErrors() ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label for="class_id" class="form-label">Class</label>
            <select class="form-control" id="class_id" name="class_id" required>
                <?php foreach ($classes as $class): ?>
                    <option value="<?= $class['class_id'] ?>" <?= $schedule['class_id'] == $class['class_id'] ? 'selected' : '' ?>><?= esc($class['class_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="teacher_id" class="form-label">Teacher</label>
            <select class="form-control" id="teacher_id" name="teacher_id" required>
                <?php foreach ($teachers as $teacher): ?>
                    <option value="<?= $teacher['teacher_id'] ?>" <?= $schedule['teacher_id'] == $teacher['teacher_id'] ? 'selected' : '' ?>><?= esc($teacher['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="room_id" class="form-label">Room</label>
            <select class="form-control" id="room_id" name="room_id" required>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= $room['room_id'] ?>" <?= $schedule['room_id'] == $room['room_id'] ? 'selected' : '' ?>><?= esc($room['room_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="section_id" class="form-label">Section</label>
            <select class="form-control" id="section_id" name="section_id">
                <option value="">Select Section (Optional)</option>
                <?php foreach ($sections as $section): ?>
                    <option value="<?= $section['section_id'] ?>" <?= ($schedule['section_id'] ?? '') == $section['section_id'] ? 'selected' : '' ?>><?= esc($section['section_code']) ?> - <?= esc($section['course']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="day_of_week" class="form-label">Day of Week</label>
            <input type="text" class="form-control" id="day_of_week" name="day_of_week" value="<?= esc($schedule['day_of_week']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="time_slot" class="form-label">Time Slot</label>
            <input type="text" class="form-control" id="time_slot" name="time_slot" value="<?= esc($schedule['time_slot']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Update Schedule</button>
        <a href="<?= base_url('admin/schedules') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?= $this->endSection() ?>
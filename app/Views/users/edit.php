<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-6">
        <h1>Edit User</h1>

        

        <?php if (! empty(session()->getFlashdata('error'))): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (! empty(session()->getFlashdata('success'))): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>

        <?php if (! empty(session()->getFlashdata('errors'))): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                <?php foreach (session()->getFlashdata('errors') as $field => $err): ?>
                    <li><?= esc($field . ': ' . (is_array($err) ? implode(', ', $err) : $err)) ?></li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('users/edit/'.$user['id']) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= esc(old('email', $user['email'])) ?>">
                <?php if (!empty($user['teacher_id'])): ?>
                    <small class="form-text text-muted">This user is linked to a teacher account. Updating this email will also update the teacher's email.</small>
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Password (leave blank to keep current)</label>
                <input type="password" name="password" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="admin" <?= $user['role']==='admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="teacher" <?= $user['role']==='teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="dean" <?= $user['role']==='dean' ? 'selected' : '' ?>>Dean</option>
                    <option value="program_chair" <?= $user['role']==='program_chair' ? 'selected' : '' ?>>Program Chair</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" id="save-user-btn">Save</button>
            <a href="<?= base_url('users') ?>" class="btn btn-secondary">Cancel</a>
        </form>
        
    </div>
</div>
    <?= $this->endSection() ?>

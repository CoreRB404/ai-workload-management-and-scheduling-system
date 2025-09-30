<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<style>
    .glass-card {
        background: rgba(255,255,255,0.85);
        border-radius: 1.25rem;
        box-shadow: 0 4px 24px rgba(99,102,241,0.07);
        border: 1px solid #e0e7ff;
        transition: box-shadow 0.2s;
    }
    .glass-card:hover {
        box-shadow: 0 8px 32px rgba(99,102,241,0.13);
    }
    .profile-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        margin-bottom: 1rem;
    }
</style>
<div class="d-flex align-items-center mb-4">
    <h2 class="mb-0"><i class="fas fa-user-circle me-2 text-info"></i>My Profile</h2>
</div>
<div class="glass-card p-4" style="max-width: 500px; margin: 0 auto;">
    <div class="text-center mb-4">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($teacher['name'] ?? 'Teacher') ?>&background=6366f1&color=fff&size=128" class="profile-avatar" alt="Avatar">
    </div>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" value="<?= esc($teacher['name'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= esc($teacher['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Specialization</label>
            <input type="text" name="specialization" class="form-control" value="<?= esc($teacher['specialization'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-primary w-100">Update Profile</button>
    </form>
</div>
<?= $this->endSection() ?>
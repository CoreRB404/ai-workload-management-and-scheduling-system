<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<style>
    .glass-card {
        background: rgba(255,255,255,0.92);
        border-radius: 1.25rem;
        box-shadow: 0 4px 24px rgba(99,102,241,0.07);
        border: 1px solid #e0e7ff;
        transition: box-shadow 0.2s;
    }
    .glass-card:hover {
        box-shadow: 0 8px 32px rgba(99,102,241,0.13);
    }
    .availability-icon {
        font-size: 2.5rem;
        color: #38bdf8;
        background: #e0f2fe;
        border-radius: 50%;
        padding: 0.7rem 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(56,189,248,0.08);
    }
    .availability-header {
        font-size: 1.3rem;
        font-weight: 600;
        color: #0ea5e9;
        margin-bottom: 0.5rem;
        letter-spacing: -0.5px;
    }
    .availability-helper {
        color: #64748b;
        font-size: 0.97rem;
        margin-bottom: 1.2rem;
    }
</style>
<div class="d-flex align-items-center mb-4">
    <h2 class="mb-0"><i class="fas fa-clock me-2 text-info"></i>My Availability</h2>
</div>
<div class="glass-card p-4" style="max-width: 500px; margin: 0 auto;">
    <div class="text-center">
        <span class="availability-icon"><i class="fas fa-calendar-check"></i></span>
        <div class="availability-header">Set Your Weekly Availability</div>
        <div class="availability-helper">Let the system know when you are available to teach. This helps us generate the best possible schedule for you.<br><span class="fw-semibold">Example:</span> <span class="badge bg-info bg-opacity-10 text-info">Mon AM</span> <span class="badge bg-info bg-opacity-10 text-info">Tue PM</span></div>
    </div>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Availability</label>
            <textarea name="availability" class="form-control" rows="4" placeholder="e.g. Mon AM, Tue PM, Wed AM, ..."><?= esc($teacher['availability'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-info w-100 fw-bold">Update Availability</button>
    </form>
</div>
<?= $this->endSection() ?>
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
    .request-icon {
        font-size: 2.5rem;
        color: #f59e42;
        background: #fff7ed;
        border-radius: 50%;
        padding: 0.7rem 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(245,158,66,0.08);
    }
    .request-header {
        font-size: 1.3rem;
        font-weight: 600;
        color: #f59e42;
        margin-bottom: 0.5rem;
        letter-spacing: -0.5px;
    }
    .request-helper {
        color: #64748b;
        font-size: 0.97rem;
        margin-bottom: 1.2rem;
    }
</style>
<div class="d-flex align-items-center mb-4">
    <h2 class="mb-0"><i class="fas fa-exchange-alt me-2 text-info"></i>Request Schedule Change</h2>
</div>
<div class="glass-card p-4" style="max-width: 500px; margin: 0 auto;">
    <div class="text-center">
        <span class="request-icon"><i class="fas fa-exchange-alt"></i></span>
        <div class="request-header">Request a Change to Your Schedule</div>
        <div class="request-helper">If you need to request a change to your assigned schedule, please provide a clear reason and your preferred new time. Our admin team will review your request promptly.</div>
    </div>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Reason for Change</label>
            <textarea name="reason" class="form-control" rows="3" placeholder="e.g. Family emergency, schedule conflict, ..."></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Preferred New Time</label>
            <input type="text" name="preferred_time" class="form-control" placeholder="e.g. Wed PM, Fri AM, ...">
        </div>
        <button type="submit" class="btn btn-warning w-100 fw-bold text-white">Submit Request</button>
    </form>
</div>
<?= $this->endSection() ?>
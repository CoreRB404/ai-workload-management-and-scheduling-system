<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-robot"></i> Generate AI Schedule</h1>
        <p class="text-muted">Let AI create an optimal schedule based on historical patterns</p>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-magic"></i> Schedule Generation Settings</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?= base_url('dashboard/generate') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="semester" class="form-label">Semester</label>
                        <select class="form-select" id="semester" name="semester" required>
                            <option value="First Semester">First Semester</option>
                            <option value="Second Semester">Second Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="school_year" class="form-label">School Year</label>
                        <input type="text" class="form-control" id="school_year" name="school_year" 
                               value="2024-2025" required placeholder="e.g., 2024-2025">
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <strong>Note:</strong>
                        The AI scheduler will analyze historical scheduling patterns to:
                        <ul class="mb-0 mt-2">
                            <li>Assign teachers based on past performance</li>
                            <li>Select optimal time slots</li>
                            <li>Match rooms to subjects effectively</li>
                            <li>Prevent scheduling conflicts</li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg" id="generateBtn">
                            <i class="fas fa-robot"></i> Generate AI Schedule
                        </button>
                        <a href="<?= base_url('dashboard') ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
                
                <script>
                document.querySelector('form').addEventListener('submit', function(e) {
                    console.log('Form submitting to:', this.action);
                    console.log('Semester:', document.getElementById('semester').value);
                    console.log('School Year:', document.getElementById('school_year').value);
                });
                </script>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="fas fa-lightbulb"></i> How It Works</h6>
            </div>
            <div class="card-body">
                <ol class="ps-3">
                    <li class="mb-2">AI analyzes historical schedule data</li>
                    <li class="mb-2">Identifies successful patterns and preferences</li>
                    <li class="mb-2">Generates optimized schedule suggestions</li>
                    <li class="mb-2">Validates for conflicts and constraints</li>
                    <li class="mb-2">Creates draft schedules for review</li>
                </ol>
                
                <div class="alert alert-warning mb-0">
                    <small><i class="fas fa-exclamation-triangle"></i> Generated schedules will be in <strong>DRAFT</strong> status. Review and activate them from the Schedules page.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

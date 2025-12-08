<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-6">
        <h1>Create User</h1>

        <?php if (! empty(session()->getFlashdata('error'))): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (! empty(session()->getFlashdata('success'))): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php $flashErrors = session()->getFlashdata('errors'); ?>
        <?php if (!empty($flashErrors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($flashErrors as $e): ?>
                        <li><?= esc($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= esc($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('users/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= old('email') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="admin">Admin</option>
                    <option value="dean">Dean</option>
                    <option value="program_chair">Program Chair</option>
                </select>
            </div>
            <button class="btn btn-primary">Create</button>
        </form>
        <div id="dev-feedback" class="mt-3"></div>

        <script>
            // Intercept submit and call the development simulateCreate endpoint.
            (function(){
                const form = document.querySelector('form[action="<?= base_url('users/create') ?>"]');
                if (!form) return;

                form.addEventListener('submit', function(e){
                    e.preventDefault();
                    const fd = new FormData(form);
                    // Prefer POST to simulateCreate (development-only)
                    fetch('<?= base_url('devtools/simulate-create') ?>', {
                        method: 'POST',
                        body: fd,
                        credentials: 'same-origin'
                    }).then(r => r.json()).then(json => {
                        const out = document.getElementById('dev-feedback');
                        out.innerHTML = '';
                        if (json.success) {
                            // Redirect to users index on success
                            window.location.href = '<?= base_url('users') ?>';
                            return;
                        }
                        // Show errors
                        const errDiv = document.createElement('div');
                        errDiv.className = 'alert alert-danger';
                        if (json.errors) {
                            const ul = document.createElement('ul');
                            ul.className = 'mb-0';
                            json.errors.forEach(e => { const li = document.createElement('li'); li.textContent = e; ul.appendChild(li); });
                            errDiv.appendChild(ul);
                        } else if (json.error) {
                            errDiv.textContent = json.error;
                        } else {
                            errDiv.textContent = 'Unknown error';
                        }
                        out.appendChild(errDiv);
                    }).catch(err => {
                        const out = document.getElementById('dev-feedback');
                        out.innerHTML = '<div class="alert alert-danger">Request failed: '+err.message+'</div>';
                    });
                });
            })();
        </script>
    </div>
</div>

<?= $this->endSection() ?>

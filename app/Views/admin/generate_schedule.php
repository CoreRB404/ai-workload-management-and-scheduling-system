<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="fade-in">
	<h2 class="mb-4"><i class="fas fa-robot me-2 text-info"></i>Generate AI Schedule</h2>
	<div class="glass-card mb-4 p-4">
<!-- Analyze/Balance/Suggest Buttons -->
<div class="mb-4 text-end d-flex flex-wrap gap-2 justify-content-end">
	<form method="get" action="<?= base_url('admin/generate-schedule') ?>" class="d-inline">
		<button type="submit" name="analyze_load" value="1" class="btn btn-outline-primary btn-lg fw-bold">
			<i class="fas fa-search me-2"></i>Analyze Teacher Load
		</button>
	</form>
	<form method="post" action="<?= base_url('admin/balance-workload') ?>" class="d-inline">
		<button type="button" class="btn btn-success btn-lg fw-bold" onclick="showBalancePreview()">
			<i class="fas fa-balance-scale me-2"></i>Balance Workload
		</button>
		<input type="hidden" name="confirm_balance" id="confirm_balance" value="0">
	</form>
	<form method="post" action="<?= base_url('admin/fix-conflicts') ?>" class="d-inline">
		<button type="button" class="btn btn-warning btn-lg fw-bold" onclick="showConflictPreview()">
			<i class="fas fa-exclamation-triangle me-2"></i>Fix Conflicts
		</button>
		<input type="hidden" name="confirm_fix" id="confirm_fix" value="0">
	</form>
</div>
<?php if (!empty($analyze_load)): ?>
	<?php if (!empty($ai_sentence)): ?>
		<div class="alert alert-primary mb-2 fw-bold">
			<i class="fas fa-robot me-2"></i><?= esc($ai_sentence) ?>
		</div>
	<?php endif; ?>
	<?php if (!empty($ai_suggestion)): ?>
		<div class="alert alert-info mb-4">
			<i class="fas fa-lightbulb me-2"></i><?= esc($ai_suggestion) ?>
		</div>
	<?php endif; ?>
	<?php if (!empty($unscheduled_teachers)): ?>
		<div class="glass-card mb-4 p-4">
			<h4 class="mb-3"><i class="fas fa-user-times me-2 text-danger"></i>Unscheduled Teachers</h4>
			<ul class="list-group list-group-flush">
				<?php foreach ($unscheduled_teachers as $teacher): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
						<span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($teacher['email']) ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
	<?php if (!empty($overloaded_teachers)): ?>
		<div class="glass-card mb-4 p-4">
			<h4 class="mb-3"><i class="fas fa-exclamation-triangle me-2 text-danger"></i>Overloaded Teachers</h4>
			<ul class="list-group list-group-flush">
				<?php foreach ($overloaded_teachers as $teacher): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
						<span class="badge bg-danger bg-opacity-10 text-danger ms-2">
							Workload: <?= esc($teacher['workload']) ?> / Max: <?= esc($teacher['max']) ?> hrs
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
	<?php if (!empty($underloaded_teachers)): ?>
		<div class="glass-card mb-4 p-4">
			<h4 class="mb-3"><i class="fas fa-balance-scale me-2 text-info"></i>Underloaded Teachers</h4>
			<ul class="list-group list-group-flush">
				<?php foreach ($underloaded_teachers as $teacher): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
						<span class="badge bg-info bg-opacity-10 text-info ms-2">
							Workload: <?= esc($teacher['workload']) ?> / Max: <?= esc($teacher['max']) ?> hrs
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
<?php endif; ?>
		<form method="post" action="<?= base_url('admin/generate-schedule') ?>">
			<div class="row mb-3">
				<div class="col-md-6">
					<label for="schedule_scope" class="form-label fw-bold">Schedule Scope</label>
					<select class="form-select" id="schedule_scope" name="schedule_scope">
						<option value="semester">Whole Semester</option>
						<option value="today">Today Only (<?= date('l') ?>)</option>
					</select>
				</div>
				<div class="col-md-6 d-flex align-items-end">
					<div class="form-check mb-3 ms-3">
						<input class="form-check-input" type="checkbox" name="clear_existing" value="1" id="clear_existing">
						<label class="form-check-label" for="clear_existing">
							Clear existing schedules before generating
						</label>
					</div>
				</div>
			</div>
			<button type="submit" class="btn btn-gradient btn-lg px-4 py-2 fw-bold">
				<i class="fas fa-magic me-2"></i>Run AI Scheduler
			</button>
		</form>

		<?php if (session()->getFlashdata('ai_result_details')): ?>
			<div class="alert alert-info mt-4">
				<h5 class="mb-2"><i class="fas fa-info-circle me-2"></i>AI Scheduling Insights & Conflicts</h5>
				<?= session()->getFlashdata('ai_result_details') ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="glass-card mb-4 p-4">
		<h4 class="mb-3"><i class="fas fa-exclamation-circle me-2 text-warning"></i>Unscheduled Classes</h4>
		<?php if (!empty($unscheduled_classes)): ?>
			<ul class="list-group list-group-flush">
				<?php foreach ($unscheduled_classes as $class): ?>
					<li class="list-group-item bg-transparent">
						<span class="fw-bold text-dark"><?= esc($class['class_name']) ?></span>
						<span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($class['subject']) ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else: ?>
			<p class="text-muted">All classes are scheduled.</p>
		<?php endif; ?>
	</div>
</div>

<?php $unscheduledTeachers = session()->getFlashdata('unscheduled_teachers'); ?>
<?php if (!empty($unscheduledTeachers)): ?>
	<div class="glass-card mb-4 p-4">
		<h4 class="mb-3"><i class="fas fa-user-times me-2 text-danger"></i>Unscheduled Teachers</h4>
		<ul class="list-group list-group-flush">
			<?php foreach ($unscheduledTeachers as $teacher): ?>
				<li class="list-group-item bg-transparent">
					<span class="fw-bold text-dark"><?= esc($teacher['name']) ?></span>
					<span class="badge bg-warning bg-opacity-10 text-warning ms-2"><?= esc($teacher['email']) ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<!-- Balance Workload Preview Modal -->
<div class="modal fade" id="balancePreviewModal" tabindex="-1" aria-labelledby="balancePreviewModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h5 class="modal-title" id="balancePreviewModalLabel">
					<i class="fas fa-balance-scale me-2"></i>Balance Workload Preview
				</h5>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<div id="balancePreviewContent">
					<div class="text-center">
						<div class="spinner-border text-primary" role="status">
							<span class="visually-hidden">Loading...</span>
						</div>
						<p class="mt-2">Analyzing workload distribution...</p>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
					<i class="fas fa-times me-2"></i>Cancel
				</button>
				<button type="button" class="btn btn-success" onclick="confirmBalance()">
					<i class="fas fa-check me-2"></i>Proceed with Balance
				</button>
			</div>
		</div>
	</div>
</div>

<!-- Fix Conflicts Preview Modal -->
<div class="modal fade" id="conflictPreviewModal" tabindex="-1" aria-labelledby="conflictPreviewModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-xl">
		<div class="modal-content">
			<div class="modal-header bg-warning text-dark">
				<h5 class="modal-title" id="conflictPreviewModalLabel">
					<i class="fas fa-exclamation-triangle me-2"></i>Schedule Conflicts Analysis
				</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<div id="conflictPreviewContent">
					<div class="text-center">
						<div class="spinner-border text-warning" role="status">
							<span class="visually-hidden">Loading...</span>
						</div>
						<p class="mt-2">Analyzing schedule conflicts...</p>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
					<i class="fas fa-times me-2"></i>Cancel
				</button>
				<button type="button" class="btn btn-warning" onclick="confirmFixConflicts()" id="fixConflictsBtn" style="display: none;">
					<i class="fas fa-tools me-2"></i>Fix Conflicts
				</button>
			</div>
		</div>
	</div>
</div>

<script>
function showBalancePreview() {
	// Show the modal
	const modal = new bootstrap.Modal(document.getElementById('balancePreviewModal'));
	modal.show();
	
	// Fetch balance preview data
	fetch('<?= base_url('admin/balance-workload-preview') ?>')
		.then(response => response.json())
		.then(data => {
			displayBalancePreview(data);
		})
		.catch(error => {
			document.getElementById('balancePreviewContent').innerHTML = 
				'<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Error loading preview data.</div>';
		});
}

function displayBalancePreview(data) {
	let html = '';
	
	if (data.changes && data.changes.length > 0) {
		html += '<div class="alert alert-info mb-3">';
		html += '<h6><i class="fas fa-info-circle me-2"></i>Redistribution Summary</h6>';
		html += '<p>The following ' + data.changes.length + ' class(es) will be redistributed:</p>';
		html += '</div>';
		
		html += '<div class="table-responsive">';
		html += '<table class="table table-sm">';
		html += '<thead><tr><th>Class</th><th>From Teacher</th><th>To Teacher</th><th>Reason</th></tr></thead>';
		html += '<tbody>';
		
		data.changes.forEach(change => {
			html += '<tr>';
			html += '<td><strong>' + change.class_name + '</strong></td>';
			html += '<td><span class="badge bg-danger">' + change.from_teacher + '</span></td>';
			html += '<td><span class="badge bg-success">' + change.to_teacher + '</span></td>';
			html += '<td><small class="text-muted">' + change.reason + '</small></td>';
			html += '</tr>';
		});
		
		html += '</tbody></table></div>';
		
		if (data.summary) {
			html += '<div class="alert alert-success mt-3">';
			html += '<h6><i class="fas fa-chart-bar me-2"></i>After Balancing:</h6>';
			html += '<p class="mb-0">' + data.summary + '</p>';
			html += '</div>';
		}
	} else {
		html += '<div class="alert alert-info">';
		html += '<i class="fas fa-check-circle me-2"></i>Workload is already well-balanced. No redistribution needed.';
		html += '</div>';
	}
	
	document.getElementById('balancePreviewContent').innerHTML = html;
}

function confirmBalance() {
	// Set the hidden input to confirm and submit the form
	document.getElementById('confirm_balance').value = '1';
	document.querySelector('form input[name="confirm_balance"]').closest('form').submit();
}

function showConflictPreview() {
	// Show the modal
	const modal = new bootstrap.Modal(document.getElementById('conflictPreviewModal'));
	modal.show();
	
	// Test the simple route first
	const testUrl = '<?= base_url('admin/test-conflict-route') ?>';
	console.log('Testing simple route first:', testUrl);
	
	fetch(testUrl, {
		method: 'GET',
		headers: {
			'X-Requested-With': 'XMLHttpRequest',
			'Accept': 'application/json',
			'Content-Type': 'application/json'
		}
	})
	.then(response => {
		console.log('Test route response status:', response.status);
		if (response.ok) {
			console.log('Test route successful, now trying conflict analysis...');
			return fetchConflictAnalysis();
		} else {
			throw new Error(`Test route failed: HTTP ${response.status}`);
		}
	})
	.catch(error => {
		console.error('Test route failed:', error);
		document.getElementById('conflictPreviewContent').innerHTML = 
			'<div class="alert alert-danger">' +
			'<i class="fas fa-exclamation-triangle me-2"></i>' +
			'<strong>Connection Error</strong><br>' +
			'<small>Unable to connect to the server. Please check:</small><br>' +
			'<ul class="small mb-0">' +
			'<li>XAMPP is running</li>' +
			'<li>You are logged in as an admin</li>' +
			'<li>The application URL is correct</li>' +
			'</ul>' +
			'<small class="text-muted">Error: ' + error.message + '</small>' +
			'</div>';
	});
}

function fetchConflictAnalysis() {
	// Debug: Log the URL being called
	const url = '<?= base_url('admin/analyze-conflicts') ?>';
	console.log('Fetching conflict analysis from:', url);
	
	// Fetch conflict analysis data
	return fetch(url, {
		method: 'GET',
		headers: {
			'X-Requested-With': 'XMLHttpRequest',
			'Accept': 'application/json',
			'Content-Type': 'application/json'
		}
	})
		.then(response => {
			console.log('Response status:', response.status);
			console.log('Response headers:', response.headers);
			
			if (!response.ok) {
				throw new Error(`HTTP ${response.status}: ${response.statusText}`);
			}
			return response.json();
		})
		.then(data => {
			console.log('Received data:', data);
			
			// Check if the response contains an error
			if (data.error) {
				throw new Error(data.error);
			}
			displayConflictPreview(data);
		})
		.catch(error => {
			console.error('Conflict analysis error:', error);
			document.getElementById('conflictPreviewContent').innerHTML = 
				'<div class="alert alert-danger">' +
				'<i class="fas fa-exclamation-triangle me-2"></i>' +
				'<strong>Error loading conflict analysis data.</strong><br>' +
				'<small>Details: ' + error.message + '</small><br>' +
				'<small class="text-muted">Please check the browser console for more information or try refreshing the page.</small><br>' +
				'<small class="text-muted">URL attempted: ' + url + '</small>' +
				'</div>';
		});
}

function displayConflictPreview(data) {
	let html = '';
	
	// Show summary
	html += '<div class="alert alert-info mb-3">';
	html += '<h6><i class="fas fa-chart-bar me-2"></i>Conflict Analysis Summary</h6>';
	html += '<p class="mb-1">' + data.summary + '</p>';
	html += '<small class="text-muted">Total Schedules: ' + data.total_schedules + ' | Conflicts: ' + data.conflict_count + ' | No Conflicts: ' + data.no_conflict_count + '</small>';
	html += '</div>';
	
	if (data.conflict_count === 0) {
		html += '<div class="alert alert-success">';
		html += '<i class="fas fa-check-circle me-2"></i>🎉 Excellent! No scheduling conflicts detected. All classes are properly scheduled without any overlaps.';
		html += '</div>';
		
		// Show debug information even when no conflicts
		if (data.debug_info && data.debug_info.length > 0) {
			html += '<div class="alert alert-info mb-3">';
			html += '<h6><i class="fas fa-bug me-2"></i>Debug Information</h6>';
			html += '<ul class="mb-0 small">';
			data.debug_info.forEach(info => {
				html += '<li>' + info + '</li>';
			});
			html += '</ul>';
			html += '</div>';
		}
		
		// Hide the fix button since there are no conflicts
		document.getElementById('fixConflictsBtn').style.display = 'none';
	} else {
	// Show conflicts
		html += '<div class="alert alert-warning mb-3">';
		html += '<h6><i class="fas fa-exclamation-triangle me-2"></i>Conflicts Detected (' + data.conflict_count + ')</h6>';
		html += '<p class="mb-0">The following conflicts will be automatically resolved:</p>';
		html += '</div>';
		
		// Show debug information if available
		if (data.debug_info && data.debug_info.length > 0) {
			html += '<div class="alert alert-info mb-3">';
			html += '<h6><i class="fas fa-bug me-2"></i>Debug Information</h6>';
			html += '<ul class="mb-0 small">';
			data.debug_info.forEach(info => {
				html += '<li>' + info + '</li>';
			});
			html += '</ul>';
			html += '</div>';
		}
		
		html += '<div class="accordion" id="conflictAccordion">';
		
		data.conflicts.forEach((conflictItem, index) => {
			const schedule = conflictItem.schedule;
			const explanations = conflictItem.explanation;
			
			html += '<div class="accordion-item">';
			html += '<h2 class="accordion-header" id="heading' + index + '">';
			html += '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' + index + '" aria-expanded="false">';
			html += '<strong>Conflict #' + (index + 1) + ':</strong>&nbsp;' + schedule.day_of_week + ' ' + schedule.time_slot;
			html += '</button>';
			html += '</h2>';
			html += '<div id="collapse' + index + '" class="accordion-collapse collapse" data-bs-parent="#conflictAccordion">';
			html += '<div class="accordion-body">';
			
			explanations.forEach(explanation => {
				html += '<div class="card border-warning mb-3">';
				html += '<div class="card-header bg-warning bg-opacity-10">';
				html += '<h6 class="mb-0">' + explanation.reason + '</h6>';
				html += '</div>';
				html += '<div class="card-body">';
				html += '<p class="card-text">' + explanation.details + '</p>';
				html += '<div class="row">';
				html += '<div class="col-md-6">';
				html += '<p class="mb-1"><strong>Impact:</strong></p>';
				html += '<p class="text-muted small">' + explanation.impact + '</p>';
				html += '</div>';
				html += '<div class="col-md-6">';
				html += '<p class="mb-1"><strong>Automatic Resolution:</strong></p>';
				html += '<p class="text-success small"><i class="fas fa-magic me-1"></i>' + explanation.solution + '</p>';
				html += '</div>';
				html += '</div>';
				html += '</div>';
				html += '</div>';
			});
			
			html += '</div>';
			html += '</div>';
			html += '</div>';
		});
		
		html += '</div>';
		
		html += '<div class="alert alert-info mt-3">';
		html += '<h6><i class="fas fa-info-circle me-2"></i>What will happen when you click "Fix Conflicts"?</h6>';
		html += '<ul class="mb-0">';
		html += '<li>🔄 Conflicting schedules will be automatically rescheduled to available time slots</li>';
		html += '<li>🏫 Alternative rooms will be assigned when possible</li>';
		html += '<li>👥 Teacher and room availability will be respected</li>';
		html += '<li>📊 You will receive a detailed report of all changes made</li>';
		html += '</ul>';
		html += '</div>';
		
		// Show the fix button
		document.getElementById('fixConflictsBtn').style.display = 'inline-block';
	}
	
	document.getElementById('conflictPreviewContent').innerHTML = html;
}

function confirmFixConflicts() {
	// Set the hidden input to confirm and submit the form
	document.getElementById('confirm_fix').value = '1';
	document.querySelector('form input[name="confirm_fix"]').closest('form').submit();
}
</script>

<?= $this->endSection() ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - <?php echo FIRM_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --sidebar-width: 250px; }
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; width: var(--sidebar-width); height: 100vh; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; z-index: 1000; }
        .sidebar-brand { padding: 20px; font-size: 1.2rem; font-weight: bold; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { list-style: none; padding: 0; margin: 20px 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; padding-left: 25px; }
        .sidebar-menu li a i { margin-right: 10px; width: 20px; text-align: center; }
        .main-content { margin-left: var(--sidebar-width); padding: 20px; }
        .top-navbar { background: white; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; border-radius: 10px; }
        .table-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .task-card { border-left: 4px solid #667eea; padding: 15px; margin-bottom: 15px; background: #fff; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<?php
require_once '../includes/config.php';
requireRole(['staff']);
?>

<div class="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i> <?php echo FIRM_NAME; ?></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="tasks.php"><i class="fas fa-tasks"></i> My Tasks</a></li>
        <li><a href="documents.php"><i class="fas fa-file-upload"></i> Documents</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Staff Dashboard</h4>
        <span class="text-muted">
            <i class="fas fa-user-circle me-2"></i><?php echo $_SESSION['user_name']; ?>
        </span>
    </div>
    
    <!-- Statistics -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="table-card text-center">
                <h2 class="text-primary" id="pendingCount">0</h2>
                <p class="text-muted mb-0">Pending Tasks</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="table-card text-center">
                <h2 class="text-success" id="completedCount">0</h2>
                <p class="text-muted mb-0">Completed Today</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="table-card text-center">
                <h2 class="text-warning" id="docsCount">0</h2>
                <p class="text-muted mb-0">Docs Pending</p>
            </div>
        </div>
    </div>
    
    <!-- Assigned Tasks -->
    <div class="table-card">
        <h5 class="mb-4"><i class="fas fa-tasks me-2"></i>Assigned Services</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Service</th>
                        <th>Current Stage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="assignedTasks">
                    <!-- Loaded via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Update Stage Modal -->
<div class="modal fade" id="updateStageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Service Stage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="serviceRequestId">
                <div class="mb-3">
                    <label class="form-label">New Stage</label>
                    <select class="form-select" id="newStage">
                        <option value="Lead Created">Lead Created</option>
                        <option value="Docs Pending">Docs Pending</option>
                        <option value="Processing">Processing</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea class="form-control" id="stageRemarks" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="updateStage()">Update Stage</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Load assigned tasks
function loadTasks() {
    fetch('../api/staff.php?action=tasks')
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('assignedTasks');
            let pending = 0, completed = 0, docs = 0;
            
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No tasks assigned</td></tr>';
            } else {
                tbody.innerHTML = data.map(task => {
                    if (task.status !== 'Completed') pending++;
                    if (task.status === 'Completed') completed++;
                    if (task.status === 'Docs Pending') docs++;
                    
                    return `
                        <tr>
                            <td>#${task.id}</td>
                            <td>${task.client_name}</td>
                            <td>${task.service_name}</td>
                            <td><span class="badge bg-info">${task.status}</span></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="openUpdateModal(${task.id}, '${task.status}')">
                                    <i class="fas fa-edit"></i> Update
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
            
            document.getElementById('pendingCount').textContent = pending;
            document.getElementById('completedCount').textContent = completed;
            document.getElementById('docsCount').textContent = docs;
        });
}

function openUpdateModal(id, currentStage) {
    document.getElementById('serviceRequestId').value = id;
    document.getElementById('newStage').value = currentStage;
    document.getElementById('stageRemarks').value = '';
    new bootstrap.Modal(document.getElementById('updateStageModal')).show();
}

function updateStage() {
    const data = {
        csrf_token: '<?php echo generateCSRFToken(); ?>',
        service_request_id: document.getElementById('serviceRequestId').value,
        stage_name: document.getElementById('newStage').value,
        remarks: document.getElementById('stageRemarks').value
    };
    
    fetch('../api/services.php?action=update_stage', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert('Stage updated successfully!');
            bootstrap.Modal.getInstance(document.getElementById('updateStageModal')).hide();
            loadTasks();
        } else {
            alert('Error: ' + res.error);
        }
    });
}

loadTasks();
</script>
</body>
</html>

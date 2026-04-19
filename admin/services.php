<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - <?php echo FIRM_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --sidebar-width: 250px; }
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; width: var(--sidebar-width); height: 100vh; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; z-index: 1000; }
        .sidebar-brand { padding: 20px; font-size: 1.2rem; font-weight: bold; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { list-style: none; padding: 0; margin: 20px 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; padding-left: 25px; }
        .sidebar-menu li a i { margin-right: 10px; width: 20px; text-align: center; }
        .main-content { margin-left: var(--sidebar-width); padding: 20px; }
        .top-navbar { background: white; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; border-radius: 10px; }
        .table-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .service-card { border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; margin-bottom: 20px; transition: all 0.3s; }
        .service-card:hover { box-shadow: 0 5px 20px rgba(0,0,0,0.1); transform: translateY(-3px); }
    </style>
</head>
<body>

<?php
require_once '../includes/config.php';
requireRole(['admin', 'super_admin']);
?>

<div class="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i> <?php echo FIRM_NAME; ?></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="services.php" class="active"><i class="fas fa-briefcase"></i> Services</a></li>
        <li><a href="staff.php"><i class="fas fa-user-tie"></i> Staff</a></li>
        <li><a href="invoices.php"><i class="fas fa-file-invoice-dollar"></i> Invoices</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Service Management</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addServiceModal">
            <i class="fas fa-plus me-2"></i>Add Service
        </button>
    </div>
    
    <!-- Services Grid -->
    <div class="row" id="servicesGrid">
        <!-- Loaded via AJAX -->
    </div>
</div>

<!-- Add Service Modal -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addServiceForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Service Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SAC Code</label>
                            <input type="text" class="form-control" name="sac_code" maxlength="10" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">GST Rate (%)</label>
                            <select class="form-select" name="gst_rate" required>
                                <option value="5">5%</option>
                                <option value="12">12%</option>
                                <option value="18" selected>18%</option>
                                <option value="28">28%</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Base Charges (₹)</label>
                            <input type="number" class="form-control" name="base_charge" min="0" step="0.01" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="is_active">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description (for CMS page)</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="saveService()">Save Service</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Load services
function loadServices() {
    fetch('../api/services.php?action=get_services')
        .then(r => r.json())
        .then(data => {
            const grid = document.getElementById('servicesGrid');
            if (data.length === 0) {
                grid.innerHTML = '<div class="col-12 text-center text-muted py-5">No services found. Click "Add Service" to create one.</div>';
                return;
            }
            grid.innerHTML = data.map(s => `
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="mb-0">${s.name}</h5>
                            <span class="badge bg-${s.is_active ? 'success' : 'secondary'}">${s.is_active ? 'Active' : 'Inactive'}</span>
                        </div>
                        <p class="text-muted small mb-2">SAC: ${s.sac_code}</p>
                        <div class="d-flex justify-content-between mb-3">
                            <div>
                                <small class="text-muted">GST Rate</small>
                                <div class="fw-bold">${s.gst_rate}%</div>
                            </div>
                            <div>
                                <small class="text-muted">Base Charge</small>
                                <div class="fw-bold">₹ ${parseFloat(s.base_charge).toFixed(2)}</div>
                            </div>
                        </div>
                        <div class="btn-group w-100">
                            <button class="btn btn-sm btn-outline-primary" onclick="editService(${s.id})"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn btn-sm btn-outline-info" onclick="viewService(${s.id})"><i class="fas fa-eye"></i> View</button>
                        </div>
                    </div>
                </div>
            `).join('');
        });
}

function saveService() {
    const form = document.getElementById('addServiceForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.csrf_token = formData.get('csrf_token');
    
    fetch('../api/services_manage.php?action=create', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert('Service added successfully!');
            bootstrap.Modal.getInstance(document.getElementById('addServiceModal')).hide();
            loadServices();
        } else {
            alert('Error: ' + res.error);
        }
    });
}

loadServices();
</script>
</body>
</html>

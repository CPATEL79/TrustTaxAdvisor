<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - <?php echo FIRM_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --sidebar-width: 250px; }
        body { background: #f8f9fa; }
        .sidebar {
            position: fixed; top: 0; left: 0; width: var(--sidebar-width); height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; z-index: 1000;
        }
        .sidebar-brand { padding: 20px; font-size: 1.2rem; font-weight: bold; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { list-style: none; padding: 0; margin: 20px 0; }
        .sidebar-menu li a {
            display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s;
        }
        .sidebar-menu li a:hover, .sidebar-menu li a.active {
            background: rgba(255,255,255,0.1); color: white; padding-left: 25px;
        }
        .sidebar-menu li a i { margin-right: 10px; width: 20px; text-align: center; }
        .main-content { margin-left: var(--sidebar-width); padding: 20px; }
        .top-navbar {
            background: white; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px; border-radius: 10px;
        }
        .table-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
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
        <li><a href="clients.php" class="active"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="services.php"><i class="fas fa-briefcase"></i> Services</a></li>
        <li><a href="staff.php"><i class="fas fa-user-tie"></i> Staff</a></li>
        <li><a href="agents.php"><i class="fas fa-handshake"></i> Agents</a></li>
        <li><a href="invoices.php"><i class="fas fa-file-invoice-dollar"></i> Invoices</a></li>
        <li><a href="reports.php"><i class="fas fa-chart-line"></i> Reports</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Client Management</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClientModal">
            <i class="fas fa-plus me-2"></i>Add Client
        </button>
    </div>
    
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover" id="clientsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Company Name</th>
                        <th>PAN</th>
                        <th>GSTIN</th>
                        <th>City</th>
                        <th>State</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="clientsBody">
                    <!-- Loaded via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Client Modal -->
<div class="modal fade" id="addClientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addClientForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Company Name</label>
                            <input type="text" class="form-control" name="company_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">PAN Number</label>
                            <input type="text" class="form-control" name="pan" maxlength="10" pattern="[A-Z]{5}[0-9]{4}[A-Z]{1}" title="Format: ABCDE1234F">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">GSTIN</label>
                            <input type="text" class="form-control" name="gstin" maxlength="15">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <select class="form-select" name="state" required>
                                <option value="">Select State</option>
                                <option value="Gujarat" selected>Gujarat</option>
                                <option value="Maharashtra">Maharashtra</option>
                                <option value="Karnataka">Karnataka</option>
                                <option value="Tamil Nadu">Tamil Nadu</option>
                                <option value="Delhi">Delhi</option>
                                <option value="Rajasthan">Rajasthan</option>
                                <option value="Madhya Pradesh">Madhya Pradesh</option>
                                <option value="Uttar Pradesh">Uttar Pradesh</option>
                                <option value="West Bengal">West Bengal</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pincode</label>
                            <input type="text" class="form-control" name="pincode" maxlength="6">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="saveClient()">Save Client</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Load clients
function loadClients() {
    fetch('../api/clients.php?action=list')
        .then(r => r.json())
        .then(data => {
            document.getElementById('clientsBody').innerHTML = data.map(c => `
                <tr>
                    <td>${c.id}</td>
                    <td>${c.company_name || 'N/A'}</td>
                    <td>${c.pan || 'N/A'}</td>
                    <td>${c.gstin || 'N/A'}</td>
                    <td>${c.city}</td>
                    <td>${c.state}</td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="viewClient(${c.id})"><i class="fas fa-eye"></i></button>
                        <button class="btn btn-sm btn-warning" onclick="editClient(${c.id})"><i class="fas fa-edit"></i></button>
                    </td>
                </tr>
            `).join('');
        });
}

function saveClient() {
    const form = document.getElementById('addClientForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.csrf_token = formData.get('csrf_token');
    
    fetch('../api/clients.php?action=create', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert('Client added successfully!');
            bootstrap.Modal.getInstance(document.getElementById('addClientModal')).hide();
            loadClients();
        } else {
            alert('Error: ' + res.error);
        }
    });
}

loadClients();
</script>
</body>
</html>

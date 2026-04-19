<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Portal - <?php echo FIRM_NAME; ?></title>
    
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
        .status-step { padding: 10px; border-left: 3px solid #ddd; margin-left: 10px; }
        .status-step.active { border-left-color: #10b981; background: #ecfdf5; }
    </style>
</head>
<body>

<?php
require_once '../includes/config.php';
requireRole(['client']);

// Get client ID for logged-in user
$stmt = $pdo->prepare("SELECT id FROM clients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$clientData = $stmt->fetch();
$clientId = $clientData ? $clientData['id'] : 0;
?>

<div class="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i> <?php echo FIRM_NAME; ?></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="services.php"><i class="fas fa-briefcase"></i> My Services</a></li>
        <li><a href="documents.php"><i class="fas fa-file-upload"></i> Documents</a></li>
        <li><a href="invoices.php"><i class="fas fa-file-invoice"></i> Invoices</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Client Dashboard</h4>
        <span class="text-muted">
            <i class="fas fa-user-circle me-2"></i><?php echo $_SESSION['user_name']; ?>
        </span>
    </div>
    
    <!-- Services Status -->
    <div class="table-card mb-4">
        <h5 class="mb-4"><i class="fas fa-tasks me-2"></i>Service Status</h5>
        <div id="serviceStatus">
            <!-- Loaded via AJAX -->
        </div>
    </div>
    
    <!-- Recent Invoices -->
    <div class="table-card">
        <h5 class="mb-4"><i class="fas fa-file-invoice-dollar me-2"></i>Recent Invoices</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="recentInvoices">
                    <!-- Loaded via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const clientId = <?php echo $clientId; ?>;

// Load service status
fetch('../api/client.php?action=services&client_id=' + clientId)
    .then(r => r.json())
    .then(data => {
        const container = document.getElementById('serviceStatus');
        if (data.length === 0) {
            container.innerHTML = '<p class="text-muted">No active services</p>';
        } else {
            container.innerHTML = data.map(s => `
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h6 class="mb-0">${s.service_name}</h6>
                            <span class="badge bg-${getStatusColor(s.status)}">${s.status}</span>
                        </div>
                        <div class="status-steps">
                            <div class="status-step ${['Lead Created'].includes(s.status) ? 'active' : ''}">✓ Lead Created</div>
                            <div class="status-step ${['Docs Pending', 'Processing', 'Completed'].includes(s.status) ? 'active' : ''}">✓ Documentation</div>
                            <div class="status-step ${['Processing', 'Completed'].includes(s.status) ? 'active' : ''}">✓ Processing</div>
                            <div class="status-step ${['Completed'].includes(s.status) ? 'active' : ''}">✓ Completed</div>
                        </div>
                    </div>
                </div>
            `).join('');
        }
    });

// Load invoices
fetch('../api/client.php?action=invoices&client_id=' + clientId)
    .then(r => r.json())
    .then(data => {
        const tbody = document.getElementById('recentInvoices');
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No invoices</td></tr>';
        } else {
            tbody.innerHTML = data.map(inv => `
                <tr>
                    <td>${inv.invoice_number}</td>
                    <td>${new Date(inv.invoice_date).toLocaleDateString()}</td>
                    <td>₹${parseFloat(inv.grand_total).toFixed(2)}</td>
                    <td><span class="badge bg-${inv.payment_status === 'paid' ? 'success' : 'warning'}">${inv.payment_status}</span></td>
                    <td><a href="../admin/invoice_pdf.php?id=${inv.id}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-download"></i></a></td>
                </tr>
            `).join('');
        }
    });

function getStatusColor(status) {
    const colors = {
        'Lead Created': 'info',
        'Docs Pending': 'warning',
        'Processing': 'primary',
        'Completed': 'success',
        'Invoiced': 'secondary'
    };
    return colors[status] || 'secondary';
}
</script>
</body>
</html>

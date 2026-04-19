<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Dashboard - <?php echo FIRM_NAME; ?></title>
    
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
        .stat-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<?php
require_once '../includes/config.php';
requireRole(['agent']);
?>

<div class="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i> <?php echo FIRM_NAME; ?></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="leads.php"><i class="fas fa-user-plus"></i> My Leads</a></li>
        <li><a href="commissions.php"><i class="fas fa-rupee-sign"></i> Commissions</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Agent Dashboard</h4>
        <span class="text-muted">
            <i class="fas fa-user-circle me-2"></i><?php echo $_SESSION['user_name']; ?>
        </span>
    </div>
    
    <!-- Statistics -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card text-center">
                <h2 class="text-primary" id="totalLeads">0</h2>
                <p class="text-muted mb-0">Total Leads</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card text-center">
                <h2 class="text-success" id="convertedLeads">0</h2>
                <p class="text-muted mb-0">Converted</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card text-center">
                <h2 class="text-warning" id="pendingCommission">₹0</h2>
                <p class="text-muted mb-0">Pending Commission</p>
            </div>
        </div>
    </div>
    
    <!-- Recent Leads -->
    <div class="table-card">
        <h5 class="mb-4"><i class="fas fa-history me-2"></i>Recent Leads</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Commission</th>
                    </tr>
                </thead>
                <tbody id="recentLeads">
                    <!-- Loaded via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Load agent statistics and leads
fetch('../api/agent.php?action=stats')
    .then(r => r.json())
    .then(data => {
        document.getElementById('totalLeads').textContent = data.total_leads || 0;
        document.getElementById('convertedLeads').textContent = data.converted || 0;
        document.getElementById('pendingCommission').textContent = '₹' + (data.pending_commission || 0);
        
        const tbody = document.getElementById('recentLeads');
        if (data.leads && data.leads.length > 0) {
            tbody.innerHTML = data.leads.map(lead => `
                <tr>
                    <td>${new Date(lead.created_at).toLocaleDateString()}</td>
                    <td>${lead.client_name}</td>
                    <td>${lead.service_name}</td>
                    <td><span class="badge bg-${lead.status === 'Completed' ? 'success' : 'info'}">${lead.status}</span></td>
                    <td>₹${parseFloat(lead.commission || 0).toFixed(2)}</td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No leads yet</td></tr>';
        }
    });
</script>
</body>
</html>

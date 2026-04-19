<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo FIRM_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #667eea;
        }
        
        body {
            background: #f8f9fa;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s;
        }
        
        .sidebar-brand {
            padding: 20px;
            font-size: 1.2rem;
            font-weight: bold;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }
        
        .sidebar-menu li a {
            display: block;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            padding-left: 25px;
        }
        
        .sidebar-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border-radius: 10px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .table-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<?php
require_once '../includes/config.php';
requireRole(['admin', 'super_admin']);

// Fetch dashboard statistics
$stats = [];

// Total Clients
$stmt = $pdo->query("SELECT COUNT(*) FROM clients");
$stats['clients'] = $stmt->fetchColumn();

// Total Services
$stmt = $pdo->query("SELECT COUNT(*) FROM service_requests");
$stats['services'] = $stmt->fetchColumn();

// Pending Invoices
$stmt = $pdo->query("SELECT COUNT(*) FROM invoices WHERE payment_status = 'pending'");
$stats['pending_invoices'] = $stmt->fetchColumn();

// Revenue This Month
$stmt = $pdo->query("SELECT SUM(grand_total) FROM invoices WHERE payment_status = 'paid' AND MONTH(invoice_date) = MONTH(CURRENT_DATE())");
$stats['revenue'] = $stmt->fetchColumn() ?: 0;
?>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-building me-2"></i>
        <?php echo FIRM_NAME; ?>
    </div>
    
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="services.php"><i class="fas fa-briefcase"></i> Services</a></li>
        <li><a href="staff.php"><i class="fas fa-user-tie"></i> Staff</a></li>
        <li><a href="agents.php"><i class="fas fa-handshake"></i> Agents</a></li>
        <li><a href="invoices.php"><i class="fas fa-file-invoice-dollar"></i> Invoices</a></li>
        <li><a href="reports.php"><i class="fas fa-chart-line"></i> Reports</a></li>
        <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Navbar -->
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Dashboard</h4>
        <div class="d-flex align-items-center">
            <span class="me-3">
                <i class="fas fa-user-circle me-2"></i>
                <?php echo $_SESSION['user_name']; ?>
                <small class="text-muted">(<?php echo $_SESSION['user_role']; ?>)</small>
            </span>
            <button class="btn btn-sm btn-outline-primary" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Clients</h6>
                        <h3 class="mb-0"><?php echo $stats['clients']; ?></h3>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Active Services</h6>
                        <h3 class="mb-0"><?php echo $stats['services']; ?></h3>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-briefcase"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Pending Invoices</h6>
                        <h3 class="mb-0"><?php echo $stats['pending_invoices']; ?></h3>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Revenue (This Month)</h6>
                        <h3 class="mb-0"><?php echo formatCurrency($stats['revenue']); ?></h3>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity & Charts -->
    <div class="row g-4">
        <div class="col-md-8">
            <div class="table-card">
                <h5 class="mb-4">Recent Service Requests</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="recent-services">
                            <!-- Loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="table-card">
                <h5 class="mb-4">Revenue Overview</h5>
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Load recent services via AJAX
fetch('../api/services.php?action=recent')
    .then(response => response.json())
    .then(data => {
        const tbody = document.getElementById('recent-services');
        if (data.length > 0) {
            tbody.innerHTML = data.map(item => `
                <tr>
                    <td>#${item.id}</td>
                    <td>${item.client_name}</td>
                    <td>${item.service_name}</td>
                    <td><span class="badge bg-${getStatusColor(item.status)}">${item.status}</span></td>
                    <td>${item.grand_total}</td>
                    <td>${new Date(item.created_at).toLocaleDateString()}</td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No recent services</td></tr>';
        }
    });

function getStatusColor(status) {
    const colors = {
        'Lead Created': 'info',
        'Docs Pending': 'warning',
        'Processing': 'primary',
        'Completed': 'success'
    };
    return colors[status] || 'secondary';
}

// Revenue Chart
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Paid', 'Pending'],
        datasets: [{
            data: [<?php echo $stats['revenue']; ?>, <?php echo $stats['pending_invoices'] * 5000; ?>],
            backgroundColor: ['#10b981', '#f59e0b']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
</script>

</body>
</html>

<?php
require_once '../includes/config.php';

// Generate PDF Invoice
if (isset($_GET['id'])) {
    requireRole(['admin', 'staff']);
    
    $stmt = $pdo->prepare("
        SELECT i.*, c.company_name, c.pan as client_pan, c.gstin as client_gstin, 
               c.address, c.city, c.state, c.pincode,
               s.name as service_name, s.sac_code
        FROM invoices i
        JOIN clients c ON i.client_id = c.id
        JOIN service_requests sr ON i.service_request_id = sr.id
        JOIN services s ON sr.service_id = s.id
        WHERE i.id = ?
    ");
    $stmt->execute([$_GET['id']]);
    $invoice = $stmt->fetch();
    
    if (!$invoice) {
        die('Invoice not found');
    }
    
    // Determine GST type (Gujarat is home state for Trust Tax Advisor)
    $isInterState = ($invoice['state'] !== 'Gujarat');
    $gstLabel = $isInterState ? 'IGST' : 'CGST + SGST';
    $gstAmount = $isInterState ? $invoice['igst'] : ($invoice['cgst'] + $invoice['sgst']);
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; padding: 40px; }
            .header { text-align: center; border-bottom: 3px solid #667eea; padding-bottom: 20px; margin-bottom: 30px; }
            .company-name { font-size: 24px; font-weight: bold; color: #667eea; }
            .invoice-title { font-size: 20px; margin-top: 10px; }
            .info-table { width: 100%; margin-bottom: 30px; }
            .info-table td { padding: 8px; vertical-align: top; }
            .label { font-weight: bold; color: #555; }
            .items-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
            .items-table th { background: #667eea; color: white; padding: 12px; text-align: left; }
            .items-table td { padding: 10px; border-bottom: 1px solid #ddd; }
            .total-section { float: right; width: 300px; }
            .total-row { display: flex; justify-content: space-between; padding: 8px; border-bottom: 1px solid #eee; }
            .total-row.final { font-weight: bold; font-size: 18px; border-top: 2px solid #667eea; border-bottom: none; }
            .footer { clear: both; margin-top: 50px; text-align: center; font-size: 12px; color: #777; border-top: 1px solid #ddd; padding-top: 20px; }
            .bank-details { margin-top: 30px; padding: 15px; background: #f9f9f9; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="company-name">' . FIRM_NAME . '</div>
            <div class="invoice-title">TAX INVOICE</div>
        </div>
        
        <table class="info-table">
            <tr>
                <td width="50%">
                    <span class="label">Bill To:</span><br>
                    <strong>' . htmlspecialchars($invoice['company_name']) . '</strong><br>
                    ' . htmlspecialchars($invoice['address']) . '<br>
                    ' . htmlspecialchars($invoice['city']) . ', ' . htmlspecialchars($invoice['state']) . ' - ' . htmlspecialchars($invoice['pincode']) . '<br>
                    PAN: ' . htmlspecialchars($invoice['client_pan']) . '<br>
                    GSTIN: ' . htmlspecialchars($invoice['client_gstin']) . '
                </td>
                <td width="50%">
                    <table style="width: 100%;">
                        <tr><td class="label">Invoice No:</td><td>' . htmlspecialchars($invoice['invoice_number']) . '</td></tr>
                        <tr><td class="label">Invoice Date:</td><td>' . date('d-M-Y', strtotime($invoice['invoice_date'])) . '</td></tr>
                        <tr><td class="label">Service:</td><td>' . htmlspecialchars($invoice['service_name']) . '</td></tr>
                        <tr><td class="label">SAC Code:</td><td>' . htmlspecialchars($invoice['sac_code']) . '</td></tr>
                    </table>
                </td>
            </tr>
        </table>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>SAC</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>' . htmlspecialchars($invoice['service_name']) . '</td>
                    <td>' . htmlspecialchars($invoice['sac_code']) . '</td>
                    <td style="text-align: right;">₹ ' . number_format($invoice['grand_total'] - $invoice['total_tax'], 2) . '</td>
                </tr>
            </tbody>
        </table>
        
        <div class="total-section">
            <div class="total-row">
                <span>Taxable Amount:</span>
                <span>₹ ' . number_format($invoice['grand_total'] - $invoice['total_tax'], 2) . '</span>
            </div>
            <div class="total-row">
                <span>' . $gstLabel . ':</span>
                <span>₹ ' . number_format($gstAmount, 2) . '</span>
            </div>
            <div class="total-row final">
                <span>Grand Total:</span>
                <span>₹ ' . number_format($invoice['grand_total'], 2) . '</span>
            </div>
        </div>
        
        <div class="bank-details">
            <strong>Bank Details for Payment:</strong><br>
            Bank Name: [Your Bank]<br>
            Account Number: [Your Account]<br>
            IFSC Code: [Your IFSC]<br>
            Branch: [Your Branch]
        </div>
        
        <div class="footer">
            This is a computer-generated invoice.<br>
            Thank you for your business!
        </div>
    </body>
    </html>
    ';
    
    // Output as HTML for now (can be converted to PDF using TCPDF/DOMPDF)
    echo $html;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoices - <?php echo FIRM_NAME; ?></title>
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
    </style>
</head>
<body>
<?php requireRole(['admin', 'super_admin']); ?>

<div class="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i> <?php echo FIRM_NAME; ?></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="services.php"><i class="fas fa-briefcase"></i> Services</a></li>
        <li><a href="invoices.php" class="active"><i class="fas fa-file-invoice-dollar"></i> Invoices</a></li>
        <li><a href="../api/auth.php?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h4 class="mb-0">GST Invoices</h4>
        <button class="btn btn-primary" onclick="generateInvoice()"><i class="fas fa-plus me-2"></i>Generate Invoice</button>
    </div>
    
    <div class="table-card">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="invoicesBody"></tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
fetch('../api/invoices.php?action=list')
    .then(r => r.json())
    .then(data => {
        document.getElementById('invoicesBody').innerHTML = data.map(inv => `
            <tr>
                <td>${inv.invoice_number}</td>
                <td>${new Date(inv.invoice_date).toLocaleDateString()}</td>
                <td>${inv.company_name}</td>
                <td>₹ ${parseFloat(inv.grand_total).toFixed(2)}</td>
                <td><span class="badge bg-${inv.payment_status === 'paid' ? 'success' : 'warning'}">${inv.payment_status}</span></td>
                <td>
                    <a href="invoice_pdf.php?id=${inv.id}" target="_blank" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                    <button class="btn btn-sm btn-success"><i class="fas fa-download"></i></button>
                </td>
            </tr>
        `).join('');
    });
</script>
</body>
</html>

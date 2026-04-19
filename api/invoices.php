<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['error' => 'CSRF token validation failed']);
        exit;
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            $stmt = $pdo->query("
                SELECT i.*, c.company_name
                FROM invoices i
                JOIN clients c ON i.client_id = c.id
                ORDER BY i.created_at DESC
            ");
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'create':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $pdo->beginTransaction();
            
            // Generate invoice number
            $invoiceNumber = generateInvoiceNumber($pdo);
            
            // Calculate GST based on client state (Gujarat is home state for Trust Tax Advisor)
            $clientState = $pdo->query("SELECT state FROM clients WHERE id = " . $input['client_id'])->fetchColumn();
            $isInterState = ($clientState !== 'Gujarat'); // Gujarat is home state
            
            $serviceData = $pdo->query("
                SELECT base_charge, gst_rate 
                FROM services s 
                JOIN service_requests sr ON s.id = sr.service_id 
                WHERE sr.id = " . $input['service_request_id']
            )->fetch();
            
            $baseAmount = $serviceData['base_charge'];
            $gstRate = $serviceData['gst_rate'];
            $gstCalc = calculateGST($baseAmount, $gstRate, $isInterState);
            $grandTotal = $baseAmount + $gstCalc['total'];
            
            $stmt = $pdo->prepare("
                INSERT INTO invoices 
                (invoice_number, service_request_id, client_id, invoice_date, 
                 cgst, sgst, igst, total_tax, grand_total)
                VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $invoiceNumber,
                $input['service_request_id'],
                $input['client_id'],
                $gstCalc['cgst'],
                $gstCalc['sgst'],
                $gstCalc['igst'],
                $gstCalc['total'],
                $grandTotal
            ]);
            
            $invoiceId = $pdo->lastInsertId();
            
            // Update service request status
            $pdo->prepare("UPDATE service_requests SET status = 'Invoiced' WHERE id = ?")
                ->execute([$input['service_request_id']]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'invoice_id' => $invoiceId]);
            break;
            
        case 'update_status':
            requireRole(['admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $pdo->prepare("UPDATE invoices SET payment_status = ? WHERE id = ?");
            $stmt->execute([$input['status'], $input['id']]);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>

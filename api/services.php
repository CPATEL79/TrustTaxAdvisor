<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

// Verify CSRF for POST requests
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
        case 'recent':
            // Get recent service requests
            $stmt = $pdo->query("
                SELECT sr.*, c.company_name as client_name, s.name as service_name
                FROM service_requests sr
                JOIN clients c ON sr.client_id = c.id
                JOIN services s ON sr.service_id = s.id
                ORDER BY sr.created_at DESC
                LIMIT 10
            ");
            $services = $stmt->fetchAll();
            foreach ($services as &$s) {
                $s['grand_total'] = formatCurrency($s['grand_total']);
            }
            echo json_encode($services);
            break;
            
        case 'create_service':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $pdo->prepare("
                INSERT INTO service_requests 
                (client_id, service_id, assigned_staff_id, form_data, total_amount, gst_amount, grand_total)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $serviceData = $pdo->query("SELECT base_charge, gst_rate FROM services WHERE id = " . $input['service_id'])->fetch();
            $baseAmount = $serviceData['base_charge'];
            $gstRate = $serviceData['gst_rate'];
            $gstCalc = calculateGST($baseAmount, $gstRate, false);
            $grandTotal = $baseAmount + $gstCalc['total'];
            
            $stmt->execute([
                $input['client_id'],
                $input['service_id'],
                $input['assigned_staff_id'] ?? null,
                json_encode($input['form_data'] ?? []),
                $baseAmount,
                $gstCalc['total'],
                $grandTotal
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Service request created']);
            break;
            
        case 'update_stage':
            requireRole(['admin', 'staff']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $pdo->beginTransaction();
            
            // Update service request status
            $stmt = $pdo->prepare("UPDATE service_requests SET status = ? WHERE id = ?");
            $stmt->execute([$input['stage_name'], $input['service_request_id']]);
            
            // Log stage change
            $stmt = $pdo->prepare("
                INSERT INTO service_stages (service_request_id, stage_name, updated_by, remarks)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $input['service_request_id'],
                $input['stage_name'],
                $_SESSION['user_id'],
                $input['remarks'] ?? ''
            ]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Stage updated successfully']);
            break;
            
        case 'get_services':
            $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1");
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'get_clients':
            $stmt = $pdo->query("SELECT id, company_name, pan, gstin FROM clients");
            echo json_encode($stmt->fetchAll());
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>

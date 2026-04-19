<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'stats':
            // Get agent statistics
            $agentId = $_SESSION['user_id'];
            
            // Total leads
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM clients WHERE assigned_agent_id = ?
            ");
            $stmt->execute([$agentId]);
            $totalLeads = $stmt->fetchColumn();
            
            // Converted (clients with completed services)
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT c.id) 
                FROM clients c
                JOIN service_requests sr ON c.id = sr.client_id
                WHERE c.assigned_agent_id = ? AND sr.status = 'Completed'
            ");
            $stmt->execute([$agentId]);
            $converted = $stmt->fetchColumn();
            
            // Pending commission
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(commission_amount), 0) 
                FROM commissions 
                WHERE agent_id = ? AND status = 'pending'
            ");
            $stmt->execute([$agentId]);
            $pendingCommission = $stmt->fetchColumn();
            
            // Recent leads
            $stmt = $pdo->prepare("
                SELECT c.id, c.company_name, sr.status, s.name as service_name, 
                       comm.commission_amount as commission, sr.created_at
                FROM clients c
                LEFT JOIN service_requests sr ON c.id = sr.client_id
                LEFT JOIN services s ON sr.service_id = s.id
                LEFT JOIN commissions comm ON sr.id = comm.service_request_id
                WHERE c.assigned_agent_id = ?
                ORDER BY sr.created_at DESC
                LIMIT 10
            ");
            $stmt->execute([$agentId]);
            $leads = $stmt->fetchAll();
            
            echo json_encode([
                'total_leads' => $totalLeads,
                'converted' => $converted,
                'pending_commission' => $pendingCommission,
                'leads' => $leads
            ]);
            break;
            
        case 'create_lead':
            requireRole(['agent']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                http_response_code(403);
                echo json_encode(['error' => 'CSRF token validation failed']);
                exit;
            }
            
            $pdo->beginTransaction();
            
            // Create client
            $stmt = $pdo->prepare("
                INSERT INTO clients (company_name, pan, gstin, city, state, assigned_agent_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $input['company_name'],
                strtoupper($input['pan'] ?? ''),
                strtoupper($input['gstin'] ?? ''),
                $input['city'],
                $input['state'],
                $_SESSION['user_id']
            ]);
            
            $clientId = $pdo->lastInsertId();
            
            // Create service request if service selected
            if (!empty($input['service_id'])) {
                $serviceData = $pdo->query("SELECT base_charge, gst_rate FROM services WHERE id = " . $input['service_id'])->fetch();
                $gstCalc = calculateGST($serviceData['base_charge'], $serviceData['gst_rate'], false);
                
                $stmt = $pdo->prepare("
                    INSERT INTO service_requests (client_id, service_id, status, total_amount, gst_amount, grand_total)
                    VALUES (?, ?, 'Lead Created', ?, ?, ?)
                ");
                $stmt->execute([
                    $clientId,
                    $input['service_id'],
                    $serviceData['base_charge'],
                    $gstCalc['total'],
                    $serviceData['base_charge'] + $gstCalc['total']
                ]);
                
                // Create commission record (e.g., 10% of base charge)
                $commissionAmount = $serviceData['base_charge'] * 0.10;
                $stmt = $pdo->prepare("
                    INSERT INTO commissions (agent_id, service_request_id, commission_amount)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $pdo->lastInsertId(), $commissionAmount]);
            }
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Lead created successfully']);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>

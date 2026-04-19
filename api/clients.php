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
            $stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'create':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate PAN if provided
            if (!empty($input['pan']) && !validatePAN($input['pan'])) {
                echo json_encode(['error' => 'Invalid PAN format']);
                exit;
            }
            
            // Validate GSTIN if provided
            if (!empty($input['gstin']) && !validateGSTIN($input['gstin'])) {
                echo json_encode(['error' => 'Invalid GSTIN format']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO clients 
                (company_name, pan, gstin, address, city, state, pincode)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $input['company_name'],
                strtoupper($input['pan'] ?? ''),
                strtoupper($input['gstin'] ?? ''),
                $input['address'],
                $input['city'],
                $input['state'],
                $input['pincode']
            ]);
            
            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
            break;
            
        case 'update':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $pdo->prepare("
                UPDATE clients SET 
                company_name = ?, pan = ?, gstin = ?, address = ?, 
                city = ?, state = ?, pincode = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $input['company_name'],
                strtoupper($input['pan'] ?? ''),
                strtoupper($input['gstin'] ?? ''),
                $input['address'],
                $input['city'],
                $input['state'],
                $input['pincode'],
                $input['id']
            ]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'delete':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
            $stmt->execute([$input['id']]);
            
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

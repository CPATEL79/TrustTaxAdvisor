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
        case 'create':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Define default workflow stages
            $defaultStages = ['Lead Created', 'Docs Pending', 'Processing', 'Completed'];
            
            $stmt = $pdo->prepare("
                INSERT INTO services (name, sac_code, gst_rate, base_charge, description, is_active)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $input['name'],
                strtoupper($input['sac_code']),
                $input['gst_rate'],
                $input['base_charge'],
                $input['description'] ?? '',
                $input['is_active'] ?? 1
            ]);
            
            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
            break;
            
        case 'update':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $pdo->prepare("
                UPDATE services SET 
                name = ?, sac_code = ?, gst_rate = ?, base_charge = ?, 
                description = ?, is_active = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $input['name'],
                strtoupper($input['sac_code']),
                $input['gst_rate'],
                $input['base_charge'],
                $input['description'] ?? '',
                $input['is_active'] ?? 1,
                $input['id']
            ]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'delete':
            requireRole(['admin', 'super_admin']);
            $input = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $pdo->prepare("UPDATE services SET is_active = 0 WHERE id = ?");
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

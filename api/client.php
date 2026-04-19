<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$clientId = $_GET['client_id'] ?? 0;

try {
    switch ($action) {
        case 'services':
            // Get services for client
            $stmt = $pdo->prepare("
                SELECT sr.*, s.name as service_name
                FROM service_requests sr
                JOIN services s ON sr.service_id = s.id
                WHERE sr.client_id = ?
                ORDER BY sr.created_at DESC
            ");
            $stmt->execute([$clientId]);
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'invoices':
            // Get invoices for client
            $stmt = $pdo->prepare("
                SELECT * FROM invoices WHERE client_id = ? ORDER BY invoice_date DESC LIMIT 10
            ");
            $stmt->execute([$clientId]);
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'documents':
            // Get documents for client
            $stmt = $pdo->prepare("
                SELECT * FROM documents WHERE client_id = ? ORDER BY created_at DESC
            ");
            $stmt->execute([$clientId]);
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

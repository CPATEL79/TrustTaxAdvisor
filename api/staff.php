<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'tasks':
            // Get tasks assigned to logged-in staff
            $stmt = $pdo->prepare("
                SELECT sr.*, c.company_name as client_name, s.name as service_name
                FROM service_requests sr
                JOIN clients c ON sr.client_id = c.id
                JOIN services s ON sr.service_id = s.id
                WHERE sr.assigned_staff_id = ?
                ORDER BY sr.created_at DESC
            ");
            $stmt->execute([$_SESSION['user_id']]);
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'all_tasks':
            // Get all tasks for admin view
            $stmt = $pdo->query("
                SELECT sr.*, c.company_name as client_name, s.name as service_name,
                       u.name as staff_name
                FROM service_requests sr
                JOIN clients c ON sr.client_id = c.id
                JOIN services s ON sr.service_id = s.id
                LEFT JOIN users u ON sr.assigned_staff_id = u.id
                ORDER BY sr.created_at DESC
            ");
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

<?php
require_once '../includes/config.php';

// Handle Login
if (isset($_POST['login'])) {
    // Verify CSRF Token
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        die('CSRF token validation failed');
    }
    
    $email = clean($_POST['email']);
    $password = $_POST['password'];
    
    try {
        // Fetch user with role
        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.email = ? AND u.status = 'active'
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session ID for security
            session_regenerate_id(true);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role_name'];
            $_SESSION['login_time'] = time();
            
            // Redirect based on role
            switch ($user['role_name']) {
                case 'super_admin':
                case 'admin':
                    header('Location: ../admin/dashboard.php');
                    break;
                case 'staff':
                    header('Location: ../staff/dashboard.php');
                    break;
                case 'agent':
                    header('Location: ../agent/dashboard.php');
                    break;
                case 'client':
                    header('Location: ../client/dashboard.php');
                    break;
                default:
                    header('Location: ../index.php?error=invalid_role');
            }
            exit;
        } else {
            header('Location: ../index.php?error=1');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        header('Location: ../index.php?error=1');
        exit;
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit;
}
?>

<?php
/**
 * Password Reset API
 * Handles password reset requests
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';

header('Content-Type: application/json');

try {
    $user = new User();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    if ($action === 'reset') {
        // Reset password with code
        $email = $_POST['email'] ?? '';
        $code = $_POST['code'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($code) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        $result = $user->resetPassword($email, $code, $password);
        echo json_encode($result);
        
    } elseif ($action === 'resend') {
        // Resend reset code
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Email is required']);
            exit;
        }
        
        $result = $user->sendPasswordResetCode($email);
        echo json_encode($result);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("Password Reset API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>

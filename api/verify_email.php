<?php
/**
 * Email Verification API
 * Handles email verification requests
 */
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response
ini_set('log_errors', 1);

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';

header('Content-Type: application/json');

try {
    $user = new User();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    if ($action === 'verify') {
        // Verify email with code
        $email = $_POST['email'] ?? '';
        $code = $_POST['code'] ?? '';
        
        if (empty($email) || empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Email and code are required']);
            exit;
        }
        
        $result = $user->verifyEmail($email, $code);
        echo json_encode($result);
        
    } elseif ($action === 'resend') {
        // Resend verification code
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Email is required']);
            exit;
        }
        
        // Get user to get their name
        $userData = $user->getUserByEmail($email);
        $userName = $userData ? ($userData['full_name'] ?: $userData['username']) : '';
        
        $result = $user->sendVerificationCode($email, $userName);
        echo json_encode($result);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("Verification API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>

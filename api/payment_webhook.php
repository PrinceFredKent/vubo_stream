<?php
/**
 * Flutterwave Payment Webhook
 * Receives payment notifications from Flutterwave
 */
require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Subscription.php';
require_once '../classes/FlutterwaveGateway.php';

// Get webhook payload
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

// Log webhook for debugging
error_log("Flutterwave Webhook Received: " . $payload);

if ($data) {
    $payment = new FlutterwaveGateway();
    $result = $payment->handleWebhook($data);
    
    if ($result) {
        http_response_code(200);
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Webhook processing failed']);
    }
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payload']);
}
?>

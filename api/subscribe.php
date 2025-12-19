<?php
/**
 * Subscribe API Endpoint
 * Handles subscription creation and activation
 */

header('Content-Type: application/json');
session_start();

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';
require_once '../classes/Subscription.php';

$user = new User();
$subscription = new Subscription();

// Check if user is logged in
if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to subscribe']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['plan_id'])) {
    echo json_encode(['success' => false, 'message' => 'Plan ID is required']);
    exit;
}

$planId = (int)$data['plan_id'];
$paymentMethod = $data['payment_method'] ?? 'pending';
$paymentReference = $data['payment_reference'] ?? null;

// Subscribe user to plan
$result = $subscription->subscribeToPlan(
    $user->getCurrentUserId(),
    $planId,
    $paymentMethod,
    $paymentReference
);

echo json_encode($result);

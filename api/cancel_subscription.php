<?php
/**
 * Cancel Subscription API Endpoint
 * Handles subscription cancellation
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
    echo json_encode(['success' => false, 'message' => 'Please login to cancel subscription']);
    exit;
}

// Cancel subscription
$result = $subscription->cancelSubscription($user->getCurrentUserId());

echo json_encode($result);

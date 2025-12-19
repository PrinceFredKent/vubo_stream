<?php
/**
 * API endpoint to decrement trial watch count
 */
require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';
require_once '../classes/Subscription.php';

header('Content-Type: application/json');

$user = new User();

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$userId = $user->getCurrentUserId();

// Check if user has subscription - don't decrement if they do
$subscription = new Subscription();
if ($subscription->isSubscriptionActive($userId)) {
    echo json_encode(['success' => true, 'message' => 'Subscription active, no trial decrement']);
    exit;
}

// Decrement trial watch
if ($user->decrementTrialWatch($userId)) {
    $remaining = $user->getTrialWatchesRemaining($userId);
    echo json_encode([
        'success' => true,
        'trials_remaining' => $remaining,
        'message' => 'Trial watch decremented'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to decrement trial']);
}
?>

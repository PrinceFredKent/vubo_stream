<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Series.php';

$user = new User();

// Check if user is logged in
if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get request data
$data = json_decode(file_get_contents('php://input'), true);
$seriesId = $data['series_id'] ?? 0;

if (!$seriesId) {
    echo json_encode(['success' => false, 'message' => 'Series ID is required']);
    exit;
}

$series = new Series();
$userId = $user->getCurrentUserId();

// Check if already in favorites
$isFavorite = $series->isFavorite($userId, $seriesId);

if ($isFavorite) {
    // Remove from favorites
    $result = $series->removeFromFavorites($userId, $seriesId);
    if ($result['success']) {
        echo json_encode(['success' => true, 'action' => 'removed', 'message' => 'Removed from favorites']);
    } else {
        echo json_encode($result);
    }
} else {
    // Add to favorites
    $result = $series->addToFavorites($userId, $seriesId);
    if ($result['success']) {
        echo json_encode(['success' => true, 'action' => 'added', 'message' => 'Added to favorites']);
    } else {
        echo json_encode($result);
    }
}
?>

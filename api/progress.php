<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Movie.php';

$user = new User();

// Check if user is logged in
if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$movie = new Movie();
$userId = $user->getCurrentUserId();

// Get request data
$data = json_decode(file_get_contents('php://input'), true);
$movieId = $data['movie_id'] ?? 0;
$progress = $data['progress'] ?? 0;

if (!$movieId) {
    echo json_encode(['success' => false, 'message' => 'Invalid movie ID']);
    exit;
}

// Update watch progress
if ($movie->updateWatchProgress($userId, $movieId, $progress)) {
    echo json_encode(['success' => true, 'message' => 'Progress saved']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save progress']);
}
?>

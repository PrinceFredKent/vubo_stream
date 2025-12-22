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
$episodeId = $data['episode_id'] ?? 0;
$progress = $data['progress'] ?? 0;
$completed = $data['completed'] ?? false;

if (!$episodeId) {
    echo json_encode(['success' => false, 'message' => 'Episode ID is required']);
    exit;
}

$series = new Series();
$userId = $user->getCurrentUserId();

// Update progress
if ($series->updateEpisodeProgress($userId, $episodeId, $progress, $completed)) {
    echo json_encode([
        'success' => true,
        'message' => 'Progress saved',
        'progress' => $progress,
        'completed' => $completed
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save progress']);
}
?>

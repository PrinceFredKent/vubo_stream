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

if (!$movieId) {
    echo json_encode(['success' => false, 'message' => 'Invalid movie ID']);
    exit;
}

// Check if already in favorites
$isFavorite = $movie->isFavorite($userId, $movieId);

if ($isFavorite) {
    // Remove from favorites
    $result = $movie->removeFromFavorites($userId, $movieId);
    $result['action'] = 'removed';
} else {
    // Add to favorites
    $result = $movie->addToFavorites($userId, $movieId);
    $result['action'] = 'added';
}

echo json_encode($result);
?>

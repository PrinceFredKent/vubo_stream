<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Movie.php';
require_once __DIR__ . '/../classes/Series.php';

header('Content-Type: application/json');

$user = new User();

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to manage your list']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$type = $_POST['type'] ?? ''; // 'movie' or 'series'
$id = $_POST['id'] ?? 0;

if (!$id || !$type || !$action) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$result = ['success' => false, 'message' => 'Unknown error'];

if ($type === 'movie') {
    $movie = new Movie();
    if ($action === 'add') {
        $result = $movie->addToFavorites($userId, $id);
    } elseif ($action === 'remove') {
        $result = $movie->removeFromFavorites($userId, $id);
    }
} elseif ($type === 'series') {
    $series = new Series();
    if ($action === 'add') {
        $result = $series->addToFavorites($userId, $id);
    } elseif ($action === 'remove') {
        $result = $series->removeFromFavorites($userId, $id);
    }
} else {
    $result = ['success' => false, 'message' => 'Invalid content type'];
}

echo json_encode($result);

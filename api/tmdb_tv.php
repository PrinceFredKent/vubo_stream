<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/TMDB.php';

$user = new User();

// Check if user is admin
if (!$user->isLoggedIn() || !$user->isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tmdb = new TMDB();

// Get request data
$action = $_GET['action'] ?? '';

if ($action === 'search') {
    $query = $_GET['query'] ?? '';
    
    if (empty($query)) {
        echo json_encode(['success' => false, 'message' => 'Query is required']);
        exit;
    }
    
    $result = $tmdb->searchTVShows($query);
    echo json_encode($result);
    
} elseif ($action === 'details') {
    $tmdbId = $_GET['tmdb_id'] ?? 0;
    
    if (!$tmdbId) {
        echo json_encode(['success' => false, 'message' => 'TMDB ID is required']);
        exit;
    }
    
    $result = $tmdb->getTVShowDetails($tmdbId);
    echo json_encode($result);
    
} elseif ($action === 'season') {
    $tmdbId = $_GET['tmdb_id'] ?? 0;
    $seasonNumber = $_GET['season_number'] ?? 0;
    
    if (!$tmdbId || !$seasonNumber) {
        echo json_encode(['success' => false, 'message' => 'TMDB ID and season number are required']);
        exit;
    }
    
    $result = $tmdb->getSeasonDetails($tmdbId, $seasonNumber);
    echo json_encode($result);
    
} elseif ($action === 'popular') {
    $page = $_GET['page'] ?? 1;
    $result = $tmdb->getPopularTVShows($page);
    echo json_encode($result);
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>

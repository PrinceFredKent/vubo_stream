<?php
/**
 * Generate Subtitles API
 * Triggers the subtitle generation process
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/SubtitleGenerator.php';

$user = new User();

// Check if user is admin
if (!$user->isLoggedIn() || !$user->isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$mediaId = $_POST['media_id'] ?? 0;
$mediaType = $_POST['media_type'] ?? 'movie'; // 'movie' or 'episode'
$language = $_POST['language'] ?? 'en';
$inputPath = $_POST['file_path'] ?? '';

if (!$mediaId || !$inputPath) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// Security: Prevent accessing files outside of assets
if (!str_contains($inputPath, 'assets/')) {
    echo json_encode(['success' => false, 'message' => 'Invalid file path']);
    exit;
}

$generator = new SubtitleGenerator();
$result = $generator->generate($mediaId, $mediaType, $inputPath, $language);

echo json_encode($result);
?>

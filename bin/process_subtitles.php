<?php
/**
 * Background Subtitle Processing Script
 * Usage: php bin/process_subtitles.php [media_id] [media_type] [file_path] [language]
 * Note: file_path is less relevant for OpenSubtitles logic but kept for compatibility
 */

// Define project root
define('PROJECT_ROOT', dirname(__DIR__));

// Load dependencies
require_once PROJECT_ROOT . '/config/config.php';
require_once PROJECT_ROOT . '/classes/Database.php';
require_once PROJECT_ROOT . '/classes/SubtitleGenerator.php';

// Parse arguments
$mediaId = $argv[1] ?? 0;
$mediaType = $argv[2] ?? ''; // 'movie' or 'episode'
$filePath = $argv[3] ?? '';
$language = $argv[4] ?? 'en';

// Quick validation
if (!$mediaId || !$mediaType || !$filePath) {
    logMessage("Error: Missing required arguments. ID: $mediaId, Type: $mediaType, Path: $filePath");
    exit(1);
}

logMessage("Starting OpenSubtitles search for $mediaType #$mediaId ($language)");

try {
    $generator = new SubtitleGenerator();
    $result = $generator->generate($mediaId, $mediaType, $filePath, $language);

    if ($result['success']) {
        logMessage("Success: " . $result['message']);
    } else {
        logMessage("Failed: " . $result['message']);
    }
} catch (Exception $e) {
    logMessage("Exception: " . $e->getMessage());
}

function logMessage($msg) {
    $logFile = PROJECT_ROOT . '/logs/subtitle_process.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $msg" . PHP_EOL, FILE_APPEND);
}

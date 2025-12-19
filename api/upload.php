<?php
/**
 * File Upload Handler
 * Handles video and image uploads for movies
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';

$user = new User();

// Check if user is admin
if (!$user->isLoggedIn() || !$user->isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['file'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$fileType = $_POST['file_type'] ?? 'video'; // 'video' or 'image'

// Validate file
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Upload error: ' . $file['error']]);
    exit;
}

// Check if it's a chunked upload
$isChunked = isset($_POST['chunk_index']);
$uuid = $_POST['uuid'] ?? '';
$chunkIndex = (int)($_POST['chunk_index'] ?? 0);
$totalChunks = (int)($_POST['total_chunks'] ?? 1);
$originalName = $_POST['original_name'] ?? $file['name'];

// Get file extension from original name
$fileName = $originalName;
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Validate file type
if ($fileType === 'video') {
    $allowedExts = [
        'mp4', 'avi', 'mov', 'mkv', 'wmv', 'flv', 'webm', 'ogg', 
        'm4v', '3gp', 'mpg', 'mpeg', 'ts', 'vob', 'ogv', 'm2ts',
        'mts', 'divx', 'xvid', 'f4v', 'rm', 'rmvb', 'asf'
    ];
    $uploadDir = __DIR__ . '/../assets/videos/';
    $urlPath = 'assets/videos/';
} else {
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'svg'];
    $uploadDir = __DIR__ . '/../assets/images/movies/';
    $urlPath = 'assets/images/movies/';
}

if (!in_array($fileExt, $allowedExts)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: ' . implode(', ', $allowedExts)]);
    exit;
}

// Create upload directory if it doesn't exist
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
        exit;
    }
}

// Handle Chunked Upload
if ($isChunked) {
    $tempFileName = 'temp_' . $uuid . '.' . $fileExt;
    $tempFilePath = $uploadDir . $tempFileName;
    
    // Append chunk to temp file
    // Open in append mode ('ab' for binary append)
    $out = fopen($tempFilePath, $chunkIndex === 0 ? 'wb' : 'ab');
    $in = fopen($file['tmp_name'], 'rb');
    
    if ($out && $in) {
        while ($buff = fread($in, 4096)) {
            fwrite($out, $buff);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to open input/output streams']);
        exit;
    }
    
    fclose($in);
    fclose($out);
    
    // If this is the last chunk, rename to final filename
    if ($chunkIndex === $totalChunks - 1) {
        $finalFileName = uniqid() . '_' . time() . '.' . $fileExt;
        $finalFilePath = $uploadDir . $finalFileName;
        
        if (rename($tempFilePath, $finalFilePath)) {
            echo json_encode([
                'success' => true,
                'message' => 'File uploaded successfully',
                'file_path' => $urlPath . $finalFileName,
                'file_name' => $finalFileName,
                'file_size' => filesize($finalFilePath)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to rename final file']);
        }
    } else {
        // Successful chunk upload
        echo json_encode(['success' => true, 'chunk_index' => $chunkIndex]);
    }
    exit;
}

// Fallback for non-chunked uploads (standard)
// Generate unique filename
$newFileName = uniqid() . '_' . time() . '.' . $fileExt;
$uploadPath = $uploadDir . $newFileName;
$fileUrl = $urlPath . $newFileName;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    echo json_encode([
        'success' => true,
        'message' => 'File uploaded successfully',
        'file_path' => $fileUrl,
        'file_name' => $newFileName,
        'file_size' => filesize($uploadPath)
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to move uploaded file'
    ]);
}
?>

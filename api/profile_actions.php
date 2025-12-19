<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = new User();

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $user->getCurrentUserId();
$action = $_POST['action'] ?? '';



switch ($action) {
    case 'create':
        $name = trim($_POST['name'] ?? '');
        $isKid = isset($_POST['is_kid']) ? 1 : 0;
        // Basic avatar selection or random default
        $avatar = $_POST['avatar'] ?? 'assets/img/favicon.png'; 
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Profile name is required']);
            exit;
        }

        echo json_encode($user->createProfile($userId, $name, $avatar, $isKid));
        break;

    case 'delete':
        $profileId = $_POST['profile_id'] ?? 0;
        if (!$profileId) {
            echo json_encode(['success' => false, 'message' => 'Profile ID required']);
            exit;
        }
        echo json_encode($user->deleteProfile($profileId, $userId));
        break;

    case 'update':
        $profileId = $_POST['profile_id'] ?? 0;
        if (!$profileId) {
            echo json_encode(['success' => false, 'message' => 'Profile ID required']);
            exit;
        }
        
        $data = [];
        if (isset($_POST['name'])) $data['name'] = trim($_POST['name']);
        if (isset($_POST['is_kid'])) $data['is_kid'] = isset($_POST['is_kid']) ? 1 : 0; // Checkbox handling
        // Add avatar handling if we enable it in UI later
        
        echo json_encode($user->updateProfileEntity($profileId, $userId, $data));
        break;

    case 'select':
    case 'select_profile':
        $profileId = $_POST['profile_id'] ?? 0;
        $profile = $user->getProfile($profileId);
        
        if ($profile && $profile['user_id'] == $userId) {
            $_SESSION['profile_id'] = $profile['id'];
            $_SESSION['profile_name'] = $profile['name'];
            $_SESSION['profile_avatar'] = $profile['avatar'];
            $_SESSION['is_kid'] = $profile['is_kid'];
            
            echo json_encode(['success' => true, 'message' => 'Profile selected']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid profile']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>

<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
$user = new User();
// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}
$userId = $user->getCurrentUserId();
$db = new Database();
$conn = $db->getConnection();
// Get all notifications for user
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Mark all as read
if (!empty($notifications)) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="notifications-page mt-page">
        <div class="container">
            <h1 class="page-title">Notifications</h1>
            
            <?php if (!empty($notifications)): ?>
            <div class="notifications-list">
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                        <div class="notification-icon">
                            <?php
                            $icon = '🔔';
                            if (strpos($notification['type'], 'new_') === 0) $icon = '🎬';
                            if ($notification['type'] === 'subscription') $icon = '💳';
                            if ($notification['type'] === 'system') $icon = '⚙️';
                            echo $icon;
                            ?>
                        </div>
                        <div class="notification-content">
                            <h4 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h4>
                            <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <span class="notification-time"><?php echo timeAgo($notification['created_at']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state" style="text-align: center; padding: 4rem 0;">
                <h2>No notifications yet</h2>
                <p class="text-secondary" style="margin-bottom: 2rem;">
                    We'll notify you when there's new content or important updates.
                </p>
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">Browse Content</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/notifications.js"></script>
    <?php include 'includes/footer.php'; ?>
    
    <style>
        .notifications-list {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .notification-item {
            display: flex;
            gap: 1.5rem;
            padding: 1.5rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            margin-bottom: 1rem;
            transition: var(--transition-fast);
        }
        
        .notification-item:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.2);
        }
        
        .notification-item.unread {
            border-left: 4px solid var(--primary-red);
        }
        
        .notification-icon {
            font-size: 2rem;
            flex-shrink: 0;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .notification-message {
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            line-height: 1.5;
        }
        
        .notification-time {
            font-size: 0.85rem;
            color: var(--text-muted);
        }
    </style>
</body>
</html>
<?php
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
    return date('F j, Y', $time);
}
?>

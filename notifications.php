<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
require_once 'classes/Series.php';
$user = new User();
$movieClass = new Movie();
$seriesClass = new Series();
// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}
$userId = $user->getCurrentUserId();
$db = new Database();
$conn = $db->getConnection();

// Get only physical notifications for user
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 100
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark as read
if (!empty($notifications)) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
}

// Format for display
$systemNotifications = [];
foreach ($notifications as $n) {
    $systemNotifications[] = [
        'title' => $n['title'],
        'message' => $n['message'],
        'type' => $n['type'],
        'created_at' => $n['created_at'],
        'is_read' => $n['is_read'],
        'link' => '#'
    ];
}

// Add virtual notifications for new content (last 7 days)
$recentMovies = $movieClass->getRecentlyAdded(7, 24);
$recentSeries = $seriesClass->getRecentlyAdded(7, 24);

// Get user favorites if logged in for the cards
$userMovieFavorites = [];
$userSeriesFavorites = [];
if ($user->isLoggedIn()) {
    $favMovies = $movieClass->getUserFavorites($userId);
    $userMovieFavorites = array_column($favMovies, 'id');
    
    $favSeries = $seriesClass->getUserFavorites($userId);
    $userSeriesFavorites = array_column($favSeries, 'id');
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
    <link rel="stylesheet" href="assets/css/browse.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="notifications-page mt-page">
        <div class="container">
            <h1 class="page-title">What's New</h1>
            
            <!-- New Content Section -->
            <?php if (!empty($recentMovies) || !empty($recentSeries)): ?>
            <section class="new-content-notifications" style="margin-bottom: 4rem;">
                <h2 style="margin-bottom: 2rem; font-size: 1.8rem;">Recently Added</h2>
                <div class="movies-grid">
                    <?php 
                    // Combine and sort recent content
                    $allRecent = [];
                    foreach ($recentMovies as $m) {
                        $m['content_type'] = 'movie';
                        $allRecent[] = $m;
                    }
                    foreach ($recentSeries as $s) {
                        $s['content_type'] = 'series';
                        $allRecent[] = $s;
                    }
                    usort($allRecent, function($a, $b) {
                        return strtotime($b['created_at']) - strtotime($a['created_at']);
                    });

                    foreach ($allRecent as $item): 
                        $isMovie = $item['content_type'] === 'movie';
                        $link = $isMovie ? 'watch.php?id=' . $item['id'] : 'series_detail.php?id=' . $item['id'];
                        $thumbnail = $isMovie ? $item['thumbnail'] : ($item['thumbnail'] ?? $item['poster'] ?? 'assets/img/placeholder.jpg');
                        $isFav = $isMovie ? in_array($item['id'], $userMovieFavorites) : in_array($item['id'], $userSeriesFavorites);
                    ?>
                        <div class="movie-card">
                            <?php if (!empty($item['vj'])): ?>
                                <div class="vj-badge"><?php echo htmlspecialchars($item['vj']); ?></div>
                            <?php endif; ?>

                            <div class="new-badge">New</div>
                            
                            <?php if ($user->isLoggedIn()): ?>
                                <div role="button" class="mylist-btn <?php echo $isFav ? 'added' : ''; ?>" 
                                        onclick="toggleMyList(event, <?php echo $item['id']; ?>, '<?php echo $item['content_type']; ?>')"
                                        title="<?php echo $isFav ? 'Remove from My List' : 'Add to My List'; ?>">
                                    <?php echo $isFav ? '✓' : '+'; ?>
                                </div>
                            <?php endif; ?>

                            <div class="content-type-badge <?php echo $item['content_type']; ?>">
                                <?php echo $isMovie ? 'MOVIE' : 'SERIES'; ?>
                            </div>

                            <a href="<?php echo $link; ?>" class="movie-card-link">
                                <img src="<?php echo htmlspecialchars($thumbnail); ?>" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>"
                                     onerror="this.src='assets/img/placeholder.jpg'">
                                <div class="movie-card-overlay">
                                    <h4 class="movie-card-title"><?php echo htmlspecialchars($item['title']); ?></h4>
                                    <div class="movie-card-info">
                                        <span class="movie-rating">⭐ <?php echo number_format($item['rating'], 1); ?></span>
                                        <span><?php echo $item['release_year']; ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- System Notifications Section -->
            <h2 style="margin-bottom: 2rem; font-size: 1.8rem;">General Updates</h2>
            <?php if (!empty($systemNotifications)): ?>
            <div class="notifications-list">
                <?php foreach ($systemNotifications as $notification): ?>
                    <a href="<?php echo htmlspecialchars($notification['link']); ?>" class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                        <div class="notification-icon">
                            <?php
                            $icon = '🔔';
                            $type = $notification['type'];
                            if ($type === 'subscription') $icon = '💳';
                            if ($type === 'system') $icon = '⚙️';
                            echo $icon;
                            ?>
                        </div>
                        <div class="notification-content">
                            <h4 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h4>
                            <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <span class="notification-time"><?php echo timeAgo($notification['created_at']); ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php elseif (empty($recentMovies) && empty($recentSeries)): ?>
            <div class="empty-state" style="text-align: center; padding: 4rem 0;">
                <h2>No notifications yet</h2>
                <p class="text-secondary" style="margin-bottom: 2rem;">
                    We'll notify you when there's new content or important updates.
                </p>
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">Browse Content</a>
            </div>
            <?php else: ?>
                <p class="text-secondary">No additional updates at this time.</p>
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
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .notification-item:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary-red);
            transform: translateX(5px);
        }
        
        .notification-item.unread {
            background: rgba(255, 255, 255, 0.05);
            border-left: 4px solid var(--primary-red);
        }
        
        .notification-icon {
            font-size: 2rem;
            flex-shrink: 0;
            width: 60px;
            height: 60px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: #fff;
        }
        
        .notification-message {
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }
        
        .notification-time {
            font-size: 0.85rem;
            color: var(--text-muted);
            display: block;
        }

        .empty-state h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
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

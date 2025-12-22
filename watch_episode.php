<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Series.php';
require_once 'classes/Subscription.php';

$user = new User();
$seriesClass = new Series();
$subscriptionClass = new Subscription();

// Get parameters from URL
$seriesId = isset($_GET['series_id']) ? (int)$_GET['series_id'] : 0;
$seasonNumber = isset($_GET['season']) ? (int)$_GET['season'] : 1;
$episodeNumber = isset($_GET['episode']) ? (int)$_GET['episode'] : 1;

if (!$seriesId) {
    header('Location: ' . SITE_URL);
    exit;
}

// Get series details
$seriesData = $seriesClass->getSeriesById($seriesId);
if (!$seriesData) {
    header('Location: ' . SITE_URL);
    exit;
}

// Get episode details
$episodeData = $seriesClass->getEpisode($seriesId, $seasonNumber, $episodeNumber);
if (!$episodeData) {
    header('Location: series_detail.php?id=' . $seriesId);
    exit;
}

// Check if user can watch
$canWatch = false;
$message = '';

$userId = $user->getCurrentUserId();

if ($user->canWatchContent($userId)) {
    $canWatch = true;
} else {
    if (!$user->isLoggedIn()) {
        $message = 'Please log in to watch this episode.';
    } else {
        $message = 'Your free trial has ended. Please subscribe to continue watching.';
    }
}

// Get all episodes in this season for navigation
$allEpisodes = $seriesClass->getEpisodesBySeason($seriesId, $seasonNumber);

// Find next and previous episodes
$nextEpisode = null;
$prevEpisode = null;

foreach ($allEpisodes as $index => $ep) {
    if ($ep['episode_number'] == $episodeNumber) {
        if (isset($allEpisodes[$index + 1])) {
            $nextEpisode = $allEpisodes[$index + 1];
        }
        if (isset($allEpisodes[$index - 1])) {
            $prevEpisode = $allEpisodes[$index - 1];
        }
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seriesData['title']); ?> - S<?= $seasonNumber; ?>E<?= $episodeNumber; ?> • <?= SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= CSS_VERSION; ?>">
    <link rel="stylesheet" href="assets/css/watch.css?v=<?= CSS_VERSION; ?>">
</head>
<body class="watch-body">
    <?php include 'includes/header.php'; ?>
    
    <div class="watch-container">
        <?php if ($canWatch): ?>
            <!-- Video Player Section -->
            <div class="video-player-section">
                <div id="vuboEpisodePlayer" class="video-player-container" 
                     data-series-id="<?= $seriesId; ?>"
                     data-season="<?= $seasonNumber; ?>"
                     data-episode-number="<?= $episodeNumber; ?>"
                     data-episode-id="<?= $episodeData['id']; ?>"
                     data-user-id="<?= $user->isLoggedIn() ? $userId : 0; ?>"
                     data-next-episode-url="<?= $nextEpisode ? "watch_episode.php?series_id=$seriesId&season=$seasonNumber&episode=" . $nextEpisode['episode_number'] : ''; ?>">
                    <video id="video" preload="metadata" 
                           poster="<?= htmlspecialchars($episodeData['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>">
                        <source src="<?= htmlspecialchars($episodeData['video_url']); ?>" type="video/mp4">
                        <?php if (!empty($episodeData['subtitle_url'])): ?>
                            <track kind="subtitles" src="<?= htmlspecialchars($episodeData['subtitle_url']); ?>" srclang="en" label="English" default>
                        <?php endif; ?>
                    </video>
                </div>
            </div>
            
            <!-- Episode Info Section -->
            <div class="movie-info-section">
                <div class="info-content">
                    <div class="breadcrumb">
                        <a href="series_detail.php?id=<?= $seriesId; ?>"><?= htmlspecialchars($seriesData['title']); ?></a>
                        <span class="dot">/</span>
                        <span>Season <?= $seasonNumber; ?></span>
                        <span class="dot">/</span>
                        <span>Episode <?= $episodeNumber; ?></span>
                    </div>
                    
                    <h1 class="movie-title">
                        <?= $episodeNumber; ?>. <?= htmlspecialchars($episodeData['title']); ?>
                    </h1>
                    
                    <div class="movie-meta">
                        <span class="rating">⭐ <?= number_format($seriesData['rating'], 1); ?></span>
                        <span class="dot">•</span>
                        <span>S<?= $seasonNumber; ?> E<?= $episodeNumber; ?></span>
                        <?php if (!empty($episodeData['duration'])): ?>
                            <span class="dot">•</span>
                            <span><?= $episodeData['duration']; ?> min</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="movie-description">
                        <p><?= nl2br(htmlspecialchars($episodeData['description'] ?? 'No description available.')); ?></p>
                    </div>
                    
                    <!-- Episode Navigation -->
                    <div class="alert-actions" style="justify-content: flex-start; margin-top: 2rem;">
                        <?php if ($prevEpisode): ?>
                            <a href="watch_episode.php?series_id=<?= $seriesId; ?>&season=<?= $seasonNumber; ?>&episode=<?= $prevEpisode['episode_number']; ?>" 
                               class="btn btn-secondary">
                                ← Previous
                            </a>
                        <?php endif; ?>
                        
                        <a href="series_detail.php?id=<?= $seriesId; ?>" class="btn btn-secondary">
                            All Episodes
                        </a>
                        
                        <?php if ($nextEpisode): ?>
                            <a href="watch_episode.php?series_id=<?= $seriesId; ?>&season=<?= $seasonNumber; ?>&episode=<?= $nextEpisode['episode_number']; ?>" 
                               class="btn btn-primary">
                                Next Episode →
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Access Denied Section -->
            <div class="watch-alert-container">
                <div class="watch-alert">
                    <img src="<?= htmlspecialchars($episodeData['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>" class="alert-bg">
                    <div class="alert-content">
                        <h2><?= htmlspecialchars($message); ?></h2>
                        <p>Subscribe to Vubo to catch the latest episodes of <?= htmlspecialchars($seriesData['title']); ?>.</p>
                        <div class="alert-actions">
                            <?php if ($user->isLoggedIn()): ?>
                                <a href="<?= SITE_URL; ?>/subscription.php" class="btn btn-primary">
                                    Subscribe Now
                                </a>
                            <?php else: ?>
                                <a href="<?= SITE_URL; ?>/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary">
                                    Sign In to Watch
                                </a>
                            <?php endif; ?>
                            <a href="series_detail.php?id=<?= $seriesId; ?>" class="btn btn-secondary">
                                Back to Series
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Other Episodes in Season -->
        <?php if (!empty($allEpisodes) && count($allEpisodes) > 1): ?>
        <div class="related-section">
            <h2 class="section-title">More Episodes from Season <?= $seasonNumber; ?></h2>
            <div class="movie-grid">
                <?php foreach ($allEpisodes as $ep): ?>
                    <?php if ($ep['episode_number'] != $episodeNumber): ?>
                        <a href="watch_episode.php?series_id=<?= $seriesId; ?>&season=<?= $seasonNumber; ?>&episode=<?= $ep['episode_number']; ?>" 
                           class="movie-card">
                            <div class="card-image">
                                <img src="<?= htmlspecialchars($ep['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                     alt="Episode <?= $ep['episode_number']; ?>"
                                     onerror="this.src='assets/img/placeholder.jpg'">
                                <div class="card-overlay">
                                    <div class="play-btn-circle">▶</div>
                                </div>
                            </div>
                            <div class="card-body">
                                <h4><?= $ep['episode_number']; ?>. <?= htmlspecialchars($ep['title']); ?></h4>
                                <div class="card-meta">
                                    <?php if (!empty($ep['duration'])): ?>
                                        <span><?= $ep['duration']; ?> min</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/video-player.js"></script>
    <script src="assets/js/watch_episode.js"></script>
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

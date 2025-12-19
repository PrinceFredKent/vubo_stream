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

if ($user->isLoggedIn()) {
    $userId = $user->getCurrentUserId();
    $hasSubscription = $subscriptionClass->isSubscriptionActive($userId);
    
    if ($hasSubscription) {
        $canWatch = true;
    } else {
        $trialRemaining = $user->getTrialWatchesRemaining();
        if ($trialRemaining > 0) {
            $canWatch = true;
        } else {
            $message = 'Your free trial has ended. Please subscribe to continue watching.';
        }
    }
} else {
    $message = 'Please log in to watch this episode.';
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
    <title><?php echo htmlspecialchars($seriesData['title']); ?> - S<?php echo $seasonNumber; ?>E<?php echo $episodeNumber; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
    <link rel="stylesheet" href="assets/css/detail.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="watch-page mt-page">
        <?php if ($canWatch): ?>
            <!-- Video Player Section -->
            <div class="video-container">
                <video id="videoPlayer" 
                       class="video-player" 
                       controls 
                       controlsList="nodownload"
                       poster="<?php echo htmlspecialchars($episodeData['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>"
                       data-series-id="<?php echo $seriesId; ?>"
                       data-season="<?php echo $seasonNumber; ?>"
                       data-episode="<?php echo $episodeNumber; ?>"
                       data-user-id="<?php echo $user->isLoggedIn() ? $userId : 0; ?>">
                    <source src="<?php echo htmlspecialchars($episodeData['video_url']); ?>" type="video/mp4">
                    
                    <?php if (!empty($episodeData['subtitle_url'])): ?>
                        <track kind="subtitles" 
                               src="<?php echo htmlspecialchars($episodeData['subtitle_url']); ?>" 
                               srclang="en" 
                               label="English" 
                               default>
                    <?php endif; ?>
                    
                    Your browser does not support the video tag.
                </video>
            </div>
            
            <!-- Episode Info Section -->
            <div class="container" style="margin-top: 2rem;">
                <div class="episode-details">
                    <div class="breadcrumb">
                        <a href="series_detail.php?id=<?php echo $seriesId; ?>"><?php echo htmlspecialchars($seriesData['title']); ?></a>
                        <span> / </span>
                        <span>Season <?php echo $seasonNumber; ?></span>
                        <span> / </span>
                        <span>Episode <?php echo $episodeNumber; ?></span>
                    </div>
                    
                    <h1 class="episode-title">
                        <?php echo $episodeNumber; ?>. <?php echo htmlspecialchars($episodeData['title']); ?>
                    </h1>
                    
                    <div class="episode-meta">
                        <span>Season <?php echo $seasonNumber; ?>, Episode <?php echo $episodeNumber; ?></span>
                        <?php if (!empty($episodeData['duration'])): ?>
                            <span><?php echo $episodeData['duration']; ?> min</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="episode-description">
                        <p><?php echo nl2br(htmlspecialchars($episodeData['description'] ?? 'No description available.')); ?></p>
                    </div>
                    
                    <!-- Episode Navigation -->
                    <div class="episode-navigation">
                        <?php if ($prevEpisode): ?>
                            <a href="watch_episode.php?series_id=<?php echo $seriesId; ?>&season=<?php echo $seasonNumber; ?>&episode=<?php echo $prevEpisode['episode_number']; ?>" 
                               class="btn btn-secondary">
                                ← Previous Episode
                            </a>
                        <?php endif; ?>
                        
                        <a href="series_detail.php?id=<?php echo $seriesId; ?>" class="btn btn-secondary">
                            All Episodes
                        </a>
                        
                        <?php if ($nextEpisode): ?>
                            <a href="watch_episode.php?series_id=<?php echo $seriesId; ?>&season=<?php echo $seasonNumber; ?>&episode=<?php echo $nextEpisode['episode_number']; ?>" 
                               class="btn btn-primary">
                                Next Episode →
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Access Denied Section -->
            <div class="container" style="margin-top: 2rem;">
                <div class="access-denied">
                    <img src="<?php echo htmlspecialchars($episodeData['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($seriesData['title']); ?>" 
                         class="denied-poster">
                    
                    <div class="denied-content">
                        <h1><?php echo htmlspecialchars($seriesData['title']); ?></h1>
                        <h2>Season <?php echo $seasonNumber; ?>, Episode <?php echo $episodeNumber; ?>: <?php echo htmlspecialchars($episodeData['title']); ?></h2>
                        
                        <div class="alert alert-warning">
                            <h3>⚠️ <?php echo $message; ?></h3>
                        </div>
                        
                        <div class="denied-actions">
                            <?php if ($user->isLoggedIn()): ?>
                                <a href="<?php echo SITE_URL; ?>/subscription.php" class="btn btn-primary btn-lg">
                                    Subscribe Now
                                </a>
                            <?php else: ?>
                                <a href="<?php echo SITE_URL; ?>/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary btn-lg">
                                    Sign In to Watch
                                </a>
                            <?php endif; ?>
                            <a href="series_detail.php?id=<?php echo $seriesId; ?>" class="btn btn-secondary btn-lg">
                                Back to Series
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Other Episodes in Season -->
        <?php if (!empty($allEpisodes) && count($allEpisodes) > 1): ?>
        <div class="container" style="margin-top: 3rem; margin-bottom: 3rem;">
            <h3>More Episodes from Season <?php echo $seasonNumber; ?></h3>
            <div class="episodes-grid" style="margin-top: 1rem;">
                <?php foreach ($allEpisodes as $ep): ?>
                    <?php if ($ep['episode_number'] != $episodeNumber): ?>
                        <a href="watch_episode.php?series_id=<?php echo $seriesId; ?>&season=<?php echo $seasonNumber; ?>&episode=<?php echo $ep['episode_number']; ?>" 
                           class="episode-card">
                            <div class="episode-thumbnail">
                                <img src="<?php echo htmlspecialchars($ep['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                     alt="Episode <?php echo $ep['episode_number']; ?>"
                                     onerror="this.src='assets/img/placeholder.jpg'">
                                <div class="play-overlay">▶</div>
                            </div>
                            <div class="episode-info">
                                <h4 class="episode-title">
                                    <?php echo $ep['episode_number']; ?>. <?php echo htmlspecialchars($ep['title']); ?>
                                </h4>
                                <?php if (!empty($ep['duration'])): ?>
                                    <span class="episode-duration"><?php echo $ep['duration']; ?> min</span>
                                <?php endif; ?>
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
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

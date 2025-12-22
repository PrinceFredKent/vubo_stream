<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Series.php';
require_once 'classes/Subscription.php';
$user = new User();
$seriesClass = new Series();
$subscriptionClass = new Subscription();
// Get series ID from URL
$seriesId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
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
// Get all seasons and episodes
$seasons = $seriesClass->getSeasonsBySeries($seriesId);
// Check if in user's favorites
$isFavorite = false;
if ($user->isLoggedIn()) {
    $userId = $user->getCurrentUserId();
    $favorites = $seriesClass->getUserFavorites($userId);
    $favoriteIds = array_column($favorites, 'id');
    $isFavorite = in_array($seriesId, $favoriteIds);
}
// Get related series
$relatedSeries = [];
if (!empty($seriesData['genre'])) {
    $genres = explode(',', $seriesData['genre']);
    $relatedSeries = $seriesClass->getSeriesByGenre(trim($genres[0]), 6);
    // Remove current series from related
    $relatedSeries = array_filter($relatedSeries, function($s) use ($seriesId) {
        return $s['id'] != $seriesId;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seriesData['title']); ?> - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
    <link rel="stylesheet" href="assets/css/detail.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="series-detail-page">
        <!-- Series Hero Section -->
        <div class="series-hero" style="background-image: url('<?= htmlspecialchars($seriesData['poster'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>');">
            <div class="container">
                <div class="series-hero-content">
                    <div class="vj-info">
                        <?php if (!empty($seriesData['vj'])): ?>
                            <span class="vj-badge">By <?= htmlspecialchars($seriesData['vj']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <h1 class="series-title"><?= htmlspecialchars($seriesData['title']); ?></h1>
                    
                    <div class="series-meta">
                        <span class="rating">⭐ <?= number_format($seriesData['rating'], 1); ?></span>
                        <span class="dot">•</span>
                        <span><?= $seriesData['release_year']; ?></span>
                        <span class="dot">•</span>
                        <span><?= count($seasons); ?> Season<?= count($seasons) != 1 ? 's' : ''; ?></span>
                        <?php if (!empty($seriesData['genre'])): ?>
                            <span class="dot">•</span>
                            <span><?= htmlspecialchars($seriesData['genre']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <p class="series-description"><?= nl2br(htmlspecialchars($seriesData['description'])); ?></p>
                    
                    <div class="series-actions">
                        <?php 
                        $firstSeason = !empty($seasons) ? $seasons[0] : null;
                        $firstEpisode = ($firstSeason && !empty($firstSeason['episodes'])) ? $firstSeason['episodes'][0] : null;
                        if ($firstEpisode): 
                        ?>
                            <a href="watch_episode.php?series_id=<?= $seriesId; ?>&season=<?= $firstSeason['season_number']; ?>&episode=<?= $firstEpisode['episode_number']; ?>" class="btn btn-primary btn-lg">
                                ▶ Start Watching
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <button class="btn btn-secondary btn-lg <?= $isFavorite ? 'added' : ''; ?>" 
                                    onclick="toggleMyList(event, <?= $seriesId; ?>, 'series')">
                                <?= $isFavorite ? '✓ In My List' : '+ Add to My List'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Episodes Section -->
        <div class="container container-episodes">
            <div class="episodes-section">
                <?php if (!empty($seasons)): ?>
                    <?php foreach ($seasons as $season): ?>
                        <div class="season-section">
                            <h3 class="season-title">Season <?= $season['season_number']; ?></h3>
                            
                            <?php if (!empty($season['episodes'])): ?>
                                <div class="episodes-grid">
                                    <?php foreach ($season['episodes'] as $episode): ?>
                                        <a href="watch_episode.php?series_id=<?= $seriesId; ?>&season=<?= $season['season_number']; ?>&episode=<?= $episode['episode_number']; ?>" 
                                           class="episode-card">
                                            <div class="episode-thumbnail">
                                                <img src="<?= htmlspecialchars($episode['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                                     alt="Episode <?= $episode['episode_number']; ?>"
                                                     onerror="this.src='assets/img/placeholder.jpg'">
                                            </div>
                                            <div class="episode-info">
                                                <h4 class="episode-title">
                                                    <?= $episode['episode_number']; ?>. <?= htmlspecialchars($episode['title']); ?>
                                                </h4>
                                                <p class="episode-description">
                                                    <?= htmlspecialchars($episode['description'] ?? 'No description available.'); ?>
                                                </p>
                                                <?php if (!empty($episode['duration'])): ?>
                                                    <span class="episode-duration"><?= $episode['duration']; ?> min</span>
                                                <?php endif; ?>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No episodes available for this season.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>No episodes available yet. Check back soon!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($seriesData['cast'])): ?>
                <div class="series-cast" style="margin-top: 2rem;">
                    <h3>Cast</h3>
                    <p><?php echo htmlspecialchars($seriesData['cast']); ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Related Series Section -->
        <?php if (!empty($relatedSeries)): ?>
        <div class="container">
            <div class="related-section">
                <h2 class="section-title">More Like This</h2>
                <div class="movie-grid">
                    <?php foreach ($relatedSeries as $related): ?>
                        <a href="series_detail.php?id=<?= $related['id']; ?>" class="movie-card">
                            <div class="card-image">
                                <img src="<?= htmlspecialchars($related['poster'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                     alt="<?= htmlspecialchars($related['title']); ?>">
                                
                                <?php 
                                $createdDate = strtotime($related['created_at']);
                                $sevenDaysAgo = strtotime('-7 days');
                                if ($createdDate >= $sevenDaysAgo): 
                                ?>
                                    <div class="new-badge">New</div>
                                <?php endif; ?>

                                <div class="card-overlay">
                                    <div class="play-btn-circle">▶</div>
                                </div>
                            </div>
                            <div class="card-body">
                                <h4><?= htmlspecialchars($related['title']); ?></h4>
                                <div class="card-meta">
                                    <span><?= $related['release_year']; ?></span>
                                    <span class="dot">•</span>
                                    <span><?= number_format($related['rating'], 1); ?> ⭐</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

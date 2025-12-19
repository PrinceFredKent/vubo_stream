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
    
    <div class="series-detail-page mt-page">
        <!-- Series Hero Section -->
        <div class="series-hero" style="background-image: linear-gradient(to top, rgba(10,10,10,1) 0%, rgba(10,10,10,0.7) 50%, rgba(10,10,10,0.9) 100%), url('<?php echo htmlspecialchars($seriesData['poster'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>');">
            <div class="container">
                <div class="series-hero-content">
                    <h1 class="series-title"><?php echo htmlspecialchars($seriesData['title']); ?></h1>
                    
                    <div class="series-meta">
                        <span class="movie-rating">⭐ <?php echo number_format($seriesData['rating'], 1); ?></span>
                        <span><?php echo $seriesData['release_year']; ?></span>
                        <span><?php echo count($seasons); ?> Season<?php echo count($seasons) != 1 ? 's' : ''; ?></span>
                        <?php if (!empty($seriesData['genre'])): ?>
                            <span><?php echo htmlspecialchars($seriesData['genre']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($seriesData['vj'])): ?>
                        <div class="vj-info">
                            <span class="vj-badge-large">Translated by: <?php echo htmlspecialchars($seriesData['vj']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <p class="series-description"><?php echo nl2br(htmlspecialchars($seriesData['description'])); ?></p>
                    
                    <div class="series-actions">
                        <?php if (!empty($seasons) && !empty($seasons[0]['episodes'])): ?>
                            <a href="watch_episode.php?series_id=<?php echo $seriesId; ?>&season=1&episode=1" class="btn btn-primary btn-lg">
                                ▶ Play S1 E1
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <button class="btn btn-secondary btn-lg mylist-btn-large <?php echo $isFavorite ? 'added' : ''; ?>" 
                                    onclick="toggleMyList(event, <?php echo $seriesId; ?>, 'series')">
                                <?php echo $isFavorite ? '✓ In My List' : '+ Add to My List'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Episodes Section -->
        <div class="container" style="margin-top: 2rem; margin-bottom: 3rem;">
            <div class="episodes-section">
                <h2>Episodes</h2>
                
                <?php if (!empty($seasons)): ?>
                    <?php foreach ($seasons as $season): ?>
                        <div class="season-section">
                            <h3 class="season-title">Season <?php echo $season['season_number']; ?></h3>
                            
                            <?php if (!empty($season['episodes'])): ?>
                                <div class="episodes-grid">
                                    <?php foreach ($season['episodes'] as $episode): ?>
                                        <a href="watch_episode.php?series_id=<?php echo $seriesId; ?>&season=<?php echo $season['season_number']; ?>&episode=<?php echo $episode['episode_number']; ?>" 
                                           class="episode-card">
                                            <div class="episode-thumbnail">
                                                <img src="<?php echo htmlspecialchars($episode['thumbnail'] ?? $seriesData['thumbnail'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                                     alt="Episode <?php echo $episode['episode_number']; ?>"
                                                     onerror="this.src='assets/img/placeholder.jpg'">
                                                <div class="play-overlay">▶</div>
                                            </div>
                                            <div class="episode-info">
                                                <h4 class="episode-title">
                                                    <?php echo $episode['episode_number']; ?>. <?php echo htmlspecialchars($episode['title']); ?>
                                                </h4>
                                                <p class="episode-description">
                                                    <?php 
                                                    $desc = $episode['description'] ?? 'No description available.';
                                                    echo htmlspecialchars(substr($desc, 0, 150)) . (strlen($desc) > 150 ? '...' : ''); 
                                                    ?>
                                                </p>
                                                <?php if (!empty($episode['duration'])): ?>
                                                    <span class="episode-duration"><?php echo $episode['duration']; ?> min</span>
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
        <div class="container" style="margin-bottom: 3rem;">
            <div class="movie-row">
                <div class="movie-row-header">
                    <h3 class="movie-row-title">More Like This</h3>
                </div>
                <div class="movie-row-slider">
                    <?php foreach ($relatedSeries as $related): ?>
                        <div class="movie-card">
                            <?php if (!empty($related['vj'])): ?>
                                <div class="vj-badge"><?php echo htmlspecialchars($related['vj']); ?></div>
                            <?php endif; ?>
                            
                            <div class="content-type-badge series">SERIES</div>
                            
                            <a href="series_detail.php?id=<?php echo $related['id']; ?>" class="movie-card-link">
                                <img src="<?php echo htmlspecialchars($related['thumbnail'] ?? $related['poster'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                     alt="<?php echo htmlspecialchars($related['title']); ?>"
                                     onerror="this.src='assets/img/placeholder.jpg'">
                                <div class="movie-card-overlay">
                                    <h4 class="movie-card-title"><?php echo htmlspecialchars($related['title']); ?></h4>
                                    <div class="movie-card-info">
                                        <span class="movie-rating">⭐ <?php echo number_format($related['rating'], 1); ?></span>
                                        <span><?php echo $related['release_year']; ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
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

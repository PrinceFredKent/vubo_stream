<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
require_once 'classes/Subscription.php';
$user = new User();
$movie = new Movie();
$subscriptionClass = new Subscription();
// Get movie ID from URL
$movieId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$movieId) {
    header('Location: ' . SITE_URL);
    exit;
}
// Get movie details
$movieData = $movie->getMovieById($movieId);
if (!$movieData) {
    header('Location: ' . SITE_URL);
    exit;
}
// Check if user can watch (subscription or trial)
$canWatch = false;
$message = '';
if ($user->isLoggedIn()) {
    $userId = $user->getCurrentUserId();
    $hasSubscription = $subscriptionClass->isSubscriptionActive($userId);
    
    if ($hasSubscription) {
        $canWatch = true;
    } else {
        // Check trial watches
        $trialRemaining = $user->getTrialWatchesRemaining();
        if ($trialRemaining > 0) {
            $canWatch = true;
            // Decrement trial count via API
        } else {
            $message = 'Your free trial has ended. Please subscribe to continue watching.';
        }
    }
} else {
    $message = 'Please log in to watch this movie.';
}
// Get related movies
$relatedMovies = [];
if (!empty($movieData['genre'])) {
    $genres = explode(',', $movieData['genre']);
    $relatedMovies = $movie->getMoviesByGenre(trim($genres[0]), 6);
    // Remove current movie from related
    $relatedMovies = array_filter($relatedMovies, function($m) use ($movieId) {
        return $m['id'] != $movieId;
    });
}
// Check if in user's favorites
$isFavorite = false;
if ($user->isLoggedIn()) {
    $favorites = $movie->getUserFavorites($userId);
    $favoriteIds = array_column($favorites, 'id');
    $isFavorite = in_array($movieId, $favoriteIds);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($movieData['title']); ?> - <?php echo SITE_NAME; ?></title>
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
                       poster="<?php echo htmlspecialchars($movieData['thumbnail']); ?>"
                       data-movie-id="<?php echo $movieId; ?>"
                       data-user-id="<?php echo $user->isLoggedIn() ? $userId : 0; ?>">
                    <source src="<?php echo htmlspecialchars($movieData['video_url']); ?>" type="video/mp4">
                    
                    <?php if (!empty($movieData['subtitle_url'])): ?>
                        <track kind="subtitles" 
                               src="<?php echo htmlspecialchars($movieData['subtitle_url']); ?>" 
                               srclang="en" 
                               label="English" 
                               default>
                    <?php endif; ?>
                    
                    Your browser does not support the video tag.
                </video>
            </div>
            
            <!-- Movie Info Section -->
            <div class="container" style="margin-top: 2rem;">
                <div class="movie-details">
                    <div class="movie-header">
                        <h1 class="movie-title"><?php echo htmlspecialchars($movieData['title']); ?></h1>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <button class="btn btn-secondary mylist-btn-large <?php echo $isFavorite ? 'added' : ''; ?>" 
                                    onclick="toggleMyList(event, <?php echo $movieId; ?>, 'movie')">
                                <?php echo $isFavorite ? '✓ In My List' : '+ Add to My List'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <div class="movie-meta">
                        <span class="movie-rating">⭐ <?php echo number_format($movieData['rating'], 1); ?></span>
                        <span><?php echo $movieData['release_year']; ?></span>
                        <span><?php echo $movieData['duration']; ?> min</span>
                        <?php if (!empty($movieData['genre'])): ?>
                            <span><?php echo htmlspecialchars($movieData['genre']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($movieData['vj'])): ?>
                        <div class="vj-info">
                            <span class="vj-badge-large">Translated by: <?php echo htmlspecialchars($movieData['vj']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="movie-description">
                        <h3>Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($movieData['description'])); ?></p>
                    </div>
                    
                    <?php if (!empty($movieData['cast'])): ?>
                        <div class="movie-cast">
                            <h3>Cast</h3>
                            <p><?php echo htmlspecialchars($movieData['cast']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Access Denied Section -->
            <div class="container" style="margin-top: 2rem;">
                <div class="access-denied">
                    <img src="<?php echo htmlspecialchars($movieData['thumbnail']); ?>" 
                         alt="<?php echo htmlspecialchars($movieData['title']); ?>" 
                         class="denied-poster">
                    
                    <div class="denied-content">
                        <h1><?php echo htmlspecialchars($movieData['title']); ?></h1>
                        
                        <div class="movie-meta">
                            <span class="movie-rating">⭐ <?php echo number_format($movieData['rating'], 1); ?></span>
                            <span><?php echo $movieData['release_year']; ?></span>
                            <span><?php echo $movieData['duration']; ?> min</span>
                        </div>
                        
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
                            <a href="<?php echo SITE_URL; ?>" class="btn btn-secondary btn-lg">
                                Back to Home
                            </a>
                        </div>
                        
                        <div class="movie-description">
                            <h3>Description</h3>
                            <p><?php echo nl2br(htmlspecialchars($movieData['description'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Related Movies Section -->
        <?php if (!empty($relatedMovies)): ?>
        <div class="container" style="margin-top: 3rem; margin-bottom: 3rem;">
            <div class="movie-row">
                <div class="movie-row-header">
                    <h3 class="movie-row-title">More Like This</h3>
                </div>
                <div class="movie-row-slider">
                    <?php foreach ($relatedMovies as $related): ?>
                        <div class="movie-card">
                            <?php if (!empty($related['vj'])): ?>
                                <div class="vj-badge"><?php echo htmlspecialchars($related['vj']); ?></div>
                            <?php endif; ?>
                            
                            <a href="watch.php?id=<?php echo $related['id']; ?>" class="movie-card-link">
                                <img src="<?php echo htmlspecialchars($related['thumbnail']); ?>" 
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
    <script src="assets/js/video-player.js"></script>
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

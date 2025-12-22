<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
require_once 'classes/Subscription.php';

$user = new User();
$movie = new Movie();
$subscription = new Subscription();

$movieId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$movieId) {
    header('Location: ' . SITE_URL);
    exit;
}

$movieData = $movie->getMovieById($movieId);
if (!$movieData) {
    header('Location: ' . SITE_URL);
    exit;
}

/* Access check */
$canWatch = false;
$message = '';

$userId = $user->getCurrentUserId();

if ($user->canWatchContent($userId)) {
    $canWatch = true;
} else {
    if (!$user->isLoggedIn()) {
        $message = 'Please log in to watch this movie.';
    } else {
        $message = 'Your free trial has ended. Please subscribe to continue watching.';
    }
}

/* Related movies */
$relatedMovies = [];
if (!empty($movieData['genre'])) {
    $genres = explode(',', $movieData['genre']);
    $relatedMovies = $movie->getMoviesByGenre(trim($genres[0]), 12);
    $relatedMovies = array_filter($relatedMovies, fn($m) => $m['id'] != $movieId);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($movieData['title']) ?> • <?= SITE_NAME ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="assets/img/favicon.png">
<link rel="stylesheet" href="assets/css/style.css?v=<?= CSS_VERSION ?>">
<link rel="stylesheet" href="assets/css/watch.css?v=<?= CSS_VERSION ?>">
</head>

<body class="watch-body">
<?php include 'includes/header.php'; ?>

<div class="watch-container">

<?php if ($canWatch): ?>

<div class="video-player-section">
    <div id="vuboPlayer" class="video-player-container" 
         data-movie-id="<?= $movieId ?>" 
         data-user-id="<?= $user->isLoggedIn() ? $userId : 0 ?>">
        <video id="video" preload="metadata" poster="<?= htmlspecialchars($movieData['thumbnail']) ?>">
            <source src="<?= htmlspecialchars($movieData['video_url']) ?>" type="video/mp4">
        </video>
    </div>
</div>

<div class="movie-info-section">
    <div class="info-content">
        <h1 class="movie-title"><?= htmlspecialchars($movieData['title']) ?></h1>
        <div class="movie-meta">
            <span class="rating">⭐ <?= number_format($movieData['rating'], 1) ?></span>
            <span class="dot">•</span>
            <span class="year"><?= $movieData['release_year'] ?></span>
            <span class="dot">•</span>
            <span class="duration"><?= $movieData['duration'] ?> min</span>
            <?php if (!empty($movieData['vj'])): ?>
                <span class="dot">•</span>
                <span class="vj-badge">Translated by <?= htmlspecialchars($movieData['vj']) ?></span>
            <?php endif; ?>
        </div>
        <div class="movie-description">
            <p><?= nl2br(htmlspecialchars($movieData['description'])) ?></p>
        </div>
    </div>
</div>

<?php else: ?>

<div class="watch-alert-container">
    <div class="watch-alert">
        <img src="<?= htmlspecialchars($movieData['thumbnail']) ?>" class="alert-bg">
        <div class="alert-content">
            <h2><?= htmlspecialchars($message) ?></h2>
            <p>Subscribe to Vubo to get unlimited access to movies and series.</p>
            <div class="alert-actions">
                <?php if (!$user->isLoggedIn()): ?>
                    <a class="btn btn-primary" href="<?= SITE_URL ?>/login.php">Sign In</a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= SITE_URL ?>/subscription.php">Subscribe Now</a>
                <?php endif; ?>
                <a class="btn btn-secondary" href="<?= SITE_URL ?>">Back to Home</a>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if (!empty($relatedMovies)): ?>
<div class="related-section">
    <h2 class="section-title">More Like This</h2>
    <div class="movie-grid">
    <?php foreach ($relatedMovies as $r): ?>
    <a class="movie-card" href="watch.php?id=<?= $r['id'] ?>">
        <div class="card-image">
            <img src="<?= htmlspecialchars($r['thumbnail']) ?>" alt="<?= htmlspecialchars($r['title']) ?>">
            <div class="card-overlay">
                <div class="play-btn-circle">▶</div>
            </div>
        </div>
        <div class="card-body">
            <h4><?= htmlspecialchars($r['title']) ?></h4>
            <div class="card-meta">
                <span><?= $r['release_year'] ?></span>
                <span class="dot">•</span>
                <span><?= number_format($r['rating'], 1) ?> ⭐</span>
            </div>
        </div>
    </a>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

</div>

<!-- Scripts -->
<script src="assets/js/navbar.js"></script>
<script src="assets/js/video-player.js"></script>
<script src="assets/js/watch.js"></script>
<script src="assets/js/main.js"></script>

<?php include 'includes/footer.php'; ?>
</body>
</html>

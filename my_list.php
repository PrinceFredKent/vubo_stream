<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
require_once 'classes/Series.php';

$user = new User();
$movie = new Movie();
$series = new Series();

// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $user->getCurrentUserId();

// Get user favorites and continue watching
$favoriteMovies = $movie->getUserFavorites($userId);
$favoriteSeries = $series->getUserFavorites($userId);
$continueWatchingMovies = $movie->getContinueWatching($userId);
$continueWatchingSeries = $series->getContinueWatching($userId);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My List - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<main class="main-content" style="padding-top: 100px; min-height: 100vh;">
    <div class="container">
        <h1 class="page-title" style="font-size: 2.5rem; margin-bottom: 2rem;">My List</h1>
        
        <!-- Continue Watching Section -->
        <?php if (!empty($continueWatchingMovies) || !empty($continueWatchingSeries)): ?>
        <section class="content-section" style="margin-bottom: 3rem;">
            <h2 class="section-title" style="font-size: 1.5rem; margin-bottom: 1.5rem; color: var(--text-primary);">
                <span style="color: var(--primary-red);">▶</span> Continue Watching
            </h2>
            <div class="movies-grid">
                <?php foreach ($continueWatchingMovies as $item): ?>
                    <a href="watch.php?id=<?php echo $item['id']; ?>" class="movie-card">
                        <div class="movie-poster">
                            <img src="<?php echo htmlspecialchars($item['thumbnail']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <div class="progress-bar" style="position: absolute; bottom: 0; left: 0; right: 0; height: 4px; background: rgba(0,0,0,0.5);">
                                <div style="width: <?php echo $item['progress']; ?>%; height: 100%; background: var(--primary-red);"></div>
                            </div>
                            <div class="movie-overlay">
                                <span class="play-btn">▶</span>
                            </div>
                        </div>
                        <div class="movie-info">
                            <h3 class="movie-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p class="movie-meta"><?php echo $item['progress']; ?>% watched</p>
                        </div>
                    </a>
                <?php endforeach; ?>
                
                <?php foreach ($continueWatchingSeries as $item): ?>
                    <a href="series_detail.php?id=<?php echo $item['id']; ?>" class="movie-card">
                        <div class="movie-poster">
                            <img src="<?php echo htmlspecialchars($item['poster'] ?? $item['thumbnail'] ?? ''); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <div class="movie-overlay">
                                <span class="play-btn">▶</span>
                            </div>
                        </div>
                        <div class="movie-info">
                            <h3 class="movie-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p class="movie-meta">Series • Continue Watching</p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- Favorite Movies Section -->
        <section class="content-section" style="margin-bottom: 3rem;">
            <h2 class="section-title" style="font-size: 1.5rem; margin-bottom: 1.5rem; color: var(--text-primary);">
                <span style="color: var(--primary-red);">♥</span> My Movies
            </h2>
            
            <?php if (!empty($favoriteMovies)): ?>
                <div class="movies-grid">
                    <?php foreach ($favoriteMovies as $item): ?>
                        <a href="watch.php?id=<?php echo $item['id']; ?>" class="movie-card">
                            <div class="movie-poster">
                                <img src="<?php echo htmlspecialchars($item['thumbnail']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                <div class="movie-overlay">
                                    <span class="play-btn">▶</span>
                                </div>
                            </div>
                            <div class="movie-info">
                                <h3 class="movie-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                <p class="movie-meta"><?php echo $item['release_year'] ?? ''; ?> • <?php echo $item['genre'] ?? ''; ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state" style="text-align: center; padding: 4rem 2rem; background: var(--glass-bg); border-radius: var(--radius-lg); border: 1px solid var(--glass-border);">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">🎬</div>
                    <h3 style="font-size: 1.5rem; margin-bottom: 0.5rem;">No Movies Yet</h3>
                    <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Browse movies and add them to your list</p>
                    <a href="browse.php" class="btn btn-primary">Browse Movies</a>
                </div>
            <?php endif; ?>
        </section>
        
        <!-- Favorite Series Section -->
        <section class="content-section" style="margin-bottom: 3rem;">
            <h2 class="section-title" style="font-size: 1.5rem; margin-bottom: 1.5rem; color: var(--text-primary);">
                <span style="color: var(--primary-red);">♥</span> My Series
            </h2>
            
            <?php if (!empty($favoriteSeries)): ?>
                <div class="movies-grid">
                    <?php foreach ($favoriteSeries as $item): ?>
                        <a href="series_detail.php?id=<?php echo $item['id']; ?>" class="movie-card">
                            <div class="movie-poster">
                                <img src="<?php echo htmlspecialchars($item['poster'] ?? $item['thumbnail'] ?? ''); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                <div class="movie-overlay">
                                    <span class="play-btn">▶</span>
                                </div>
                            </div>
                            <div class="movie-info">
                                <h3 class="movie-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                <p class="movie-meta"><?php echo $item['total_seasons'] ?? '?'; ?> Seasons • <?php echo $item['status'] ?? 'Ongoing'; ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state" style="text-align: center; padding: 4rem 2rem; background: var(--glass-bg); border-radius: var(--radius-lg); border: 1px solid var(--glass-border);">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">📺</div>
                    <h3 style="font-size: 1.5rem; margin-bottom: 0.5rem;">No Series Yet</h3>
                    <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Browse series and add them to your list</p>
                    <a href="series.php" class="btn btn-primary">Browse Series</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<style>
    .movies-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 1.5rem;
    }
    
    .movie-card {
        position: relative;
        border-radius: var(--radius-md);
        overflow: hidden;
        transition: transform 0.3s ease;
        display: block; /* Ensure anchor behaves as block */
        text-decoration: none;
    }
    
    .movie-card:hover {
        transform: translateY(-8px);
    }
    
    .movie-poster {
        position: relative;
        aspect-ratio: 2/3;
        overflow: hidden;
        border-radius: var(--radius-md);
    }
    
    .movie-poster img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .movie-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.6);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .movie-card:hover .movie-overlay {
        opacity: 1;
    }
    
    .play-btn {
        width: 60px;
        height: 60px;
        background: var(--primary-red);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }
    
    .movie-info {
        padding: 1rem 0.5rem;
    }
    
    .movie-title {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: var(--text-primary);
    }
    
    .movie-meta {
        font-size: 0.85rem;
        color: var(--text-secondary);
    }
    
    @media (max-width: 768px) {
        .movies-grid {
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 1rem;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?>

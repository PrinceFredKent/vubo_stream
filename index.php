<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
require_once 'classes/Series.php';

$user = new User();
$movie = new Movie();
$seriesClass = new Series();

// Get user favorites if logged in
$userMovieFavorites = [];
$userSeriesFavorites = [];
if ($user->isLoggedIn()) {
    $favMovies = $movie->getUserFavorites($_SESSION['user_id']); // Returns array of movies
    $userMovieFavorites = array_column($favMovies, 'id');
    
    $favSeries = $seriesClass->getUserFavorites($_SESSION['user_id']); // Returns array of series
    $userSeriesFavorites = array_column($favSeries, 'id');
}

// Get featured movies for billboard (multiple for rotation)
$featuredMovies = $movie->getFeaturedMovies(5);

// Get trending content (mix movies and series)
$trendingMovies = $movie->getTrendingMovies(10);
$trendingSeries = $seriesClass->getAllSeries(10, 0);

// Combine and mark with type
$trendingContent = [];
foreach ($trendingMovies as $m) {
    $m['content_type'] = 'movie';
    $trendingContent[] = $m;
}
if (is_array($trendingSeries)) {
    foreach ($trendingSeries as $s) {
        $s['content_type'] = 'series';
        $trendingContent[] = $s;
    }
}
// Shuffle for variety
shuffle($trendingContent);
$trendingContent = array_slice($trendingContent, 0, 15); // Show 15 mixed items

// Get all available genres dynamically (from both movies and series)
$movieGenres = $movie->getAllGenres();
$seriesGenres = $seriesClass->getAllGenres();
$allGenres = array_unique(array_merge($movieGenres, $seriesGenres));

// Get mixed content for each genre
$genreSections = [];
$maxGenres = 6; // Reduced since we're showing both types
$count = 0;
foreach ($allGenres as $genre) {
    if ($count >= $maxGenres) break;
    
    $movies = $movie->getMoviesByGenre($genre, 8);
    $series = $seriesClass->getSeriesByGenre($genre, 8);
    
    // Combine and mark with type
    $genreContent = [];
    if (!empty($movies) && is_array($movies)) {
        foreach ($movies as $m) {
            $m['content_type'] = 'movie';
            $genreContent[] = $m;
        }
    }
    if (!empty($series) && is_array($series)) {
        foreach ($series as $s) {
            $s['content_type'] = 'series';
            $genreContent[] = $s;
        }
    }
    
    if (!empty($genreContent)) {
        shuffle($genreContent); // Mix them up
        $genreSections[] = [
            'name' => $genre,
            'content' => array_slice($genreContent, 0, 12) // Show 12 mixed items per genre
        ];
        $count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Watch Movies Online</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Billboard/Hero Section -->
    <?php if (!empty($featuredMovies)): ?>
    <section class="billboard">
        <div class="billboard-container">
            <?php foreach ($featuredMovies as $index => $movie): ?>
            <div class="billboard-item <?php echo $index === 0 ? 'active' : ''; ?>" 
                 data-video-url="<?php echo htmlspecialchars($movie['video_url']); ?>"
                 data-movie-id="<?php echo $movie['id']; ?>">
                
                <!-- Video Background -->
                <video class="billboard-video" 
                       muted 
                       playsinline
                       preload="auto"
                       poster="<?php echo htmlspecialchars($movie['thumbnail']); ?>">
                    <source src="<?php echo htmlspecialchars($movie['video_url']); ?>" type="video/mp4">
                </video>
                
                <!-- Fallback Image -->
                <img src="<?php echo htmlspecialchars($movie['thumbnail']); ?>" 
                     alt="<?php echo htmlspecialchars($movie['title']); ?>" 
                     class="billboard-bg">
                
                
                <div class="billboard-content fade-in">
                    <h1 class="billboard-title"><?php echo htmlspecialchars($movie['title']); ?></h1>
                    
                    <div class="billboard-meta">
                        <span class="movie-rating">
                            ⭐ <?php echo number_format($movie['rating'], 1); ?>
                        </span>
                        <span style="color: var(--text-secondary);"><?php echo $movie['release_year']; ?></span>
                        <span style="color: var(--text-secondary);"><?php echo $movie['duration']; ?> min</span>
                    </div>
                    
                    <p class="billboard-description">
                        <?php echo htmlspecialchars(substr($movie['description'], 0, 200)) . '...'; ?>
                    </p>
                    
                    <div class="billboard-actions">
                        <a href="watch.php?id=<?php echo $movie['id']; ?>" class="btn btn-primary btn-lg">
                            ▶ Play Now
                        </a>
                        <a href="watch.php?id=<?php echo $movie['id']; ?>" class="btn btn-secondary btn-lg">
                            ℹ More Info
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Navigation Dots -->
        <?php if (count($featuredMovies) > 1): ?>
        <div class="billboard-dots">
            <?php foreach ($featuredMovies as $index => $movie): ?>
            <span class="billboard-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>"></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    
    <!-- Movie Rows -->
    <div class="container" style="margin-top: 30px; position: relative; z-index: 2;">
        <!-- Trending Now (Mixed Content) -->
        <?php if (!empty($trendingContent)): ?>
        <div class="movie-row slide-in">
            <div class="movie-row-header">
                <h3 class="movie-row-title">Trending Now</h3>
                <a href="browse.php?category=trending" class="btn-more">More →</a>
            </div>
            <div class="movie-row-slider auto-scroll">
                <?php foreach ($trendingContent as $item): ?>
                    <?php 
                    $isMovie = $item['content_type'] === 'movie';
                    $link = $isMovie ? 'watch.php?id=' . $item['id'] : 'series_detail.php?id=' . $item['id'];
                    $thumbnail = $isMovie ? $item['thumbnail'] : ($item['thumbnail'] ?? $item['poster'] ?? 'assets/img/placeholder.jpg');
                    ?>
                    <div class="movie-card">
                        
                        <?php if (!empty($item['vj'])): ?>
                            <div class="vj-badge"><?php echo htmlspecialchars($item['vj']); ?></div>
                        <?php endif; ?>

                        <?php 
                        $createdDate = strtotime($item['created_at']);
                        $sevenDaysAgo = strtotime('-7 days');
                        if ($createdDate >= $sevenDaysAgo): 
                        ?>
                            <div class="new-badge">New</div>
                        <?php endif; ?>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <?php 
                            $isFav = $isMovie ? in_array($item['id'], $userMovieFavorites) : in_array($item['id'], $userSeriesFavorites);
                            ?>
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
        </div>
        <?php endif; ?>
        
        <!-- Dynamic Genre Sections (Mixed Content) -->
        <?php foreach ($genreSections as $section): ?>
        <div class="movie-row slide-in">
            <div class="movie-row-header">
                <h3 class="movie-row-title"><?php echo htmlspecialchars($section['name']); ?></h3>
                <a href="browse.php?genre=<?php echo urlencode($section['name']); ?>" class="btn-more">More →</a>
            </div>
            <div class="movie-row-slider">
                <?php foreach ($section['content'] as $item): ?>
                    <?php 
                    $isMovie = $item['content_type'] === 'movie';
                    $link = $isMovie ? 'watch.php?id=' . $item['id'] : 'series_detail.php?id=' . $item['id'];
                    $thumbnail = $isMovie ? $item['thumbnail'] : ($item['thumbnail'] ?? $item['poster'] ?? 'assets/img/placeholder.jpg');
                    ?>
                    <div class="movie-card">
                             
                        <?php if (!empty($item['vj'])): ?>
                            <div class="vj-badge"><?php echo htmlspecialchars($item['vj']); ?></div>
                        <?php endif; ?>

                        <?php 
                        $createdDate = strtotime($item['created_at']);
                        $sevenDaysAgo = strtotime('-7 days');
                        if ($createdDate >= $sevenDaysAgo): 
                        ?>
                            <div class="new-badge">New</div>
                        <?php endif; ?>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <?php 
                            $isFav = $isMovie ? in_array($item['id'], $userMovieFavorites) : in_array($item['id'], $userSeriesFavorites);
                            ?>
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
        </div>
        <?php endforeach; ?>
    </div>
    
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/billboard.js"></script>
    <script src="assets/js/auto-scroll.js"></script>
    <?php include 'includes/footer.php'; ?>

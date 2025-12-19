<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
$user = new User();
$movie = new Movie();
// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 28;
$offset = ($page - 1) * $perPage;
// Get filter parameters
$genre = isset($_GET['genre']) ? $_GET['genre'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
// Get movies based on filters
if ($genre) {
    $movies = $movie->getMoviesByGenre($genre, $perPage, $offset);
    $totalMovies = $movie->countMoviesByGenre($genre);
    $pageTitle = htmlspecialchars($genre) . ' Movies';
} elseif ($category === 'trending') {
    $movies = $movie->getTrendingMovies($perPage, $offset);
    $totalMovies = $movie->countAllMovies();
    $pageTitle = 'Trending Movies';
} else {
    $movies = $movie->getAllMovies($perPage, $offset);
    $totalMovies = $movie->countAllMovies();
    $pageTitle = 'All Movies';
}
// Calculate total pages
$totalPages = ceil($totalMovies / $perPage);
// Get all genres for filter
$allGenres = $movie->getAllGenres();
// Get user favorites if logged in
$userFavorites = [];
if ($user->isLoggedIn()) {
    $favMovies = $movie->getUserFavorites($_SESSION['user_id']);
    $userFavorites = array_column($favMovies, 'id');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
    <link rel="stylesheet" href="assets/css/browse.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="browse-page mt-page">
        <div class="container">
            <div class="browse-header">
                <h1 class="page-title"><?php echo $pageTitle; ?></h1>
            </div>
            
            <!-- Genre Filter -->
            <?php if (!empty($allGenres)): ?>
            <div class="genre-filter" style="margin-bottom: 2rem;">
                <div class="filter-buttons">
                    <a href="browse.php" class="btn btn-sm <?php echo empty($genre) && empty($category) ? 'btn-primary' : 'btn-secondary'; ?>">
                        All
                    </a>
                    <a href="browse.php?category=trending" class="btn btn-sm <?php echo $category === 'trending' ? 'btn-primary' : 'btn-secondary'; ?>">
                        Trending
                    </a>
                    <?php foreach (array_slice($allGenres, 0, 10) as $g): ?>
                        <a href="browse.php?genre=<?php echo urlencode($g); ?>" 
                           class="btn btn-sm <?php echo $genre === $g ? 'btn-primary' : 'btn-secondary'; ?>">
                            <?php echo htmlspecialchars($g); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Movies Grid -->
            <?php if (!empty($movies)): ?>
            <div class="movies-grid">
                <?php foreach ($movies as $m): ?>
                    <div class="movie-card">
                        <?php if (!empty($m['vj'])): ?>
                            <div class="vj-badge"><?php echo htmlspecialchars($m['vj']); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <?php $isFav = in_array($m['id'], $userFavorites); ?>
                            <div role="button" class="mylist-btn <?php echo $isFav ? 'added' : ''; ?>" 
                                    onclick="toggleMyList(event, <?php echo $m['id']; ?>, 'movie')"
                                    title="<?php echo $isFav ? 'Remove from My List' : 'Add to My List'; ?>">
                                <?php echo $isFav ? '✓' : '+'; ?>
                            </div>
                        <?php endif; ?>
                        
                        <a href="watch.php?id=<?php echo $m['id']; ?>" class="movie-card-link">
                            <img src="<?php echo htmlspecialchars($m['thumbnail']); ?>" 
                                 alt="<?php echo htmlspecialchars($m['title']); ?>"
                                 onerror="this.src='assets/img/placeholder.jpg'">
                            <div class="movie-card-overlay">
                                <h4 class="movie-card-title"><?php echo htmlspecialchars($m['title']); ?></h4>
                                <div class="movie-card-info">
                                    <span class="movie-rating">⭐ <?php echo number_format($m['rating'], 1); ?></span>
                                    <span><?php echo $m['release_year']; ?></span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="btn btn-secondary">
                        ← Previous
                    </a>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                </span>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="btn btn-secondary">
                        Next →
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php else: ?>
            <div class="empty-state">
                <h2>No movies found</h2>
                <p class="text-secondary">Try adjusting your filters or check back later for new content.</p>
                <a href="browse.php" class="btn btn-primary">View All Movies</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Series.php';
$user = new User();
$seriesClass = new Series();
// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 24;
$offset = ($page - 1) * $perPage;
// Get filter parameters
$genre = isset($_GET['genre']) ? $_GET['genre'] : '';
// Get series based on filters
if ($genre) {
    $series = $seriesClass->getSeriesByGenre($genre, $perPage, $offset);
    $totalSeries = $seriesClass->countSeriesByGenre($genre);
    $pageTitle = htmlspecialchars($genre) . ' Series';
} else {
    $series = $seriesClass->getAllSeries($perPage, $offset);
    $totalSeries = $seriesClass->countAllSeries();
    $pageTitle = 'All Series';
}
// Calculate total pages
$totalPages = ceil($totalSeries / $perPage);
// Get all genres for filter
$allGenres = $seriesClass->getAllGenres();
// Get user favorites if logged in
$userFavorites = [];
if ($user->isLoggedIn()) {
    $favSeries = $seriesClass->getUserFavorites($_SESSION['user_id']);
    $userFavorites = array_column($favSeries, 'id');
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
                    <a href="series.php" class="btn btn-sm <?php echo empty($genre) ? 'btn-primary' : 'btn-secondary'; ?>">
                        All
                    </a>
                    <?php foreach (array_slice($allGenres, 0, 10) as $g): ?>
                        <a href="series.php?genre=<?php echo urlencode($g); ?>" 
                           class="btn btn-sm <?php echo $genre === $g ? 'btn-primary' : 'btn-secondary'; ?>">
                            <?php echo htmlspecialchars($g); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Series Grid -->
            <?php if (!empty($series)): ?>
            <div class="movies-grid">
                <?php foreach ($series as $s): ?>
                    <div class="movie-card">
                        <?php if (!empty($s['vj'])): ?>
                            <div class="vj-badge"><?php echo htmlspecialchars($s['vj']); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($user->isLoggedIn()): ?>
                            <?php $isFav = in_array($s['id'], $userFavorites); ?>
                            <div role="button" class="mylist-btn <?php echo $isFav ? 'added' : ''; ?>" 
                                    onclick="toggleMyList(event, <?php echo $s['id']; ?>, 'series')"
                                    title="<?php echo $isFav ? 'Remove from My List' : 'Add to My List'; ?>">
                                <?php echo $isFav ? '✓' : '+'; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="content-type-badge series">SERIES</div>
                        
                        <a href="series_detail.php?id=<?php echo $s['id']; ?>" class="movie-card-link">
                            <img src="<?php echo htmlspecialchars($s['thumbnail'] ?? $s['poster'] ?? 'assets/img/placeholder.jpg'); ?>" 
                                 alt="<?php echo htmlspecialchars($s['title']); ?>"
                                 onerror="this.src='assets/img/placeholder.jpg'">
                            <div class="movie-card-overlay">
                                <h4 class="movie-card-title"><?php echo htmlspecialchars($s['title']); ?></h4>
                                <div class="movie-card-info">
                                    <span class="movie-rating">⭐ <?php echo number_format($s['rating'], 1); ?></span>
                                    <span><?php echo $s['release_year']; ?></span>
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
                <h2>No series found</h2>
                <p class="text-secondary">Try adjusting your filters or check back later for new content.</p>
                <a href="series.php" class="btn btn-primary">View All Series</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

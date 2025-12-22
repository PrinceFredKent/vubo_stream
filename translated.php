<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Movie.php';
require_once 'classes/Series.php';
$user = new User();
$movie = new Movie();
$seriesClass = new Series();
// Filter parameters
$category = isset($_GET['category']) ? $_GET['category'] : 'movies';
$vjFilter = isset($_GET['vj']) ? $_GET['vj'] : '';
$sortBy = 'newest';

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 24;
$offset = ($page - 1) * $perPage;

// Get translated content (content with VJ tags)
if ($category === 'series') {
    $content = $seriesClass->getTranslatedSeries($perPage, $offset, $sortBy, $vjFilter);
    $totalContent = $seriesClass->countTranslatedSeries($vjFilter);
    $pageTitle = 'Translated Series';
    $contentType = 'series';
} else {
    $content = $movie->getTranslatedMovies($perPage, $offset, $sortBy, $vjFilter);
    $totalContent = $movie->countTranslatedMovies($vjFilter);
    $pageTitle = 'Translated Movies';
    $contentType = 'movie';
}

// If filtering by VJ, update page title
if ($vjFilter) {
    $pageTitle .= ' by ' . htmlspecialchars($vjFilter);
}

// Calculate total pages
$totalPages = ceil($totalContent / $perPage);

// Get all VJs for filter
$allVJs = ($category === 'series') ? $seriesClass->getAllVJs() : $movie->getAllVJs();
// Get user favorites if logged in
$userFavorites = [];
if ($user->isLoggedIn()) {
    if ($category === 'series') {
        $favContent = $seriesClass->getUserFavorites($_SESSION['user_id']);
    } else {
        $favContent = $movie->getUserFavorites($_SESSION['user_id']);
    }
    $userFavorites = array_column($favContent, 'id');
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
            <div class="browse-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
                <h1 class="page-title" style="margin-bottom: 0;"><?php echo $pageTitle; ?></h1>
                
            </div>
            
            <!-- VJ Filter -->
            <?php if (!empty($allVJs)): ?>
            <div class="vj-filter" style="margin-bottom: 2rem;">
                <h4 style="font-size: 1rem; margin-bottom: 1rem; color: var(--text-secondary);">Filter by VJ:</h4>
                <div class="filter-buttons">
                    <a href="<?php echo 'translated.php?' . http_build_query(array_merge($_GET, ['vj' => ''])); ?>" 
                       class="btn btn-sm <?php echo empty($vjFilter) ? 'btn-primary' : 'btn-secondary'; ?>">
                        All VJs
                    </a>
                    <?php foreach ($allVJs as $vj): ?>
                        <a href="<?php echo 'translated.php?' . http_build_query(array_merge($_GET, ['vj' => $vj])); ?>" 
                           class="btn btn-sm <?php echo $vjFilter === $vj ? 'btn-primary' : 'btn-secondary'; ?>">
                            <?php echo htmlspecialchars($vj); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Category Toggle -->
            <div class="category-toggle" style="margin-bottom: 2rem;">
                <a href="translated.php?category=movies" class="btn btn-lg <?php echo $category === 'movies' ? 'btn-primary' : 'btn-secondary'; ?>">
                    🎬 Movies
                </a>
                <a href="translated.php?category=series" class="btn btn-lg <?php echo $category === 'series' ? 'btn-primary' : 'btn-secondary'; ?>">
                    📺 Series
                </a>
            </div>
            
            <!-- Content Grid -->
            <?php if (!empty($content)): ?>
            <div class="movies-grid">
                <?php foreach ($content as $item): ?>
                    <?php 
                    $link = $category === 'series' ? 'series_detail.php?id=' . $item['id'] : 'watch.php?id=' . $item['id'];
                    $thumbnail = $category === 'series' ? ($item['thumbnail'] ?? $item['poster'] ?? 'assets/img/placeholder.jpg') : $item['thumbnail'];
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
                            <?php $isFav = in_array($item['id'], $userFavorites); ?>
                            <div role="button" class="mylist-btn <?php echo $isFav ? 'added' : ''; ?>" 
                                    onclick="toggleMyList(event, <?php echo $item['id']; ?>, '<?php echo $contentType; ?>')"
                                    title="<?php echo $isFav ? 'Remove from My List' : 'Add to My List'; ?>">
                                <?php echo $isFav ? '✓' : '+'; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="content-type-badge <?php echo $contentType; ?>">
                            <?php echo strtoupper($contentType); ?>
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
                <h2>No translated content found</h2>
                <p class="text-secondary">Check back later for new translated <?php echo $category; ?>.</p>
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">Back to Home</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/main.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>

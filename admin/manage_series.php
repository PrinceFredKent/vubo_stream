<?php
require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';
require_once '../classes/Series.php';
require_once '../classes/TMDB.php';

$user = new User();

// Check if user is admin
if (!$user->isLoggedIn() || !$user->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$series = new Series();
$tmdb = new TMDB();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_series') {
        $result = $series->addSeries($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'add_season') {
        $result = $series->addSeason($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'add_episode') {
        $result = $series->addEpisode($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'delete_series') {
        $result = $series->deleteSeries($_POST['series_id']);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get all series
$allSeries = $series->getAllSeries(100, 0);

// Get stats
$db = new Database();
$stats = [
    'total_series' => $db->single("SELECT COUNT(*) as count FROM series")['count'] ?? 0,
    'total_seasons' => $db->single("SELECT COUNT(*) as count FROM seasons")['count'] ?? 0,
    'total_episodes' => $db->single("SELECT COUNT(*) as count FROM episodes")['count'] ?? 0,
];

$pageTitle = 'Manage Series';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Series - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    <script src="../assets/js/toast.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
<div class="container mt-page" style="min-height: 80vh;">
    <h1 class="page-title">Manage TV Series</h1>
    
    <!-- Navigation Tabs -->
    <!-- Navigation Tabs -->
    <div style="display: flex; gap: var(--spacing-sm); margin: var(--spacing-lg) 0; border-bottom: 2px solid var(--glass-border); padding-bottom: 0; overflow-x: auto;">
        <a href="index.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
            🎬 Movies
        </a>
        <a href="translated_movies.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
            🎬 Translated Movies
        </a>
        <a href="manage_series.php" class="btn btn-primary" style="border-radius: var(--radius-md) var(--radius-md) 0 0; border-bottom: 3px solid var(--primary-red);">
            📺 TV Series
        </a>
        <a href="translated_series.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
            📺 Translated Series
        </a>
        <a href="feedback.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
            🗣️ Feedback
        </a>
    </div>
    

    
    <!-- Stats -->
    <div class="grid grid-3" style="margin-bottom: var(--spacing-xl);">
        <div class="card text-center">
            <h3 style="font-size: 2.5rem; color: var(--primary-red); margin-bottom: 0.5rem;">
                <?php echo $stats['total_series']; ?>
            </h3>
            <p class="text-secondary">Total Series</p>
        </div>
        <div class="card text-center">
            <h3 style="font-size: 2.5rem; color: var(--primary-red); margin-bottom: 0.5rem;">
                <?php echo $stats['total_seasons']; ?>
            </h3>
            <p class="text-secondary">Total Seasons</p>
        </div>
        <div class="card text-center">
            <h3 style="font-size: 2.5rem; color: var(--primary-red); margin-bottom: 0.5rem;">
                <?php echo $stats['total_episodes']; ?>
            </h3>
            <p class="text-secondary">Total Episodes</p>
        </div>
    </div>
    
    <!-- Add Series Form -->
    <div class="card" style="margin-bottom: var(--spacing-lg);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
            <h3 style="margin: 0;">Add New Series</h3>
            <button onclick="openTMDBTVSearch()" class="btn btn-secondary">
                🔍 Search TMDB
            </button>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="add_series">
            
            <div class="grid grid-2" style="gap: var(--spacing-md);">
                <input type="hidden" name="tmdb_id" id="tmdb_id">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Release Year *</label>
                    <input type="number" name="release_year" class="form-control" value="<?php echo date('Y'); ?>" required>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Genre</label>
                    <input type="text" name="genre" class="form-control" placeholder="Drama, Thriller">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Rating (0-10)</label>
                    <input type="number" step="0.1" min="0" max="10" name="rating" class="form-control" value="0">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Poster URL</label>
                    <input type="text" name="poster" id="series_poster_input" class="form-control">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Backdrop URL</label>
                    <input type="text" name="backdrop" id="series_backdrop_input" class="form-control">
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <input type="checkbox" name="is_featured" value="1">
                        Featured Series
                    </label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Add Series</button>
        </form>
    </div>
    
    <!-- Series List -->
    <div class="card">
        <h3 style="margin-bottom: var(--spacing-md);">All Series</h3>
        
        <?php if (empty($allSeries)): ?>
            <p class="text-secondary text-center" style="padding: var(--spacing-xl);">
                No series added yet. Add your first series above!
            </p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Year</th>
                            <th>Seasons</th>
                            <th>Episodes</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allSeries as $show): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($show['title']); ?></strong>
                                    <?php if ($show['is_featured']): ?>
                                        <span class="badge" style="background: var(--primary-red); margin-left: 0.5rem;">Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $show['release_year']; ?></td>
                                <td><?php echo $show['total_seasons']; ?></td>
                                <td><?php echo $show['total_episodes']; ?></td>
                                <td>⭐ <?php echo number_format($show['rating'], 1); ?></td>
                                <td><?php echo htmlspecialchars($show['status']); ?></td>
                                <td>
                                    <a href="manage_episodes.php?series_id=<?php echo $show['id']; ?>" class="btn btn-sm btn-secondary">
                                        Manage Episodes
                                    </a>
                                    <a href="../series_detail.php?id=<?php echo $show['id']; ?>" class="btn btn-sm btn-secondary" target="_blank">
                                        View
                                    </a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this series and all its seasons/episodes?');">
                                        <input type="hidden" name="action" value="delete_series">
                                        <input type="hidden" name="series_id" value="<?php echo $show['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- TMDB TV Search Modal -->
<div id="tmdbTVModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.95); z-index: var(--z-modal); padding: var(--spacing-lg); overflow-y: auto;">
    <div class="container">
        <div class="card" style="max-width: 1000px; margin: var(--spacing-lg) auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                <h3>Search TMDB TV Shows</h3>
                <button onclick="closeTMDBTVModal()" class="btn btn-secondary btn-sm">✕ Close</button>
            </div>
            
            <div class="form-group">
                <input 
                    type="text" 
                    id="tmdbTVSearchInput" 
                    class="form-control" 
                    placeholder="Search for a TV show..."
                    onkeypress="if(event.key === 'Enter') searchTMDBTV()"
                >
            </div>
            
            <button onclick="searchTMDBTV()" class="btn btn-primary mb-3">Search</button>
            
            <div id="tmdbTVResults" style="margin-top: var(--spacing-md);"></div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script src="../assets/js/toast.js"></script>
<script>
// Show toast notifications for PHP messages
<?php if (isset($message)): ?>
toast.<?php echo $messageType; ?>('<?php echo addslashes($message); ?>');
<?php endif; ?>
</script>

<script>
function openTMDBTVSearch() {
    document.getElementById('tmdbTVModal').style.display = 'block';
    document.getElementById('tmdbTVSearchInput').focus();
}

function closeTMDBTVModal() {
    document.getElementById('tmdbTVModal').style.display = 'none';
    document.getElementById('tmdbTVResults').innerHTML = '';
}

function searchTMDBTV() {
    const query = document.getElementById('tmdbTVSearchInput').value.trim();
    if (!query) return;
    
    const resultsDiv = document.getElementById('tmdbTVResults');
    resultsDiv.innerHTML = '<div class="loading-container"><div class="spinner"></div></div>';
    
    fetch(`../api/tmdb_tv.php?action=search&query=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.results.length > 0) {
                let html = '<div class="grid grid-3">';
                data.results.forEach(show => {
                    const posterUrl = show.poster_path 
                        ? `https://image.tmdb.org/t/p/w500${show.poster_path}` 
                        : 'https://via.placeholder.com/300x450?text=No+Image';
                    
                    html += `
                        <div class="card" style="cursor: pointer;" onclick="selectTMDBTV(${show.id})">
                            <img src="${posterUrl}" alt="${show.name}" style="width: 100%; border-radius: var(--radius-md); margin-bottom: var(--spacing-sm);">
                            <h4 style="font-size: 1rem; margin-bottom: 0.25rem;">${show.name}</h4>
                            <p style="color: var(--text-secondary); font-size: 0.85rem;">${show.first_air_date ? show.first_air_date.substring(0, 4) : 'N/A'}</p>
                            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.5rem;">${show.overview ? show.overview.substring(0, 100) + '...' : 'No description'}</p>
                            <button class="btn btn-primary btn-sm" style="width: 100%; margin-top: var(--spacing-sm);">
                                Select This Series
                            </button>
                        </div>
                    `;
                });
                html += '</div>';
                resultsDiv.innerHTML = html;
            } else {
                resultsDiv.innerHTML = '<p style="text-align: center; color: var(--text-secondary);">No results found. Try a different search term.</p>';
            }
        })
        .catch(error => {
            resultsDiv.innerHTML = '<div class="alert alert-error">Error searching TMDB. Make sure your API key is configured.</div>';
            console.error('TMDB search error:', error);
        });
}

function selectTMDBTV(tmdbId) {
    fetch(`../api/tmdb_tv.php?action=details&tmdb_id=${tmdbId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const show = data.data;
                
                // Fill in the add series form
                document.getElementById('tmdb_id').value = show.tmdb_id;
                document.querySelector('input[name="title"]').value = show.title;
                document.querySelector('textarea[name="description"]').value = show.description;
                document.querySelector('input[name="release_year"]').value = show.release_year;
                document.querySelector('input[name="genre"]').value = show.genre;
                document.querySelector('input[name="rating"]').value = show.rating;
                document.querySelector('select[name="status"]').value = show.status;
                document.querySelector('#series_poster_input').value = show.poster;
                document.querySelector('#series_backdrop_input').value = show.backdrop;
                
                // Close modal and scroll to form
                closeTMDBTVModal();
                document.querySelector('input[name="title"]').scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Show success message
                toast.info('Series details auto-filled! Now add seasons and episodes.');
            } else {
                toast.error('Failed to get series details: ' + data.message);
            }
        })
        .catch(error => {
            toast.error('Error getting series details');
            console.error('TMDB details error:', error);
        });
}
</script>
</body>
</html>

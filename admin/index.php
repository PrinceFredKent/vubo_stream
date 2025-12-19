<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Movie.php';

$user = new User();

// Redirect if not logged in or not admin
if (!$user->isLoggedIn() || !$user->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$movieClass = new Movie();

// Handle movie operations
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $data = [
            'title' => $_POST['title'],
            'description' => $_POST['description'],
            'duration' => $_POST['duration'],
            'release_year' => $_POST['release_year'],
            'genre' => $_POST['genre'],
            'rating' => $_POST['rating'],
            'thumbnail' => $_POST['thumbnail'],
            'video_url' => $_POST['video_url'],
            'trailer_url' => $_POST['trailer_url'] ?? '',
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0
        ];
        
        $result = $movieClass->addMovie($data);
        if ($result['success']) {
            $message = 'Movie added successfully';
        } else {
            $error = $result['message'];
        }
    } elseif ($action === 'delete') {
        $movieId = $_POST['movie_id'];
        $result = $movieClass->deleteMovie($movieId);
        if ($result['success']) {
            $message = 'Movie deleted successfully';
        } else {
            $error = $result['message'];
        }
    } elseif ($action === 'update') {
        $movieId = $_POST['movie_id'];
        $data = [
            'title' => $_POST['title'],
            'description' => $_POST['description'],
            'duration' => $_POST['duration'],
            'release_year' => $_POST['release_year'],
            'genre' => $_POST['genre'],
            'rating' => $_POST['rating'],
            'thumbnail' => $_POST['thumbnail'],
            'video_url' => $_POST['video_url'],
            'trailer_url' => $_POST['trailer_url'] ?? '',
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0
        ];
        
        $result = $movieClass->updateMovie($movieId, $data);
        if ($result['success']) {
            $message = 'Movie updated successfully';
        } else {
            $error = $result['message'];
        }
    }
}

// Get all movies
$allMovies = $movieClass->getAllMovies(100, 0);

// Get statistics
$db = new Database();
$totalMovies = $db->single("SELECT COUNT(*) as count FROM movies")['count'];
$totalUsers = $db->single("SELECT COUNT(*) as count FROM users")['count'];
$totalViews = $db->single("SELECT SUM(views) as total FROM movies")['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    <script src="../assets/js/toast.js"></script>
    <script src="../assets/js/chunked-uploader.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-page" style="min-height: 80vh;">
        <div class="section">
            <h1 class="fade-in">Admin Dashboard</h1>
            
            <!-- Navigation Tabs -->
            <!-- Navigation Tabs -->
            <div style="display: flex; gap: var(--spacing-sm); margin: var(--spacing-lg) 0; border-bottom: 2px solid var(--glass-border); padding-bottom: 0; overflow-x: auto;">
                <a href="index.php" class="btn btn-primary" style="border-radius: var(--radius-md) var(--radius-md) 0 0; border-bottom: 3px solid var(--primary-red);">
                    🎬 Movies
                </a>
                <a href="translated_movies.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                    🎬 Translated Movies
                </a>
                <a href="manage_series.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                    📺 TV Series
                </a>
                <a href="translated_series.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                    📺 Translated Series
                </a>
                <a href="feedback.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                    🗣️ Feedback
                </a>
            </div>
            
            <!-- Statistics -->
            <div class="grid grid-3" style="margin: var(--spacing-lg) 0;">
                <div class="card text-center">
                    <h2 style="color: var(--primary-red);"><?php echo $totalMovies; ?></h2>
                    <p style="color: var(--text-secondary);">Total Movies</p>
                </div>
                <div class="card text-center">
                    <h2 style="color: var(--primary-red);"><?php echo $totalUsers; ?></h2>
                    <p style="color: var(--text-secondary);">Total Users</p>
                </div>
                <div class="card text-center">
                    <h2 style="color: var(--primary-red);"><?php echo number_format($totalViews); ?></h2>
                    <p style="color: var(--text-secondary);">Total Views</p>
                </div>
            </div>
            

            
            <!-- Add Movie Form -->
            <div class="card" style="margin-bottom: var(--spacing-lg);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                    <h3 style="margin: 0;">Add New Movie</h3>
                    <button onclick="openTMDBSearch()" class="btn btn-secondary">
                        🔍 Search TMDB
                    </button>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Release Year *</label>
                            <input type="number" name="release_year" class="form-control" value="<?php echo date('Y'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Duration (minutes) *</label>
                            <input type="number" name="duration" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Rating (0-10) *</label>
                            <input type="number" step="0.1" min="0" max="10" name="rating" class="form-control" value="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Genre *</label>
                            <input type="text" name="genre" class="form-control" placeholder="Action, Drama, Sci-Fi" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Thumbnail *</label>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <input type="text" name="thumbnail" id="thumbnail_input" class="form-control" placeholder="Or paste URL" required>
                                <label for="thumbnail_file" class="btn btn-secondary" style="margin: 0; white-space: nowrap;">
                                    📁 Upload Image
                                </label>
                                <input type="file" id="thumbnail_file" accept="image/*" style="display: none;" onchange="uploadFile(this, 'image', 'thumbnail_input')">
                            </div>
                            <div id="thumbnail_progress" style="display: none; margin-top: 0.5rem;">
                                <div style="width: 100%; height: 4px; background: rgba(255,255,255,0.2); border-radius: 2px; overflow: hidden;">
                                    <div id="thumbnail_progress_bar" style="width: 0%; height: 100%; background: var(--primary-red); transition: width 0.3s;"></div>
                                </div>
                                <p id="thumbnail_status" style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.25rem;"></p>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Video File *</label>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <input type="text" name="video_url" id="video_url_input" class="form-control" placeholder="Or paste URL" required>
                                <label for="video_file" class="btn btn-secondary" style="margin: 0; white-space: nowrap;">
                                    📁 Upload Video
                                </label>
                                <input type="file" id="video_file" accept="video/*,.mkv" style="display: none;" onchange="uploadFile(this, 'video', 'video_url_input')">
                            </div>
                            <div id="video_progress" style="display: none; margin-top: 0.5rem;">
                                <div style="width: 100%; height: 4px; background: rgba(255,255,255,0.2); border-radius: 2px; overflow: hidden;">
                                    <div id="video_progress_bar" style="width: 0%; height: 100%; background: var(--primary-red); transition: width 0.3s;"></div>
                                </div>
                                <p id="video_status" style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.25rem;"></p>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Trailer URL</label>
                            <input type="text" name="trailer_url" class="form-control" placeholder="assets/videos/trailers/trailer.mp4">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="is_featured">
                            <span>Featured Movie (show on homepage billboard)</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Add Movie</button>
                </form>
            </div>
            
            <!-- Movies List -->
            <div class="card">
                <h3 style="margin-bottom: var(--spacing-md);">Manage Movies</h3>
                
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--glass-border);">
                                <th style="padding: var(--spacing-sm); text-align: left;">Title</th>
                                <th style="padding: var(--spacing-sm); text-align: left;">Year</th>
                                <th style="padding: var(--spacing-sm); text-align: left;">Genre</th>
                                <th style="padding: var(--spacing-sm); text-align: left;">Rating</th>
                                <th style="padding: var(--spacing-sm); text-align: left;">Views</th>
                                <th style="padding: var(--spacing-sm); text-align: left;">Featured</th>
                                <th style="padding: var(--spacing-sm); text-align: left;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allMovies as $m): ?>
                                <tr style="border-bottom: 1px solid var(--glass-border);">
                                    <td style="padding: var(--spacing-sm);"><?php echo htmlspecialchars($m['title']); ?></td>
                                    <td style="padding: var(--spacing-sm);"><?php echo $m['release_year']; ?></td>
                                    <td style="padding: var(--spacing-sm);"><?php echo htmlspecialchars($m['genre']); ?></td>
                                    <td style="padding: var(--spacing-sm);">⭐ <?php echo number_format($m['rating'], 1); ?></td>
                                    <td style="padding: var(--spacing-sm);"><?php echo number_format($m['views']); ?></td>
                                    <td style="padding: var(--spacing-sm);"><?php echo $m['is_featured'] ? '✓' : ''; ?></td>
                                    <td style="padding: var(--spacing-sm);">
                                        <div style="display: flex; gap: 0.5rem;">
                                            <a href="../watch.php?id=<?php echo $m['id']; ?>" class="btn btn-secondary btn-sm" target="_blank">View</a>
                                            <button onclick="editMovie(<?php echo htmlspecialchars(json_encode($m)); ?>)" class="btn btn-secondary btn-sm">Edit</button>
                                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this movie?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="movie_id" value="<?php echo $m['id']; ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm" style="background: rgba(229, 9, 20, 0.2);">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Movie Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.9); z-index: var(--z-modal); padding: var(--spacing-lg); overflow-y: auto;">
        <div class="container">
            <div class="card" style="max-width: 800px; margin: var(--spacing-lg) auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                    <h3>Edit Movie</h3>
                    <button onclick="closeEditModal()" class="btn btn-secondary btn-sm">✕ Close</button>
                </div>
                
                <form method="POST" action="" id="editForm">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="movie_id" id="edit_movie_id">
                    
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Release Year *</label>
                            <input type="number" name="release_year" id="edit_release_year" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Duration (minutes) *</label>
                            <input type="number" name="duration" id="edit_duration" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Rating (0-10) *</label>
                            <input type="number" step="0.1" min="0" max="10" name="rating" id="edit_rating" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Genre *</label>
                            <input type="text" name="genre" id="edit_genre" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Thumbnail URL *</label>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <input type="text" name="thumbnail" id="edit_thumbnail" class="form-control" required>
                                <label for="edit_thumbnail_file" class="btn btn-secondary btn-sm" style="margin: 0; white-space: nowrap;">
                                    📁 Upload
                                </label>
                                <input type="file" id="edit_thumbnail_file" accept="image/*" style="display: none;" onchange="uploadFile(this, 'image', 'edit_thumbnail')">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Video URL *</label>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <input type="text" name="video_url" id="edit_video_url" class="form-control" required>
                                <label for="edit_video_file" class="btn btn-secondary btn-sm" style="margin: 0; white-space: nowrap;">
                                    📁 Upload
                                </label>
                                <input type="file" id="edit_video_file" accept="video/*" style="display: none;" onchange="uploadFile(this, 'video', 'edit_video_url')">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Trailer URL</label>
                            <input type="text" name="trailer_url" id="edit_trailer_url" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description *</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="is_featured" id="edit_is_featured">
                            <span>Featured Movie</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Movie</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- TMDB Search Modal -->
    <div id="tmdbModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.95); z-index: var(--z-modal); padding: var(--spacing-lg); overflow-y: auto;">
        <div class="container">
            <div class="card" style="max-width: 1000px; margin: var(--spacing-lg) auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                    <h3>Search TMDB</h3>
                    <button onclick="closeTMDBModal()" class="btn btn-secondary btn-sm">✕ Close</button>
                </div>
                
                <div class="form-group">
                    <input 
                        type="text" 
                        id="tmdbSearchInput" 
                        class="form-control" 
                        placeholder="Search for a movie..."
                        onkeypress="if(event.key === 'Enter') searchTMDB()"
                    >
                </div>
                
                <button onclick="searchTMDB()" class="btn btn-primary mb-3">Search</button>
                
                <div id="tmdbResults" style="margin-top: var(--spacing-md);"></div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script src="../assets/js/toast.js"></script>
    <script>
    // Show toast notifications for PHP messages
    <?php if ($message): ?>
    toast.success('<?php echo addslashes($message); ?>');
    <?php endif; ?>
    
    <?php if ($error): ?>
    toast.error('<?php echo addslashes($error); ?>');
    <?php endif; ?>
    </script>
    
    <script>
    // File Upload Function
    function uploadFile(input, fileType, targetInputId) {
        const file = input.files[0];
        if (!file) return;
        
        const progressDiv = document.getElementById(fileType + '_progress');
        const progressBar = document.getElementById(fileType + '_progress_bar');
        const statusText = document.getElementById(fileType + '_status');
        const targetInput = document.getElementById(targetInputId);
        
        // Show progress
        progressDiv.style.display = 'block';
        progressBar.style.width = '0%';
        statusText.textContent = 'Starting upload for ' + file.name + '...';
        
        const uploader = new ChunkedUploader(file, {
            url: '../api/upload.php',
            chunkSize: 2 * 1024 * 1024, // 2MB
            onProgress: (percent) => {
                progressBar.style.width = percent + '%';
                statusText.textContent = 'Uploading... ' + percent + '%';
            },
            onSuccess: (response) => {
                targetInput.value = response.file_path;
                progressBar.style.width = '100%';
                statusText.textContent = '✓ Uploaded successfully!';
                statusText.style.color = '#4ade80';
                
                // Hide progress after 2 seconds
                setTimeout(() => {
                    progressDiv.style.display = 'none';
                }, 2000);
            },
            onError: (message) => {
                statusText.textContent = '✗ ' + message;
                statusText.style.color = 'var(--primary-red)';
            }
        });
        
        uploader.start();
    }
    
    // TMDB Search Functions
    function openTMDBSearch() {
        document.getElementById('tmdbModal').style.display = 'block';
        document.getElementById('tmdbSearchInput').focus();
    }
    
    function closeTMDBModal() {
        document.getElementById('tmdbModal').style.display = 'none';
        document.getElementById('tmdbResults').innerHTML = '';
    }
    
    function searchTMDB() {
        const query = document.getElementById('tmdbSearchInput').value.trim();
        if (!query) return;
        
        const resultsDiv = document.getElementById('tmdbResults');
        resultsDiv.innerHTML = '<div class="loading-container"><div class="spinner"></div></div>';
        
        fetch(`../api/tmdb_search.php?action=search&query=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.results.length > 0) {
                    let html = '<div class="grid grid-3">';
                    data.results.forEach(movie => {
                        const posterUrl = movie.poster_path 
                            ? `https://image.tmdb.org/t/p/w500${movie.poster_path}` 
                            : 'https://via.placeholder.com/300x450?text=No+Image';
                        
                        html += `
                            <div class="card" style="cursor: pointer;" onclick="selectTMDBMovie(${movie.id})">
                                <img src="${posterUrl}" alt="${movie.title}" style="width: 100%; border-radius: var(--radius-md); margin-bottom: var(--spacing-sm);">
                                <h4 style="font-size: 1rem; margin-bottom: 0.25rem;">${movie.title}</h4>
                                <p style="color: var(--text-secondary); font-size: 0.85rem;">${movie.release_date ? movie.release_date.substring(0, 4) : 'N/A'}</p>
                                <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.5rem;">${movie.overview ? movie.overview.substring(0, 100) + '...' : 'No description'}</p>
                                <button class="btn btn-primary btn-sm" style="width: 100%; margin-top: var(--spacing-sm);">
                                    Select This Movie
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
                resultsDiv.innerHTML = '<div style="text-align: center; padding: 2rem;"><p style="color: var(--text-secondary);">Error searching TMDB. Make sure your API key is configured.</p></div>';
                toast.error('Error searching TMDB. Make sure your API key is configured.');
                console.error('TMDB search error:', error);
            });
    }
    
    function selectTMDBMovie(tmdbId) {
        fetch(`../api/tmdb_search.php?action=details&tmdb_id=${tmdbId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const movie = data.data;
                    
                    // Fill in the add movie form
                    document.querySelector('input[name="title"]').value = movie.title;
                    document.querySelector('textarea[name="description"]').value = movie.description;
                    document.querySelector('input[name="duration"]').value = movie.duration;
                    document.querySelector('input[name="release_year"]').value = movie.release_year;
                    document.querySelector('input[name="genre"]').value = movie.genre;
                    document.querySelector('input[name="rating"]').value = movie.rating;
                    document.querySelector('input[name="thumbnail"]').value = movie.thumbnail;
                    document.querySelector('input[name="trailer_url"]').value = movie.trailer_url;
                    
                    // Close modal and scroll to form
                    closeTMDBModal();
                    document.querySelector('input[name="title"]').scrollIntoView({ behavior: 'smooth', block: 'center' });
                    
                    // Show success message
                    toast.info('Movie details auto-filled! Now just add your video file path.');
                } else {
                    toast.error('Failed to get movie details: ' + data.message);
                }
            })
            .catch(error => {
                toast.error('Error getting movie details');
                console.error('TMDB details error:', error);
            });
    }
    
    // Edit Movie Functions
    function editMovie(movie) {
        document.getElementById('edit_movie_id').value = movie.id;
        document.getElementById('edit_title').value = movie.title;
        document.getElementById('edit_description').value = movie.description;
        document.getElementById('edit_duration').value = movie.duration;
        document.getElementById('edit_release_year').value = movie.release_year;
        document.getElementById('edit_genre').value = movie.genre;
        document.getElementById('edit_rating').value = movie.rating;
        document.getElementById('edit_thumbnail').value = movie.thumbnail;
        document.getElementById('edit_video_url').value = movie.video_url;
        document.getElementById('edit_trailer_url').value = movie.trailer_url || '';
        document.getElementById('edit_is_featured').checked = movie.is_featured == 1;
        
        document.getElementById('editModal').style.display = 'block';
    }
    
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    </script>
</body>
</html>

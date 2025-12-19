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

$seriesClass = new Series();
$tmdb = new TMDB();

// Get series ID
$seriesId = isset($_GET['series_id']) ? (int)$_GET['series_id'] : 0;

if (!$seriesId) {
    header('Location: manage_series.php');
    exit;
}

// Get series details
$series = $seriesClass->getSeriesById($seriesId);
if (!$series) {
    header('Location: manage_series.php');
    exit;
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_season') {
        $_POST['series_id'] = $seriesId;
        $result = $seriesClass->addSeason($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'add_episode') {
        $_POST['series_id'] = $seriesId;
        $result = $seriesClass->addEpisode($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'delete_episode') {
        $result = $seriesClass->deleteEpisode($_POST['episode_id']);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get seasons and episodes
$seasons = $seriesClass->getSeasons($seriesId);

$pageTitle = 'Manage Episodes - ' . $series['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    <script src="../assets/js/toast.js"></script>
    <script src="../assets/js/chunked-uploader.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-page" style="min-height: 80vh;">
        <div style="margin-bottom: var(--spacing-lg);">
            <a href="manage_series.php" class="btn btn-secondary btn-sm">← Back to Series</a>
        </div>
        
        <h1 class="page-title"><?php echo htmlspecialchars($series['title']); ?></h1>
        <p class="text-secondary" style="margin-bottom: var(--spacing-xl);">
            Manage seasons and episodes for this series
        </p>
        

        
        <!-- Add Season Form -->
        <div class="card" style="margin-bottom: var(--spacing-lg);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                <h3 style="margin: 0;">Add New Season</h3>
                <button onclick="autoFillSeason()" class="btn btn-secondary btn-sm" id="autoFillBtn">
                    🔍 Auto-fill from TMDB
                </button>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_season">
                
                <div class="grid grid-3" style="gap: var(--spacing-md);">
                    <div class="form-group">
                        <label class="form-label">Season Number *</label>
                        <input type="number" name="season_number" id="season_number" class="form-control" min="1" required onchange="updateAutoFillButton()">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" id="season_title" class="form-control" placeholder="Season 1">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Episode Count</label>
                        <input type="number" name="episode_count" id="season_episode_count" class="form-control" min="0" value="0">
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="season_description" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Poster URL</label>
                        <input type="text" name="poster" id="season_poster" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Air Date</label>
                        <input type="date" name="air_date" id="season_air_date" class="form-control">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Add Season</button>
            </form>
        </div>
        
        <!-- Seasons and Episodes List -->
        <?php if (empty($seasons)): ?>
            <div class="card text-center" style="padding: var(--spacing-xl);">
                <h3>No Seasons Yet</h3>
                <p class="text-secondary">Add your first season above to get started!</p>
            </div>
        <?php else: ?>
            <?php foreach ($seasons as $season): ?>
                <?php $episodes = $seriesClass->getEpisodes($season['id']); ?>
                
                <div class="card" style="margin-bottom: var(--spacing-lg);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                        <div>
                            <h3 style="margin: 0;">
                                <?php echo htmlspecialchars($season['title'] ?: 'Season ' . $season['season_number']); ?>
                            </h3>
                            <p class="text-secondary" style="margin-top: 0.25rem;">
                                <?php echo count($episodes); ?> Episodes
                            </p>
                        </div>
                        
                        <button onclick="toggleAddEpisode(<?php echo $season['id']; ?>)" class="btn btn-primary btn-sm">
                            + Add Episode
                        </button>
                    </div>
                    
                    <!-- Add Episode Form (Hidden by default) -->
                    <div id="addEpisodeForm_<?php echo $season['id']; ?>" style="display: none; margin-bottom: var(--spacing-md); padding: var(--spacing-md); background: rgba(0,0,0,0.3); border-radius: var(--radius-md);">
                        <h4 style="margin-bottom: var(--spacing-sm);">Add Episode to <?php echo $season['title'] ?: 'Season ' . $season['season_number']; ?></h4>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_episode">
                            <input type="hidden" name="season_id" value="<?php echo $season['id']; ?>">
                            
                            <div class="grid grid-2" style="gap: var(--spacing-md);">
                                <div class="form-group">
                                    <label class="form-label">Episode Number *</label>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <input type="number" name="episode_number" id="ep_number_<?php echo $season['id']; ?>" class="form-control" min="1" required>
                                        <button type="button" onclick="autoFillEpisode(<?php echo $season['id']; ?>, <?php echo $season['season_number']; ?>)" class="btn btn-secondary btn-sm" title="Auto-fill from TMDB">
                                            🔍
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Title *</label>
                                    <input type="text" name="title" id="ep_title_<?php echo $season['id']; ?>" class="form-control" required>
                                </div>
                                
                                <div class="form-group" style="grid-column: 1 / -1;">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" id="ep_desc_<?php echo $season['id']; ?>" class="form-control" rows="2"></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Duration (minutes)</label>
                                    <input type="number" name="duration" id="ep_duration_<?php echo $season['id']; ?>" class="form-control" min="1">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Air Date</label>
                                    <input type="date" name="air_date" id="ep_air_date_<?php echo $season['id']; ?>" class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Video URL *</label>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <input type="text" name="video_url" id="video_url_<?php echo $season['id']; ?>" class="form-control" required>
                                        <label for="video_file_<?php echo $season['id']; ?>" class="btn btn-secondary btn-sm" style="margin: 0; white-space: nowrap;">
                                            📁 Upload
                                        </label>
                                        <input type="file" id="video_file_<?php echo $season['id']; ?>" accept="video/*,.mkv" style="display: none;" onchange="uploadEpisodeFile(this, <?php echo $season['id']; ?>)">
                                    </div>
                                    <div id="video_progress_<?php echo $season['id']; ?>" style="display: none; margin-top: 0.5rem;">
                                        <div style="width: 100%; height: 4px; background: rgba(255,255,255,0.2); border-radius: 2px; overflow: hidden;">
                                            <div id="video_progress_bar_<?php echo $season['id']; ?>" style="width: 0%; height: 100%; background: var(--primary-red); transition: width 0.3s;"></div>
                                        </div>
                                        <p id="video_status_<?php echo $season['id']; ?>" style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.25rem;"></p>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Thumbnail URL</label>
                                    <input type="text" name="thumbnail" id="ep_thumb_<?php echo $season['id']; ?>" class="form-control">
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: var(--spacing-sm);">
                                <button type="submit" class="btn btn-primary btn-sm">Add Episode</button>
                                <button type="button" onclick="toggleAddEpisode(<?php echo $season['id']; ?>)" class="btn btn-secondary btn-sm">Cancel</button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Episodes List -->
                    <?php if (empty($episodes)): ?>
                        <p class="text-secondary text-center" style="padding: var(--spacing-md);">
                            No episodes yet. Click "Add Episode" to add your first episode.
                        </p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Ep #</th>
                                        <th>Title</th>
                                        <th>Duration</th>
                                        <th>Air Date</th>
                                        <th>Views</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($episodes as $episode): ?>
                                        <tr>
                                            <td><?php echo $episode['episode_number']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($episode['title']); ?></strong></td>
                                            <td><?php echo $episode['duration'] ? $episode['duration'] . ' min' : '-'; ?></td>
                                            <td><?php echo $episode['air_date'] ?: '-'; ?></td>
                                            <td><?php echo number_format($episode['views']); ?></td>
                                            <td>
                                                <a href="../watch_episode.php?id=<?php echo $episode['id']; ?>" class="btn btn-sm btn-secondary" target="_blank">
                                                    Watch
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this episode?');">
                                                    <input type="hidden" name="action" value="delete_episode">
                                                    <input type="hidden" name="episode_id" value="<?php echo $episode['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script src="../assets/js/toast.js"></script>
    <script>
    // Show toast notifications for PHP messages
    <?php if ($message): ?>
    toast.<?php echo $messageType; ?>('<?php echo addslashes($message); ?>');
    <?php endif; ?>
    </script>
    
    <script>
    function toggleAddEpisode(seasonId) {
        const form = document.getElementById('addEpisodeForm_' + seasonId);
        if (form.style.display === 'none') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }
    
    function uploadEpisodeFile(input, seasonId) {
        const file = input.files[0];
        if (!file) return;
        
        const progressDiv = document.getElementById('video_progress_' + seasonId);
        const progressBar = document.getElementById('video_progress_bar_' + seasonId);
        const statusText = document.getElementById('video_status_' + seasonId);
        const targetInput = document.getElementById('video_url_' + seasonId);
        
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
    
    function updateAutoFillButton() {
        const seasonNumber = document.getElementById('season_number').value;
        const btn = document.getElementById('autoFillBtn');
        if (seasonNumber) {
            btn.textContent = `🔍 Auto-fill Season ${seasonNumber} from TMDB`;
            btn.disabled = false;
        } else {
            btn.textContent = '🔍 Auto-fill from TMDB';
            btn.disabled = true;
        }
    }
    
    function autoFillSeason() {
        const seasonNumber = document.getElementById('season_number').value;
        if (!seasonNumber) {
            toast.warning('Please enter a season number first');
            return;
        }
        
        const tmdbId = <?php echo $series['tmdb_id'] ?? 0; ?>;
        if (!tmdbId) {
            toast.error('This series does not have a TMDB ID. Please add it manually or update the series with TMDB data.');
            return;
        }
        
        const btn = document.getElementById('autoFillBtn');
        btn.textContent = 'Loading...';
        btn.disabled = true;
        
        fetch(`../api/tmdb_tv.php?action=season&tmdb_id=${tmdbId}&season_number=${seasonNumber}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const season = data.data;
                    
                    // Fill season details
                    document.getElementById('season_title').value = season.title || `Season ${seasonNumber}`;
                    document.getElementById('season_description').value = season.description || '';
                    document.getElementById('season_episode_count').value = season.episode_count || 0;
                    document.getElementById('season_poster').value = season.poster || '';
                    
                    if (season.air_date) {
                        document.getElementById('season_air_date').value = season.air_date;
                    }
                    
                    // Show episode preview
                    if (season.episodes && season.episodes.length > 0) {
                        let episodeList = `\n\nFound ${season.episodes.length} episodes:\n`;
                        season.episodes.slice(0, 5).forEach(ep => {
                            episodeList += `\n• E${ep.episode_number}: ${ep.title}`;
                        });
                        if (season.episodes.length > 5) {
                            episodeList += `\n... and ${season.episodes.length - 5} more`;
                        }
                        episodeList += '\n\nAfter adding this season, you can add episodes individually with their video files.';
                        
                        toast.success('Season details auto-filled!' + episodeList);
                    } else {
                        toast.success('Season details auto-filled!');
                    }
                    
                    btn.textContent = `🔍 Auto-fill Season ${seasonNumber} from TMDB`;
                    btn.disabled = false;
                } else {
                    toast.error('Failed to get season details: ' + data.message);
                    btn.textContent = `🔍 Auto-fill Season ${seasonNumber} from TMDB`;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                toast.error('Error fetching season details from TMDB');
                console.error('TMDB error:', error);
                btn.textContent = `🔍 Auto-fill Season ${seasonNumber} from TMDB`;
                btn.disabled = false;
            });
    }
    
    function autoFillEpisode(seasonId, seasonNumber) {
        const epNumberInput = document.getElementById('ep_number_' + seasonId);
        const epNumber = epNumberInput.value;
        
        if (!epNumber) {
            toast.warning('Please enter an episode number first');
            return;
        }
        
        const tmdbId = <?php echo $series['tmdb_id'] ?? 0; ?>;
        if (!tmdbId) {
            toast.error('This series does not have a TMDB ID.');
            return;
        }
        
        // Show loading state
        epNumberInput.disabled = true;
        
        fetch(`../api/tmdb_tv.php?action=season&tmdb_id=${tmdbId}&season_number=${seasonNumber}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const episodes = data.data.episodes;
                    const episode = episodes.find(ep => ep.episode_number == epNumber);
                    
                    if (episode) {
                        document.getElementById('ep_title_' + seasonId).value = episode.title;
                        document.getElementById('ep_desc_' + seasonId).value = episode.description;
                        document.getElementById('ep_duration_' + seasonId).value = episode.duration;
                        document.getElementById('ep_air_date_' + seasonId).value = episode.air_date;
                        document.getElementById('ep_thumb_' + seasonId).value = episode.thumbnail;
                        
                        toast.success(`Episode ${epNumber} details auto-filled!`);
                    } else {
                        toast.warning(`Episode ${epNumber} not found in Season ${seasonNumber} on TMDB.`);
                    }
                } else {
                    toast.error('Failed to get season details: ' + data.message);
                }
            })
            .catch(error => {
                toast.error('Error fetching details from TMDB');
                console.error('TMDB error:', error);
            })
            .finally(() => {
                epNumberInput.disabled = false;
            });
    }
    
    // Initialize button state
    updateAutoFillButton();
    </script>
</body>
</html>

<?php
/**
 * Series Class
 * Handles TV series, seasons, and episodes operations
 */

class Series {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // ==================== SERIES OPERATIONS ====================
    
    /**
     * Helper to get order by clause based on sort parameter
     */
    private function getOrderByClause($sortBy) {
        switch ($sortBy) {
            case 'vj':
                return "vj ASC, created_at DESC";
            case 'rating':
                return "rating DESC, created_at DESC";
            case 'oldest':
                return "created_at ASC";
            case 'title':
                return "title ASC";
            case 'views':
                return "views DESC";
            case 'newest':
            default:
                return "created_at DESC";
        }
    }

    /**
     * Get all series with optional filters
     */
    public function getAllSeries($limit = 20, $offset = 0, $genre = null, $search = null, $vj = null, $sortBy = 'newest') {
        $params = [];
        $sql = "SELECT * FROM series WHERE 1=1";
        
        if ($genre) {
            $sql .= " AND genre LIKE ?";
            $params[] = "%$genre%";
        }
        
        if ($search) {
            $sql .= " AND (title LIKE ? OR description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $sql .= " ORDER BY " . $this->getOrderByClause($sortBy) . " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get series by ID
     */
    public function getSeriesById($id) {
        $sql = "SELECT * FROM series WHERE id = ?";
        return $this->db->single($sql, [$id]);
    }
    
    /**
     * Get featured series
     */
    public function getFeaturedSeries($limit = 5) {
        $sql = "SELECT * FROM series WHERE is_featured = 1 ORDER BY views DESC, rating DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    /**
     * Get series by genre
     */
    public function getSeriesByGenre($genre, $limit = 20, $offset = 0, $sortBy = 'newest', $vj = null) {
        $params = ["%$genre%"];
        $sql = "SELECT * FROM series WHERE genre LIKE ?";
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $sql .= " ORDER BY " . $this->getOrderByClause($sortBy) . " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Count series by genre with optional VJ filter
     */
    public function countSeriesByGenre($genre, $vj = null) {
        $params = ["%$genre%"];
        $sql = "SELECT COUNT(*) as count FROM series WHERE genre LIKE ?";
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $result = $this->db->single($sql, $params);
        return $result ? $result['count'] : 0;
    }
    
    /**
     * Search series by title, genre, description, or VJ with relevance ranking
     */
    public function searchSeries($query, $limit = 20) {
        $searchTerm = '%' . $query . '%';
        
        $sql = "SELECT id, title, poster, release_year, rating, genre, description, vj
                FROM series 
                WHERE title LIKE ? 
                   OR genre LIKE ? 
                   OR description LIKE ?
                   OR vj LIKE ?
                ORDER BY 
                    CASE 
                        WHEN title LIKE ? THEN 1
                        WHEN title LIKE ? THEN 2
                        WHEN genre LIKE ? THEN 3
                        WHEN vj LIKE ? THEN 4
                        ELSE 5
                    END,
                    rating DESC,
                    views DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $searchTerm,      // VJ search
            $query . '%',     // Starts with query (highest priority)
            '%' . $query . '%',  // Contains query
            '%' . $query . '%',  // Genre contains query
            '%' . $query . '%',  // VJ contains query
            $limit
        ]);
    }
    
    /**
     * Get all unique genres
     */
    public function getAllGenres() {
        $sql = "SELECT DISTINCT genre FROM series ORDER BY genre";
        $results = $this->db->fetchAll($sql);
        
        $genres = [];
        foreach ($results as $row) {
            $genreList = explode(',', $row['genre']);
            foreach ($genreList as $genre) {
                $genre = trim($genre);
                if (!in_array($genre, $genres)) {
                    $genres[] = $genre;
                }
            }
        }
        sort($genres);
        return $genres;
    }
    
    /**
     * Get all unique VJs from series
     */
    public function getAllVJs() {
        $sql = "SELECT DISTINCT vj FROM series WHERE vj IS NOT NULL AND vj != '' ORDER BY vj ASC";
        $results = $this->db->fetchAll($sql);
        
        $vjs = [];
        foreach ($results as $row) {
            if (!empty($row['vj'])) {
                $vjs[] = $row['vj'];
            }
        }
        
        return $vjs;
    }
    
    /**
     * Increment series views
     */
    public function incrementViews($seriesId) {
        $sql = "UPDATE series SET views = views + 1 WHERE id = ?";
        return $this->db->query($sql, [$seriesId]);
    }

    /**
     * Get seasons with episodes for a series
     */
    public function getSeasonsBySeries($seriesId) {
        $seasons = $this->getSeasons($seriesId);
        foreach ($seasons as &$season) {
            $season['episodes'] = $this->getEpisodes($season['id']);
        }
        return $seasons;
    }

    /**
     * Get episodes for a specific season number
     */
    public function getEpisodesBySeason($seriesId, $seasonNumber) {
        $sql = "SELECT e.* FROM episodes e 
                INNER JOIN seasons s ON e.season_id = s.id 
                WHERE s.series_id = ? AND s.season_number = ? 
                ORDER BY e.episode_number ASC";
        return $this->db->fetchAll($sql, [$seriesId, $seasonNumber]);
    }

    /**
     * Get specific episode by numbers
     */
    public function getEpisode($seriesId, $seasonNumber, $episodeNumber) {
        $sql = "SELECT e.* FROM episodes e 
                INNER JOIN seasons s ON e.season_id = s.id 
                WHERE s.series_id = ? AND s.season_number = ? AND e.episode_number = ?";
        return $this->db->single($sql, [$seriesId, $seasonNumber, $episodeNumber]);
    }
    
    // ==================== SEASON OPERATIONS ====================
    
    /**
     * Get seasons for a series
     */
    public function getSeasons($seriesId) {
        $sql = "SELECT * FROM seasons WHERE series_id = ? ORDER BY season_number ASC";
        return $this->db->fetchAll($sql, [$seriesId]);
    }
    
    /**
     * Get season by ID
     */
    public function getSeasonById($seasonId) {
        $sql = "SELECT * FROM seasons WHERE id = ?";
        return $this->db->single($sql, [$seasonId]);
    }
    
    /**
     * Add season
     */
    public function addSeason($data) {
        $sql = "INSERT INTO seasons (series_id, season_number, title, description, episode_count, poster, air_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['series_id'],
            $data['season_number'],
            $data['title'] ?? "Season {$data['season_number']}",
            $data['description'] ?? '',
            $data['episode_count'] ?? 0,
            $data['poster'] ?? '',
            $data['air_date'] ?? null
        ];
        
        if ($this->db->query($sql, $params)) {
            $this->updateSeriesCounts($data['series_id']);
            return ['success' => true, 'message' => 'Season added successfully', 'season_id' => $this->db->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Failed to add season'];
    }
    
    // ==================== EPISODE OPERATIONS ====================
    
    /**
     * Get episodes for a season
     */
    public function getEpisodes($seasonId) {
        $sql = "SELECT * FROM episodes WHERE season_id = ? ORDER BY episode_number ASC";
        return $this->db->fetchAll($sql, [$seasonId]);
    }
    
    /**
     * Get episode by ID
     */
    public function getEpisodeById($episodeId) {
        $sql = "SELECT * FROM episodes WHERE id = ?";
        return $this->db->single($sql, [$episodeId]);
    }
    
    /**
     * Get next episode
     */
    public function getNextEpisode($currentEpisodeId) {
        $current = $this->getEpisodeById($currentEpisodeId);
        if (!$current) return null;
        
        // Try next episode in same season
        $sql = "SELECT * FROM episodes WHERE season_id = ? AND episode_number > ? ORDER BY episode_number ASC LIMIT 1";
        $next = $this->db->single($sql, [$current['season_id'], $current['episode_number']]);
        
        if ($next) return $next;
        
        // Try first episode of next season
        $season = $this->getSeasonById($current['season_id']);
        $sql = "SELECT * FROM seasons WHERE series_id = ? AND season_number > ? ORDER BY season_number ASC LIMIT 1";
        $nextSeason = $this->db->single($sql, [$season['series_id'], $season['season_number']]);
        
        if ($nextSeason) {
            $sql = "SELECT * FROM episodes WHERE season_id = ? ORDER BY episode_number ASC LIMIT 1";
            return $this->db->single($sql, [$nextSeason['id']]);
        }
        
        return null;
    }
    
    /**
     * Add episode
     */
    public function addEpisode($data) {
        $sql = "INSERT INTO episodes (series_id, season_id, episode_number, title, description, duration, video_url, thumbnail, air_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['series_id'],
            $data['season_id'],
            $data['episode_number'],
            $data['title'],
            $data['description'] ?? '',
            $data['duration'] ?? 0,
            $data['video_url'],
            $data['thumbnail'] ?? '',
            $data['air_date'] ?? null
        ];
        
        if ($this->db->query($sql, $params)) {
            $episodeId = $this->db->lastInsertId();
            $this->updateSeriesCounts($data['series_id']);
            
            return ['success' => true, 'message' => 'Episode added successfully', 'episode_id' => $episodeId];
        }
        return ['success' => false, 'message' => 'Failed to add episode'];
    }
    
    /**
     * Increment episode views
     */
    public function incrementEpisodeViews($episodeId) {
        $sql = "UPDATE episodes SET views = views + 1 WHERE id = ?";
        return $this->db->query($sql, [$episodeId]);
    }
    
    // ==================== ADMIN OPERATIONS ====================
    
    /**
     * Add series (admin)
     */
    public function addSeries($data) {
        $sql = "INSERT INTO series (title, description, release_year, genre, vj, rating, poster, backdrop, status, tmdb_id, is_featured) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['title'],
            $data['description'] ?? '',
            $data['release_year'] ?? date('Y'),
            $data['genre'] ?? '',
            $data['vj'] ?? null,
            $data['rating'] ?? 0.0,
            $data['poster'] ?? '',
            $data['backdrop'] ?? '',
            $data['status'] ?? 'Ongoing',
            $data['tmdb_id'] ?? null,
            $data['is_featured'] ?? 0
        ];
        
        if ($this->db->query($sql, $params)) {
            return ['success' => true, 'message' => 'Series added successfully', 'series_id' => $this->db->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Failed to add series'];
    }
    
    /**
     * Update series
     */
    public function updateSeries($id, $data) {
        $fields = [];
        $params = [];
        
        $allowedFields = ['title', 'description', 'release_year', 'genre', 'vj', 'rating', 'poster', 'backdrop', 'status', 'is_featured'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }
        
        $params[] = $id;
        $sql = "UPDATE series SET " . implode(', ', $fields) . " WHERE id = ?";
        
        if ($this->db->query($sql, $params)) {
            return ['success' => true, 'message' => 'Series updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update series'];
    }
    
    /**
     * Delete series
     */
    public function deleteSeries($id) {
        $sql = "DELETE FROM series WHERE id = ?";
        if ($this->db->query($sql, [$id])) {
            return ['success' => true, 'message' => 'Series deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete series'];
    }

    /**
     * Delete episode
     */
    public function deleteEpisode($id) {
        // Get series_id first to update counts later
        $episode = $this->getEpisodeById($id);
        if (!$episode) {
            return ['success' => false, 'message' => 'Episode not found'];
        }

        $sql = "DELETE FROM episodes WHERE id = ?";
        if ($this->db->query($sql, [$id])) {
            $this->updateSeriesCounts($episode['series_id']);
            return ['success' => true, 'message' => 'Episode deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete episode'];
    }
    
    /**
     * Update series counts
     */
    private function updateSeriesCounts($seriesId) {
        $sql = "UPDATE series SET 
                total_seasons = (SELECT COUNT(*) FROM seasons WHERE series_id = ?),
                total_episodes = (SELECT COUNT(*) FROM episodes WHERE series_id = ?)
                WHERE id = ?";
        return $this->db->query($sql, [$seriesId, $seriesId, $seriesId]);
    }
    
    // ==================== USER FAVORITES ====================
    
    /**
     * Get user favorites
     */
    public function getUserFavorites($userId, $limit = 20) {
        $sql = "SELECT s.* FROM series s 
                INNER JOIN series_favorites sf ON s.id = sf.series_id 
                WHERE sf.user_id = ? 
                ORDER BY sf.added_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
    
    /**
     * Check if series is in favorites
     */
    public function isFavorite($userId, $seriesId) {
        $sql = "SELECT id FROM series_favorites WHERE user_id = ? AND series_id = ?";
        return $this->db->single($sql, [$userId, $seriesId]) !== false;
    }
    
    /**
     * Add to favorites
     */
    public function addToFavorites($userId, $seriesId) {
        $sql = "INSERT INTO series_favorites (user_id, series_id) VALUES (?, ?)";
        if ($this->db->query($sql, [$userId, $seriesId])) {
            return ['success' => true, 'message' => 'Added to favorites'];
        }
        return ['success' => false, 'message' => 'Failed to add to favorites'];
    }
    
    /**
     * Remove from favorites
     */
    public function removeFromFavorites($userId, $seriesId) {
        $sql = "DELETE FROM series_favorites WHERE user_id = ? AND series_id = ?";
        if ($this->db->query($sql, [$userId, $seriesId])) {
            return ['success' => true, 'message' => 'Removed from favorites'];
        }
        return ['success' => false, 'message' => 'Failed to remove from favorites'];
    }
    
    // ==================== WATCH PROGRESS ====================
    
    /**
     * Get user watch history for series
     */
    public function getUserWatchHistory($userId, $seriesId = null) {
        if ($seriesId) {
            $sql = "SELECT e.*, ewh.progress, ewh.completed, ewh.last_watched 
                    FROM episodes e 
                    INNER JOIN episode_watch_history ewh ON e.id = ewh.episode_id 
                    WHERE ewh.user_id = ? AND ewh.series_id = ? 
                    ORDER BY ewh.last_watched DESC";
            return $this->db->fetchAll($sql, [$userId, $seriesId]);
        } else {
            $sql = "SELECT DISTINCT s.*, MAX(ewh.last_watched) as last_watched 
                    FROM series s 
                    INNER JOIN episode_watch_history ewh ON s.id = ewh.series_id 
                    WHERE ewh.user_id = ? 
                    GROUP BY s.id 
                    ORDER BY last_watched DESC 
                    LIMIT 20";
            return $this->db->fetchAll($sql, [$userId]);
        }
    }
    
    /**
     * Update episode watch progress
     */
    public function updateEpisodeProgress($userId, $episodeId, $progress, $completed = false) {
        $episode = $this->getEpisodeById($episodeId);
        if (!$episode) return false;
        
        $sql = "INSERT INTO episode_watch_history (user_id, series_id, season_id, episode_id, progress, completed) 
                VALUES (?, ?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE progress = ?, completed = ?, last_watched = CURRENT_TIMESTAMP";
        
        return $this->db->query($sql, [
            $userId, $episode['series_id'], $episode['season_id'], $episodeId, $progress, $completed ? 1 : 0,
            $progress, $completed ? 1 : 0
        ]);
    }
    
    /**
     * Get episode watch progress
     */
    public function getEpisodeProgress($userId, $episodeId) {
        $sql = "SELECT progress, completed FROM episode_watch_history WHERE user_id = ? AND episode_id = ?";
        $result = $this->db->single($sql, [$userId, $episodeId]);
        return $result ? $result : ['progress' => 0, 'completed' => 0];
    }
    
    /**
     * Get continue watching episode for series
     */
    public function getContinueWatchingEpisode($userId, $seriesId) {
        // Get last watched incomplete episode
        $sql = "SELECT e.* FROM episodes e 
                INNER JOIN episode_watch_history ewh ON e.id = ewh.episode_id 
                WHERE ewh.user_id = ? AND ewh.series_id = ? AND ewh.completed = 0 
                ORDER BY ewh.last_watched DESC LIMIT 1";
        
        $episode = $this->db->single($sql, [$userId, $seriesId]);
        
        if ($episode) return $episode;
        
        // If all watched, return first episode
        $seasons = $this->getSeasons($seriesId);
        if (!empty($seasons)) {
            $episodes = $this->getEpisodes($seasons[0]['id']);
            return $episodes[0] ?? null;
        }
        
        return null;
    }
    
    /**
     * Get continue watching series (series with incomplete episodes)
     */
    public function getContinueWatching($userId, $limit = 20) {
        $sql = "SELECT DISTINCT s.*, MAX(ewh.last_watched) as last_watched FROM series s 
                INNER JOIN episode_watch_history ewh ON s.id = ewh.series_id 
                WHERE ewh.user_id = ? AND ewh.completed = 0 AND ewh.progress > 0
                GROUP BY s.id
                ORDER BY last_watched DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
    
    /**
     * Get recently added series
     */
    public function getRecentlyAdded($days = 30, $limit = 20) {
        $sql = "SELECT * FROM series 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                ORDER BY created_at DESC 
                LIMIT ?";
        return $this->db->fetchAll($sql, [$days, $limit]);
    }
    
    /**
     * Get translated series (series with VJ)
     */
    public function getTranslatedSeries($limit = 24, $offset = 0, $sortBy = 'newest', $vj = null) {
        $params = [];
        $sql = "SELECT * FROM series WHERE vj IS NOT NULL AND vj != ''";
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $sql .= " ORDER BY " . $this->getOrderByClause($sortBy) . " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Count translated series with optional VJ filter
     */
    public function countTranslatedSeries($vj = null) {
        $sql = "SELECT COUNT(*) as count FROM series WHERE vj IS NOT NULL AND vj != ''";
        $params = [];
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $result = $this->db->single($sql, $params);
        return $result ? $result['count'] : 0;
    }

    /**
     * Count all series with optional VJ filter
     */
    public function countAllSeries($vj = null) {
        $sql = "SELECT COUNT(*) as count FROM series";
        $params = [];
        
        if ($vj) {
            $sql .= " WHERE vj = ?";
            $params[] = $vj;
        }
        
        $result = $this->db->single($sql, $params);
        return $result ? $result['count'] : 0;
    }
    
}
?>

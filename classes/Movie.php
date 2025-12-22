<?php
/**
 * Movie Class
 * Handles movie operations and queries
 */

class Movie {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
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
     * Get all movies with optional filters
     */
    public function getAllMovies($limit = 20, $offset = 0, $genre = null, $search = null, $vj = null, $sortBy = 'newest') {
        $params = [];
        $sql = "SELECT * FROM movies WHERE 1=1";
        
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
     * Get all unique VJs from movies
     */
    public function getAllVJs() {
        $sql = "SELECT DISTINCT vj FROM movies WHERE vj IS NOT NULL AND vj != '' ORDER BY vj ASC";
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
     * Get movie by ID
     */
    public function getMovieById($id) {
        $sql = "SELECT * FROM movies WHERE id = ?";
        return $this->db->single($sql, [$id]);
    }
    
    /**
     * Get featured movies
     */
    public function getFeaturedMovies($limit = 5) {
        $sql = "SELECT * FROM movies WHERE is_featured = 1 ORDER BY RAND() LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }
    

    

    
    /**
     * Get all unique genres from movies
     */
    public function getAllGenres() {
        $sql = "SELECT DISTINCT genre FROM movies WHERE genre IS NOT NULL AND genre != ''";
        $results = $this->db->fetchAll($sql);
        
        $genres = [];
        foreach ($results as $row) {
            // Split comma-separated genres
            $genreList = array_map('trim', explode(',', $row['genre']));
            foreach ($genreList as $genre) {
                if (!empty($genre) && !in_array($genre, $genres)) {
                    $genres[] = $genre;
                }
            }
        }
        
        // Sort alphabetically
        sort($genres);
        return $genres;
    }

    
    /**
     * Search movies by title, genre, description, or VJ with relevance ranking
     */
    public function searchMovies($query, $limit = 20) {
        $searchTerm = '%' . $query . '%';
        
        $sql = "SELECT id, title, thumbnail, release_year, rating, genre, duration, description, vj
                FROM movies 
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
     * Increment movie views
     */
    public function incrementViews($movieId) {
        $sql = "UPDATE movies SET views = views + 1 WHERE id = ?";
        return $this->db->query($sql, [$movieId]);
    }
    
    /**
     * Add movie (admin)
     */
    public function addMovie($data) {
        $sql = "INSERT INTO movies (title, description, duration, release_year, genre, vj, rating, thumbnail, video_url, trailer_url, is_featured) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['title'],
            $data['description'] ?? '',
            $data['duration'] ?? 0,
            $data['release_year'] ?? date('Y'),
            $data['genre'] ?? '',
            $data['vj'] ?? null,
            $data['rating'] ?? 0.0,
            $data['thumbnail'] ?? '',
            $data['video_url'],
            $data['trailer_url'] ?? '',
            $data['is_featured'] ?? 0
        ];
        
        if ($this->db->query($sql, $params)) {
            $movieId = $this->db->lastInsertId();
            
            return ['success' => true, 'message' => 'Movie added successfully', 'movie_id' => $movieId];
        } else {
            return ['success' => false, 'message' => 'Failed to add movie'];
        }
    }
    
    /**
     * Update movie (admin)
     */
    public function updateMovie($id, $data) {
        $fields = [];
        $params = [];
        
        $allowedFields = ['title', 'description', 'duration', 'release_year', 'genre', 'vj', 'rating', 'thumbnail', 'video_url', 'trailer_url', 'is_featured'];
        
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
        $sql = "UPDATE movies SET " . implode(', ', $fields) . " WHERE id = ?";
        
        if ($this->db->query($sql, $params)) {
            return ['success' => true, 'message' => 'Movie updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to update movie'];
        }
    }
    
    /**
     * Delete movie (admin)
     */
    public function deleteMovie($id) {
        $sql = "DELETE FROM movies WHERE id = ?";
        if ($this->db->query($sql, [$id])) {
            return ['success' => true, 'message' => 'Movie deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete movie'];
        }
    }
    
    /**
     * Get user favorites
     */
    public function getUserFavorites($userId, $limit = 20) {
        $sql = "SELECT m.* FROM movies m 
                INNER JOIN favorites f ON m.id = f.movie_id 
                WHERE f.user_id = ? 
                ORDER BY f.added_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
    
    /**
     * Check if movie is in user favorites
     */
    public function isFavorite($userId, $movieId) {
        $sql = "SELECT id FROM favorites WHERE user_id = ? AND movie_id = ?";
        return $this->db->single($sql, [$userId, $movieId]) !== false;
    }
    
    /**
     * Add to favorites
     */
    public function addToFavorites($userId, $movieId) {
        $sql = "INSERT INTO favorites (user_id, movie_id) VALUES (?, ?)";
        if ($this->db->query($sql, [$userId, $movieId])) {
            return ['success' => true, 'message' => 'Added to favorites'];
        } else {
            return ['success' => false, 'message' => 'Failed to add to favorites'];
        }
    }
    
    /**
     * Remove from favorites
     */
    public function removeFromFavorites($userId, $movieId) {
        $sql = "DELETE FROM favorites WHERE user_id = ? AND movie_id = ?";
        if ($this->db->query($sql, [$userId, $movieId])) {
            return ['success' => true, 'message' => 'Removed from favorites'];
        } else {
            return ['success' => false, 'message' => 'Failed to remove from favorites'];
        }
    }
    
    /**
     * Get user watch history
     */
    public function getUserWatchHistory($userId, $limit = 20) {
        $sql = "SELECT m.*, w.progress, w.last_watched FROM movies m 
                INNER JOIN watch_history w ON m.id = w.movie_id 
                WHERE w.user_id = ? 
                ORDER BY w.last_watched DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
    
    /**
     * Update watch progress
     */
    public function updateWatchProgress($userId, $movieId, $progress) {
        $sql = "INSERT INTO watch_history (user_id, movie_id, progress) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE progress = ?, last_watched = CURRENT_TIMESTAMP";
        return $this->db->query($sql, [$userId, $movieId, $progress, $progress]);
    }
    
    /**
     * Get watch progress
     */
    public function getWatchProgress($userId, $movieId) {
        $sql = "SELECT progress FROM watch_history WHERE user_id = ? AND movie_id = ?";
        $result = $this->db->single($sql, [$userId, $movieId]);
        return $result ? $result['progress'] : 0;
    }
    
    /**
     * Get recently added movies
     */
    public function getRecentlyAdded($days = 30, $limit = 20) {
        $sql = "SELECT * FROM movies 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                ORDER BY created_at DESC 
                LIMIT ?";
        return $this->db->fetchAll($sql, [$days, $limit]);
    }
    
    /**
     * Get continue watching movies (movies with progress but not finished)
     */
    public function getContinueWatching($userId, $limit = 20) {
        $sql = "SELECT m.*, w.progress, w.last_watched FROM movies m 
                INNER JOIN watch_history w ON m.id = w.movie_id 
                WHERE w.user_id = ? AND w.progress > 0 AND w.progress < 95
                ORDER BY w.last_watched DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Get translated movies (movies with VJ)
     */
    public function getTranslatedMovies($limit = 24, $offset = 0, $sortBy = 'newest', $vj = null) {
        $params = [];
        $sql = "SELECT * FROM movies WHERE vj IS NOT NULL AND vj != ''";
        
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
     * Count translated movies with optional VJ filter
     */
    public function countTranslatedMovies($vj = null) {
        $sql = "SELECT COUNT(*) as count FROM movies WHERE vj IS NOT NULL AND vj != ''";
        $params = [];
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $result = $this->db->single($sql, $params);
        return $result ? $result['count'] : 0;
    }

    /**
     * Get trending movies (most viewed)
     */
    public function getTrendingMovies($limit = 10, $offset = 0, $sortBy = 'views', $vj = null) {
        $params = [];
        $sql = "SELECT * FROM movies WHERE 1=1";
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $orderBy = ($sortBy === 'views') ? "views DESC" : $this->getOrderByClause($sortBy);
        
        $sql .= " ORDER BY $orderBy LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Count all movies with optional VJ filter
     */
    public function countAllMovies($vj = null) {
        $sql = "SELECT COUNT(*) as count FROM movies";
        $params = [];
        
        if ($vj) {
            $sql .= " WHERE vj = ?";
            $params[] = $vj;
        }
        
        $result = $this->db->single($sql, $params);
        return $result ? $result['count'] : 0;
    }
    
    /**
     * Get movies by genre
     */
    public function getMoviesByGenre($genre, $limit = 24, $offset = 0, $sortBy = 'newest', $vj = null) {
        $params = ['%' . $genre . '%'];
        $sql = "SELECT * FROM movies WHERE genre LIKE ?";
        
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
     * Count movies by genre with optional VJ filter
     */
    public function countMoviesByGenre($genre, $vj = null) {
        $params = ['%' . $genre . '%'];
        $sql = "SELECT COUNT(*) as count FROM movies WHERE genre LIKE ?";
        
        if ($vj) {
            $sql .= " AND vj = ?";
            $params[] = $vj;
        }
        
        $result = $this->db->single($sql, $params);
        return $result ? $result['count'] : 0;
    }
}
?>

<?php
/**
 * TMDB API Helper Class
 * The Movie Database API integration for auto-filling movie details
 */

class TMDB {
    private $apiKey;
    private $baseUrl = 'https://api.themoviedb.org/3';
    private $imageBaseUrl = 'https://image.tmdb.org/t/p';
    
    public function __construct() {
        // Get API key from config
        $this->apiKey = defined('TMDB_API_KEY') ? TMDB_API_KEY : '';
    }
    
    /**
     * Search for movies by title
     */
    public function searchMovies($query, $page = 1) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/search/movie?' . http_build_query([
            'api_key' => $this->apiKey,
            'query' => $query,
            'page' => $page,
            'language' => 'en-US'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            return [
                'success' => true,
                'results' => $response['results'] ?? [],
                'total_results' => $response['total_results'] ?? 0
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to search movies'];
    }
    
    /**
     * Get movie details by TMDB ID
     */
    public function getMovieDetails($tmdbId) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/movie/' . $tmdbId . '?' . http_build_query([
            'api_key' => $this->apiKey,
            'language' => 'en-US',
            'append_to_response' => 'videos,credits'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            // Format the data for our database
            $genres = array_map(function($g) { return $g['name']; }, $response['genres'] ?? []);
            
            // Get trailer URL if available
            $trailerUrl = '';
            if (isset($response['videos']['results'])) {
                foreach ($response['videos']['results'] as $video) {
                    if ($video['type'] === 'Trailer' && $video['site'] === 'YouTube') {
                        $trailerUrl = 'https://www.youtube.com/watch?v=' . $video['key'];
                        break;
                    }
                }
            }
            
            return [
                'success' => true,
                'data' => [
                    'title' => $response['title'] ?? '',
                    'description' => $response['overview'] ?? '',
                    'release_year' => isset($response['release_date']) ? substr($response['release_date'], 0, 4) : date('Y'),
                    'duration' => $response['runtime'] ?? 0,
                    'genre' => implode(', ', $genres),
                    'rating' => isset($response['vote_average']) ? round($response['vote_average'], 1) : 0,
                    'thumbnail' => $this->getPosterUrl($response['poster_path'] ?? '', 'w780'),
                    'backdrop' => $this->getPosterUrl($response['backdrop_path'] ?? '', 'original'),
                    'trailer_url' => $trailerUrl,
                    'tmdb_id' => $response['id']
                ]
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to get movie details'];
    }
    
    /**
     * Get full poster URL
     */
    public function getPosterUrl($path, $size = 'w500') {
        if (empty($path)) {
            return '';
        }
        return $this->imageBaseUrl . '/' . $size . $path;
    }
    
    /**
     * Download image from TMDB and save locally
     */
    public function downloadImage($imageUrl, $savePath) {
        if (empty($imageUrl)) {
            return false;
        }
        
        $imageData = file_get_contents($imageUrl);
        if ($imageData === false) {
            return false;
        }
        
        // Create directory if it doesn't exist
        $dir = dirname($savePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        return file_put_contents($savePath, $imageData) !== false;
    }
    
    /**
     * Make HTTP request to TMDB API
     */
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            return json_decode($response, true);
        }
        
        return false;
    }
    
    /**
     * Get popular movies
     */
    public function getPopularMovies($page = 1) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/movie/popular?' . http_build_query([
            'api_key' => $this->apiKey,
            'page' => $page,
            'language' => 'en-US'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            return [
                'success' => true,
                'results' => $response['results'] ?? []
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to get popular movies'];
    }
    
    // ==================== TV SHOW METHODS ====================
    
    /**
     * Search for TV shows by title
     */
    public function searchTVShows($query, $page = 1) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/search/tv?' . http_build_query([
            'api_key' => $this->apiKey,
            'query' => $query,
            'page' => $page,
            'language' => 'en-US'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            return [
                'success' => true,
                'results' => $response['results'] ?? [],
                'total_results' => $response['total_results'] ?? 0
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to search TV shows'];
    }
    
    /**
     * Get TV show details by TMDB ID
     */
    public function getTVShowDetails($tmdbId) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/tv/' . $tmdbId . '?' . http_build_query([
            'api_key' => $this->apiKey,
            'language' => 'en-US'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            $genres = array_map(function($g) { return $g['name']; }, $response['genres'] ?? []);
            
            return [
                'success' => true,
                'data' => [
                    'title' => $response['name'] ?? '',
                    'description' => $response['overview'] ?? '',
                    'release_year' => isset($response['first_air_date']) ? substr($response['first_air_date'], 0, 4) : date('Y'),
                    'genre' => implode(', ', $genres),
                    'rating' => isset($response['vote_average']) ? round($response['vote_average'], 1) : 0,
                    'poster' => $this->getPosterUrl($response['poster_path'] ?? '', 'w780'),
                    'backdrop' => $this->getPosterUrl($response['backdrop_path'] ?? '', 'original'),
                    'status' => $response['status'] ?? 'Ongoing',
                    'total_seasons' => $response['number_of_seasons'] ?? 0,
                    'total_episodes' => $response['number_of_episodes'] ?? 0,
                    'tmdb_id' => $response['id']
                ]
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to get TV show details'];
    }
    
    /**
     * Get season details
     */
    public function getSeasonDetails($tmdbId, $seasonNumber) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/tv/' . $tmdbId . '/season/' . $seasonNumber . '?' . http_build_query([
            'api_key' => $this->apiKey,
            'language' => 'en-US'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            $episodes = [];
            foreach ($response['episodes'] ?? [] as $ep) {
                $episodes[] = [
                    'episode_number' => $ep['episode_number'],
                    'title' => $ep['name'] ?? '',
                    'description' => $ep['overview'] ?? '',
                    'air_date' => $ep['air_date'] ?? null,
                    'duration' => $ep['runtime'] ?? 0,
                    'thumbnail' => $this->getPosterUrl($ep['still_path'] ?? '', 'w500')
                ];
            }
            
            return [
                'success' => true,
                'data' => [
                    'season_number' => $response['season_number'],
                    'title' => $response['name'] ?? '',
                    'description' => $response['overview'] ?? '',
                    'episode_count' => count($episodes),
                    'air_date' => $response['air_date'] ?? null,
                    'poster' => $this->getPosterUrl($response['poster_path'] ?? '', 'w780'),
                    'episodes' => $episodes
                ]
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to get season details'];
    }
    
    /**
     * Get popular TV shows
     */
    public function getPopularTVShows($page = 1) {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'TMDB API key not configured'];
        }
        
        $url = $this->baseUrl . '/tv/popular?' . http_build_query([
            'api_key' => $this->apiKey,
            'page' => $page,
            'language' => 'en-US'
        ]);
        
        $response = $this->makeRequest($url);
        
        if ($response) {
            return [
                'success' => true,
                'results' => $response['results'] ?? []
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to get popular TV shows'];
    }
}
?>

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';


class SubtitleGenerator {
    private $db;
    private $apiKey;
    private $baseUrl = 'https://api.opensubtitles.com/api/v1';
    
    public function __construct() {
        $this->db = new Database();
        $this->apiKey = defined('OPENSUBTITLES_API_KEY') ? OPENSUBTITLES_API_KEY : '';
    }
    
    /**
     * Search and download subtitles for a media item
     * Note: "generate" is now effectively "find & download"
     */
    public function generate($mediaId, $mediaType, $inputPath = null, $language = 'en') {
        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'OpenSubtitles API key not configured'];
        }
        
        // 1. Get media details from DB to find the title
        $title = '';
        $year = '';
        
        if ($mediaType === 'movie') {
            $media = $this->db->single("SELECT title, release_year FROM movies WHERE id = ?", [$mediaId]);
            $title = $media['title'] ?? '';
            $year = $media['release_year'] ?? '';
        } else {
            $media = $this->db->single(
                "SELECT e.title as ep_title, s.title as series_title, se.season_number, e.episode_number 
                 FROM episodes e 
                 JOIN series s ON e.series_id = s.id 
                 JOIN seasons se ON e.season_id = se.id
                 WHERE e.id = ?", 
                [$mediaId]
            );
            // Construct search query for series: "Series Name S01E01"
            if ($media) {
                $title = $media['series_title'];
                // For better matching, series search usually needs season/episode structure
                // But the simple search might just take the query string
                $queryStr = $media['series_title'] . sprintf(" S%02dE%02d", $media['season_number'], $media['episode_number']);
            }
        }
        
        if (empty($title)) {
            return ['success' => false, 'message' => 'Media not found'];
        }
        
        // 2. Check DB for existing completed subtitle
        $existing = $this->db->single(
            "SELECT * FROM subtitles WHERE media_id = ? AND media_type = ? AND language = ?", 
            [$mediaId, $mediaType, $language]
        );
        
        if ($existing && $existing['status'] === 'completed' && file_exists(__DIR__ . '/../' . $existing['file_path'])) {
            return ['success' => true, 'message' => 'Subtitles already exist', 'file_path' => $existing['file_path']];
        }
        
        // 3. Search OpenSubtitles
        // Use query string logic
        $searchQuery = ($mediaType === 'movie') ? $title : $queryStr;
        
        $searchResults = $this->searchSubtitles($searchQuery, $language);
        
        if (empty($searchResults)) {
            $this->updateStatus($mediaId, $mediaType, $language, 'failed');
            return ['success' => false, 'message' => 'No subtitles found for: ' . $searchQuery];
        }
        
        // 4. Download the first/best match
        // OpenSubtitles V1 API requires a separate download call to get the link
        $fileId = $searchResults[0]['attributes']['files'][0]['file_id'];
        $downloadData = $this->downloadSubtitle($fileId);
        
        if (!$downloadData || empty($downloadData['link'])) {
            return ['success' => false, 'message' => 'Failed to get download link'];
        }
        
        // 5. Save and Convert (if needed) to VTT
        // The link usually gives an SRT file.
        $srtContent = file_get_contents($downloadData['link']);
        if (!$srtContent) {
            return ['success' => false, 'message' => 'Failed to download subtitle content'];
        }
        
        // Convert SRT to VTT (Simple regex replace for timestamps)
        $vttContent = $this->srtToVtt($srtContent);
        
        $fileName = 'sub_' . $mediaType . '_' . $mediaId . '_' . $language . '.vtt';
        $subDir = __DIR__ . '/../assets/subtitles/';
        if (!is_dir($subDir)) mkdir($subDir, 0755, true);
        
        $finalPath = $subDir . $fileName;
        file_put_contents($finalPath, $vttContent);
        
        // 6. Update DB
        $dbPath = 'assets/subtitles/' . $fileName;
        
        if ($existing) {
            $this->db->query(
                "UPDATE subtitles SET file_path = ?, status = 'completed' WHERE id = ?",
                [$dbPath, $existing['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO subtitles (media_id, media_type, language, file_path, status) VALUES (?, ?, ?, ?, 'completed')",
                [$mediaId, $mediaType, $language, $dbPath]
            );
        }
        
        return ['success' => true, 'message' => 'Subtitles downloaded successfully', 'file_path' => $dbPath];
    }
    
    private function searchSubtitles($query, $language) {
        $url = $this->baseUrl . '/subtitles?query=' . urlencode($query) . '&languages=' . $language;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Api-Key: ' . $this->apiKey,
            'Content-Type: application/json',
            'User-Agent: Vubo Streaming v1.0' // Required by OpenSubtitles
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            return $data['data'] ?? [];
        }
        
        error_log("OpenSubtitles Search Error ($httpCode): " . $response);
        return [];
    }
    
    private function downloadSubtitle($fileId) {
        $url = $this->baseUrl . '/download';
        
        $postData = json_encode(['file_id' => $fileId]);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Api-Key: ' . $this->apiKey,
            'Content-Type: application/json',
            'User-Agent: Vubo Streaming v1.0'
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    private function updateStatus($mediaId, $mediaType, $language, $status) {
        // Check if exists first to avoid error
        $existing = $this->db->single(
            "SELECT id FROM subtitles WHERE media_id = ? AND media_type = ? AND language = ?", 
            [$mediaId, $mediaType, $language]
        );
        
        if ($existing) {
            $this->db->query("UPDATE subtitles SET status = ? WHERE id = ?", [$status, $existing['id']]);
        } else {
             $this->db->query(
                "INSERT INTO subtitles (media_id, media_type, language, file_path, status) VALUES (?, ?, ?, '', ?)",
                [$mediaId, $mediaType, $language, $status]
            );
        }
    }
    
    private function srtToVtt($srt) {
        // Normalize line endings
        $srt = str_replace(["\r\n", "\r"], "\n", $srt);
        
        // Remove bold/italic tags if they are unsupported or causing issues (optional, modern browsers handle simple tags)
        
        // Convert timestamp format: 00:00:00,000 --> 00:00:00.000
        $vtt = preg_replace('/(\d{2}:\d{2}:\d{2}),(\d{3})/', '$1.$2', $srt);
        
        // Add WEBVTT header
        return "WEBVTT\n\n" . $vtt;
    }
}
?>

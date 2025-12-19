<?php
/**
 * Search API Endpoint
 * Searches across movies and series
 */
require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/Movie.php';
require_once '../classes/Series.php';

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');

if (empty($query) || strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$movieClass = new Movie();
$seriesClass = new Series();

// Search movies (limit to 5)
$moviesResult = $movieClass->searchMovies($query, 5);
$seriesResult = $seriesClass->searchSeries($query, 5);

$combinedResults = [];

if (is_array($moviesResult)) {
    foreach ($moviesResult as $m) {
        $combinedResults[] = [
            'id' => $m['id'],
            'title' => $m['title'],
            'thumbnail' => $m['thumbnail'],
            'year' => $m['release_year'],
            'rating' => $m['rating'],
            'vj' => $m['vj'] ?? null,
            'type' => 'movie'
        ];
    }
}

if (is_array($seriesResult)) {
    foreach ($seriesResult as $s) {
        $combinedResults[] = [
            'id' => $s['id'],
            'title' => $s['title'],
            'thumbnail' => $s['thumbnail'] ?? $s['poster'] ?? null, // Series uses 'poster' field
            'year' => $s['release_year'],
            'rating' => $s['rating'],
            'vj' => $s['vj'] ?? null,
            'type' => 'series'
        ];
    }
}

// Slice to max 10 results total
$finalResults = array_slice($combinedResults, 0, 10);

echo json_encode($finalResults);
?>

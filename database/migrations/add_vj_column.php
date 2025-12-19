<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';

$db = new Database();

echo "Adding 'vj' column to movies and series tables...\n";

// Add to movies
try {
    $db->query("ALTER TABLE movies ADD COLUMN vj VARCHAR(100) DEFAULT NULL AFTER genre");
    echo "✓ Added 'vj' column to 'movies' table.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "- 'vj' column already exists in 'movies' table.\n";
    } else {
        echo "✗ Error updating 'movies' table: " . $e->getMessage() . "\n";
    }
}

// Add to series
try {
    $db->query("ALTER TABLE series ADD COLUMN vj VARCHAR(100) DEFAULT NULL AFTER genre");
    echo "✓ Added 'vj' column to 'series' table.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "- 'vj' column already exists in 'series' table.\n";
    } else {
        echo "✗ Error updating 'series' table: " . $e->getMessage() . "\n";
    }
}

echo "Migration completed.\n";

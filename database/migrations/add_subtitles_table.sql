CREATE TABLE IF NOT EXISTS subtitles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    media_id INT NOT NULL,
    media_type ENUM('movie', 'episode') NOT NULL,
    language VARCHAR(10) DEFAULT 'en',
    file_path VARCHAR(255) NOT NULL,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (media_id, media_type)
);

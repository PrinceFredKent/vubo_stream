-- TV Series Database Schema
-- Add TV series, seasons, and episodes support

USE vubo_streaming;

-- Series table
CREATE TABLE IF NOT EXISTS series (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    release_year INT,
    genre VARCHAR(100),
    rating DECIMAL(3,1) DEFAULT 0.0,
    poster VARCHAR(255),
    backdrop VARCHAR(255),
    status VARCHAR(50) DEFAULT 'Ongoing' COMMENT 'Ongoing, Ended, Cancelled',
    total_seasons INT DEFAULT 0,
    total_episodes INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    tmdb_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_genre (genre),
    INDEX idx_featured (is_featured),
    INDEX idx_rating (rating),
    INDEX idx_tmdb (tmdb_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seasons table
CREATE TABLE IF NOT EXISTS seasons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    series_id INT NOT NULL,
    season_number INT NOT NULL,
    title VARCHAR(255),
    description TEXT,
    episode_count INT DEFAULT 0,
    poster VARCHAR(255),
    air_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (series_id) REFERENCES series(id) ON DELETE CASCADE,
    UNIQUE KEY unique_season (series_id, season_number),
    INDEX idx_series (series_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Episodes table
CREATE TABLE IF NOT EXISTS episodes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    series_id INT NOT NULL,
    season_id INT NOT NULL,
    episode_number INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    duration INT COMMENT 'Duration in minutes',
    video_url VARCHAR(255) NOT NULL,
    thumbnail VARCHAR(255),
    air_date DATE,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (series_id) REFERENCES series(id) ON DELETE CASCADE,
    FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE,
    UNIQUE KEY unique_episode (season_id, episode_number),
    INDEX idx_series (series_id),
    INDEX idx_season (season_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Series favorites table
CREATE TABLE IF NOT EXISTS series_favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    series_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (series_id) REFERENCES series(id) ON DELETE CASCADE,
    UNIQUE KEY unique_series_favorite (user_id, series_id),
    INDEX idx_user_series_favorites (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Episode watch history table
CREATE TABLE IF NOT EXISTS episode_watch_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    series_id INT NOT NULL,
    season_id INT NOT NULL,
    episode_id INT NOT NULL,
    progress INT DEFAULT 0 COMMENT 'Watch progress in seconds',
    completed TINYINT(1) DEFAULT 0,
    last_watched TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (series_id) REFERENCES series(id) ON DELETE CASCADE,
    FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE,
    FOREIGN KEY (episode_id) REFERENCES episodes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_episode_watch (user_id, episode_id),
    INDEX idx_user_episode_history (user_id),
    INDEX idx_series_history (series_id),
    INDEX idx_last_watched (last_watched)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample series data
INSERT INTO series (title, description, release_year, genre, rating, poster, backdrop, status, total_seasons, total_episodes, is_featured, tmdb_id) VALUES
('Breaking Bad', 'A high school chemistry teacher turned methamphetamine manufacturer partners with a former student to secure his family\'s future.', 2008, 'Crime, Drama, Thriller', 9.5, 'assets/images/series/breaking-bad-poster.jpg', 'assets/images/series/breaking-bad-backdrop.jpg', 'Ended', 5, 62, 1, 1396),

('Stranger Things', 'When a young boy disappears, his mother, a police chief and his friends must confront terrifying supernatural forces in order to get him back.', 2016, 'Drama, Fantasy, Horror', 8.7, 'assets/images/series/stranger-things-poster.jpg', 'assets/images/series/stranger-things-backdrop.jpg', 'Ongoing', 4, 34, 1, 66732),

('The Last of Us', 'After a global pandemic destroys civilization, a hardened survivor takes charge of a 14-year-old girl who may be humanity\'s last hope.', 2023, 'Action, Adventure, Drama', 8.8, 'assets/images/series/last-of-us-poster.jpg', 'assets/images/series/last-of-us-backdrop.jpg', 'Ongoing', 1, 9, 1, 100088);

-- Insert sample seasons for Breaking Bad
INSERT INTO seasons (series_id, season_number, title, episode_count, air_date) VALUES
(1, 1, 'Season 1', 7, '2008-01-20'),
(1, 2, 'Season 2', 13, '2009-03-08'),
(1, 3, 'Season 3', 13, '2010-03-21'),
(1, 4, 'Season 4', 13, '2011-07-17'),
(1, 5, 'Season 5', 16, '2012-07-15');

-- Insert sample episodes for Breaking Bad Season 1
INSERT INTO episodes (series_id, season_id, episode_number, title, description, duration, video_url, thumbnail, air_date) VALUES
(1, 1, 1, 'Pilot', 'Diagnosed with terminal lung cancer, chemistry teacher Walter White teams up with former student Jesse Pinkman to cook and sell crystal meth.', 58, 'assets/videos/series/breaking-bad/s01e01.mp4', 'assets/images/series/breaking-bad/s01e01.jpg', '2008-01-20'),
(1, 1, 2, 'Cat\'s in the Bag...', 'Walt and Jesse attempt to dispose of the two corpses, while Skyler grows suspicious of Walt\'s activities.', 48, 'assets/videos/series/breaking-bad/s01e02.mp4', 'assets/images/series/breaking-bad/s01e02.jpg', '2008-01-27'),
(1, 1, 3, '...And the Bag\'s in the River', 'Walt and Jesse clean up after the bathtub incident before Walt decides what to do with their prisoner Krazy-8.', 48, 'assets/videos/series/breaking-bad/s01e03.mp4', 'assets/images/series/breaking-bad/s01e03.jpg', '2008-02-10');

-- Update series total counts
UPDATE series SET 
    total_seasons = (SELECT COUNT(*) FROM seasons WHERE seasons.series_id = series.id),
    total_episodes = (SELECT COUNT(*) FROM episodes WHERE episodes.series_id = series.id);

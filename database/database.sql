-- Movie Streaming Platform Database Schema
-- Created: 2025-12-03

-- Create database
CREATE DATABASE IF NOT EXISTS vubo_streaming;
USE vubo_streaming;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    profile_image VARCHAR(255) DEFAULT 'default-avatar.png',
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Movies table
CREATE TABLE IF NOT EXISTS movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    duration INT COMMENT 'Duration in minutes',
    release_year INT,
    genre VARCHAR(100),
    rating DECIMAL(3,1) DEFAULT 0.0,
    thumbnail VARCHAR(255),
    video_url VARCHAR(255) NOT NULL,
    trailer_url VARCHAR(255),
    is_featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_genre (genre),
    INDEX idx_featured (is_featured),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Favorites/Watchlist table
CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    movie_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (user_id, movie_id),
    INDEX idx_user_favorites (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Watch history table
CREATE TABLE IF NOT EXISTS watch_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    movie_id INT NOT NULL,
    progress INT DEFAULT 0 COMMENT 'Watch progress in seconds',
    last_watched TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    UNIQUE KEY unique_watch (user_id, movie_id),
    INDEX idx_user_history (user_id),
    INDEX idx_last_watched (last_watched)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user
-- Password: admin123 (hashed with bcrypt)
INSERT INTO users (username, email, password, full_name, is_admin) VALUES
('admin', 'admin@vubo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 1);

-- Insert sample movies
INSERT INTO movies (title, description, duration, release_year, genre, rating, thumbnail, video_url, trailer_url, is_featured, views) VALUES
('The Matrix', 'A computer hacker learns from mysterious rebels about the true nature of his reality and his role in the war against its controllers.', 136, 1999, 'Action, Sci-Fi', 8.7, 'assets/images/movies/matrix.jpg', 'assets/videos/matrix.mp4', 'assets/videos/trailers/matrix-trailer.mp4', 1, 15420),

('Inception', 'A thief who steals corporate secrets through the use of dream-sharing technology is given the inverse task of planting an idea into the mind of a C.E.O.', 148, 2010, 'Action, Sci-Fi, Thriller', 8.8, 'assets/images/movies/inception.jpg', 'assets/videos/inception.mp4', 'assets/videos/trailers/inception-trailer.mp4', 1, 18950),

('The Dark Knight', 'When the menace known as the Joker wreaks havoc and chaos on the people of Gotham, Batman must accept one of the greatest psychological and physical tests.', 152, 2008, 'Action, Crime, Drama', 9.0, 'assets/images/movies/dark-knight.jpg', 'assets/videos/dark-knight.mp4', 'assets/videos/trailers/dark-knight-trailer.mp4', 0, 22100),

('Interstellar', 'A team of explorers travel through a wormhole in space in an attempt to ensure humanity\'s survival.', 169, 2014, 'Adventure, Drama, Sci-Fi', 8.6, 'assets/images/movies/interstellar.jpg', 'assets/videos/interstellar.mp4', 'assets/videos/trailers/interstellar-trailer.mp4', 0, 14200),

('Pulp Fiction', 'The lives of two mob hitmen, a boxer, a gangster and his wife intertwine in four tales of violence and redemption.', 154, 1994, 'Crime, Drama', 8.9, 'assets/images/movies/pulp-fiction.jpg', 'assets/videos/pulp-fiction.mp4', 'assets/videos/trailers/pulp-fiction-trailer.mp4', 0, 19800),

('The Shawshank Redemption', 'Two imprisoned men bond over a number of years, finding solace and eventual redemption through acts of common decency.', 142, 1994, 'Drama', 9.3, 'assets/images/movies/shawshank.jpg', 'assets/videos/shawshank.mp4', 'assets/videos/trailers/shawshank-trailer.mp4', 0, 25600),

('Forrest Gump', 'The presidencies of Kennedy and Johnson unfold through the perspective of an Alabama man with an IQ of 75.', 142, 1994, 'Drama, Romance', 8.8, 'assets/images/movies/forrest-gump.jpg', 'assets/videos/forrest-gump.mp4', 'assets/videos/trailers/forrest-gump-trailer.mp4', 0, 17300),

('The Godfather', 'The aging patriarch of an organized crime dynasty transfers control of his clandestine empire to his reluctant son.', 175, 1972, 'Crime, Drama', 9.2, 'assets/images/movies/godfather.jpg', 'assets/videos/godfather.mp4', 'assets/videos/trailers/godfather-trailer.mp4', 0, 21400),

('Avatar', 'A paraplegic Marine dispatched to the moon Pandora on a unique mission becomes torn between following his orders and protecting the world he feels is his home.', 162, 2009, 'Action, Adventure, Fantasy', 7.8, 'assets/images/movies/avatar.jpg', 'assets/videos/avatar.mp4', 'assets/videos/trailers/avatar-trailer.mp4', 0, 28900),

('Avengers: Endgame', 'After the devastating events of Infinity War, the Avengers assemble once more to reverse Thanos\' actions and restore balance to the universe.', 181, 2019, 'Action, Adventure, Sci-Fi', 8.4, 'assets/images/movies/endgame.jpg', 'assets/videos/endgame.mp4', 'assets/videos/trailers/endgame-trailer.mp4', 1, 32100);

-- Insert sample test user
-- Password: user123
INSERT INTO users (username, email, password, full_name) VALUES
('testuser', 'user@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Test User');

-- Insert sample favorites for test user
INSERT INTO favorites (user_id, movie_id) VALUES
(2, 1),
(2, 2),
(2, 6);

-- Insert sample watch history
INSERT INTO watch_history (user_id, movie_id, progress) VALUES
(2, 1, 3600),
(2, 2, 1200),
(2, 3, 5400);

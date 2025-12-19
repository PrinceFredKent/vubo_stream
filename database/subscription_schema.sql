-- Subscription System Schema
-- Created: 2025-12-05
-- Two-tier subscription model: Standard and Premium

USE vubo_streaming;

-- Subscriptions table (defines available plans)
CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL COMMENT 'Price in UGX',
    duration_days INT DEFAULT 30 COMMENT 'Subscription duration in days',
    features JSON COMMENT 'JSON array of features',
    max_devices INT DEFAULT 1 COMMENT 'Maximum number of devices',
    video_quality VARCHAR(20) DEFAULT 'HD' COMMENT 'HD, Full HD, 4K',
    downloads_allowed TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User subscriptions table (tracks user subscription status)
CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT NOT NULL,
    start_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_date TIMESTAMP NULL,
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    payment_method VARCHAR(50) DEFAULT 'pending',
    payment_reference VARCHAR(100),
    auto_renew TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE RESTRICT,
    INDEX idx_user_subscription (user_id, status),
    INDEX idx_end_date (end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add subscription_id to users table for quick lookup
ALTER TABLE users 
ADD COLUMN subscription_id INT NULL AFTER is_admin,
ADD COLUMN subscription_expires TIMESTAMP NULL AFTER subscription_id,
ADD FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL;

-- Insert subscription plans
INSERT INTO subscriptions (name, description, price, duration_days, features, max_devices, video_quality, downloads_allowed) VALUES
(
    'Standard',
    'Perfect for individuals who want quality streaming',
    30000.00,
    30,
    JSON_ARRAY(
        'Full HD (1080p) streaming',
        'Watch on 1 device',
        'Unlimited movies and series',
        'Ad-free experience',
        'Cancel anytime'
    ),
    1,
    'Full HD',
    0
),
(
    'Premium',
    'Best value for families and movie enthusiasts',
    50000.00,
    30,
    JSON_ARRAY(
        'Ultra HD (4K) streaming',
        'Watch on 4 devices simultaneously',
        'Unlimited movies and series',
        'Ad-free experience',
        'Download content for offline viewing',
        'Early access to new releases',
        'Cancel anytime'
    ),
    4,
    '4K',
    1
);

-- Create index for faster subscription lookups
CREATE INDEX idx_user_subscription_status ON users(subscription_id, subscription_expires);

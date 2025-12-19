-- Google OAuth Migration
-- Adds Google authentication columns to users table

USE vubo_streaming;

-- Add Google OAuth columns to users table
ALTER TABLE users 
ADD COLUMN google_id VARCHAR(255) NULL UNIQUE AFTER email,
ADD COLUMN oauth_provider ENUM('local', 'google') DEFAULT 'local' AFTER google_id,
ADD INDEX idx_google_id (google_id);

-- Update existing users to 'local' provider
UPDATE users SET oauth_provider = 'local' WHERE oauth_provider IS NULL;

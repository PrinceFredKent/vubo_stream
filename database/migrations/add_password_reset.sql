-- Password Reset Migration
-- Adds password reset columns to users table

USE vubo_streaming;

-- Add password reset columns
ALTER TABLE users 
ADD COLUMN reset_code VARCHAR(6) DEFAULT NULL AFTER verification_code_sent_at,
ADD COLUMN reset_code_expires DATETIME DEFAULT NULL AFTER reset_code,
ADD COLUMN reset_code_sent_at DATETIME DEFAULT NULL AFTER reset_code_expires;

-- Add indexes for performance
ALTER TABLE users ADD INDEX idx_reset_code (reset_code);

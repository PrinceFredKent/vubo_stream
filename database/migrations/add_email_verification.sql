-- Email Verification Migration
-- Adds email verification columns to users table

USE vubo_streaming;

-- Add verification columns to users table
ALTER TABLE users 
ADD COLUMN email_verified TINYINT(1) DEFAULT 0 AFTER email,
ADD COLUMN verification_code VARCHAR(6) DEFAULT NULL AFTER email_verified,
ADD COLUMN verification_code_expires DATETIME DEFAULT NULL AFTER verification_code,
ADD COLUMN verification_code_sent_at DATETIME DEFAULT NULL AFTER verification_code_expires;

-- Set existing users as verified to avoid disruption
UPDATE users SET email_verified = 1 WHERE email_verified = 0;

-- Add index for faster lookups
ALTER TABLE users ADD INDEX idx_email_verified (email_verified);
ALTER TABLE users ADD INDEX idx_verification_code (verification_code);

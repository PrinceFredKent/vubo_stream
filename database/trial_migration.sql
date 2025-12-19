-- Trial Watch System Migration
-- Adds trial_watches_remaining column to users table

USE vubo_streaming;

-- Add trial_watches_remaining column to users table
ALTER TABLE users 
ADD COLUMN trial_watches_remaining INT DEFAULT 3 
COMMENT 'Number of free content views remaining for trial users'
AFTER is_admin;

-- Give existing users 3 trials (retroactive)
UPDATE users 
SET trial_watches_remaining = 3 
WHERE trial_watches_remaining IS NULL;

-- Add index for performance
CREATE INDEX idx_trial_watches ON users(trial_watches_remaining);

-- Update Standard plan to limit to 1 device
-- Run this to change the Standard subscription from 2 devices to 1 device

USE vubo_streaming;

-- Update the Standard plan max_devices to 1
UPDATE subscriptions 
SET max_devices = 1,
    features = JSON_ARRAY(
        'Full HD (1080p) streaming',
        'Watch on 1 device',
        'Unlimited movies and series',
        'Ad-free experience',
        'Cancel anytime'
    )
WHERE name = 'Standard';

-- Verify the update
SELECT name, max_devices, features FROM subscriptions WHERE name = 'Standard';

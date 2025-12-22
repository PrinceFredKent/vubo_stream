/**
 * Watch Page Logic
 * Handles player initialization, progress tracking, and trial management
 */

document.addEventListener('DOMContentLoaded', function() {
    const playerContainer = document.getElementById('vuboPlayer');
    if (!playerContainer) return;

    const movieId = playerContainer.dataset.movieId;
    const userId = playerContainer.dataset.userId;
    const video = playerContainer.querySelector('video');

    // Initialize Video Player
    const player = new VideoPlayer('vuboPlayer');

    let trialUpdated = false;
    let lastProgressUpdate = 0;
    const UPDATE_INTERVAL = 10; // Update progress every 10 seconds

    video.addEventListener('play', function() {
        // Handle trial decrement on first play
        if (userId !== '0' && !trialUpdated) {
            decrementTrial();
        }
    });

    video.addEventListener('timeupdate', function() {
        const currentTime = Math.floor(video.currentTime);
        
        // Update progress in database
        if (userId !== '0' && currentTime > lastProgressUpdate + UPDATE_INTERVAL) {
            updateProgress(currentTime);
            lastProgressUpdate = currentTime;
        }
    });

    video.addEventListener('ended', function() {
        if (userId !== '0') {
            updateProgress(Math.floor(video.duration));
        }
    });

    /**
     * Update watch progress via API
     */
    async function updateProgress(seconds) {
        try {
            const percentage = (seconds / video.duration) * 100;
            const response = await fetch('api/progress.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    movie_id: movieId,
                    progress: Math.floor(percentage)
                })
            });
            const data = await response.json();
            console.log('Progress updated:', data);
        } catch (error) {
            console.error('Error updating progress:', error);
        }
    }

    /**
     * Decrement trial watch count via API
     */
    async function decrementTrial() {
        try {
            const response = await fetch('api/decrement_trial.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            const data = await response.json();
            if (data.success) {
                trialUpdated = true;
                console.log('Trial decremented:', data);
                if (data.trials_remaining !== undefined) {
                    // Show a toast or notification if available
                    if (typeof showToast === 'function') {
                        showToast(`Trial watch used. ${data.trials_remaining} remaining.`, 'info');
                    }
                }
            }
        } catch (error) {
            console.error('Error decrementing trial:', error);
        }
    }

    // Set initial position if possible (would need to fetch it first, but for now we start at 0)
    // In a full implementation, we'd fetch the progress and set video.currentTime
});

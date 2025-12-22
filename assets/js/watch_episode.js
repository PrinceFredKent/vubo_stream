/**
 * Episode Watch Page Logic
 * Handles player initialization, episode progress tracking, and trial management
 */

document.addEventListener('DOMContentLoaded', function () {
    const playerContainer = document.getElementById('vuboEpisodePlayer');
    if (!playerContainer) return;

    const seriesId = playerContainer.dataset.seriesId;
    const seasonNumber = playerContainer.dataset.season;
    const episodeNumber = playerContainer.dataset.episodeNumber;
    const episodeId = playerContainer.dataset.episodeId;
    const userId = playerContainer.dataset.userId;
    const nextEpisodeUrl = playerContainer.dataset.nextEpisodeUrl;
    const video = playerContainer.querySelector('video');

    // Initialize Video Player
    const player = new VideoPlayer('vuboEpisodePlayer');

    // UI for Next Episode Prompt
    let nextPromptShown = false;
    let nextPromptEl = null;

    if (nextEpisodeUrl) {
        createNextPrompt();
    }

    function createNextPrompt() {
        nextPromptEl = document.createElement('div');
        nextPromptEl.className = 'next-episode-prompt';

        // Try to get next episode info from the page (related section)
        const nextEpLink = document.querySelector(`.movie-grid a[href*="episode=${parseInt(episodeNumber) + 1}"]`);
        const nextTitle = nextEpLink ? nextEpLink.querySelector('h4').textContent : 'Next Episode';
        const nextThumb = nextEpLink ? nextEpLink.querySelector('img').src : video.poster;

        nextPromptEl.innerHTML = `
            <img src="${nextThumb}" class="next-ep-thumb">
            <div class="next-ep-info">
                <span class="next-ep-label">Up Next</span>
                <span class="next-ep-title">${nextTitle}</span>
            </div>
            <button class="next-ep-btn">Play Now</button>
        `;

        playerContainer.appendChild(nextPromptEl);

        nextPromptEl.querySelector('.next-ep-btn').addEventListener('click', () => {
            window.location.href = nextEpisodeUrl;
        });
    }

    let trialUpdated = false;
    let lastProgressUpdate = 0;
    const UPDATE_INTERVAL = 15; // Update progress every 15 seconds for episodes

    video.addEventListener('play', function () {
        // Handle trial decrement on first play
        if (userId !== '0' && !trialUpdated) {
            decrementTrial();
        }
    });

    video.addEventListener('timeupdate', function () {
        const currentTime = video.currentTime;
        const duration = video.duration;
        const progress = (currentTime / duration) * 100;

        // Show next episode prompt at 90%
        if (nextEpisodeUrl && progress >= 90 && !nextPromptShown) {
            nextPromptEl.classList.add('show');
            nextPromptShown = true;
        }

        // Hide prompt if user seeks back
        if (nextPromptShown && progress < 90) {
            nextPromptEl.classList.remove('show');
            nextPromptShown = false;
        }

        // Update progress in database
        if (userId !== '0' && Math.floor(currentTime) > lastProgressUpdate + UPDATE_INTERVAL) {
            updateProgress(Math.floor(currentTime));
            lastProgressUpdate = Math.floor(currentTime);
        }
    });

    video.addEventListener('ended', function () {
        if (userId !== '0') {
            updateProgress(Math.floor(video.duration), true);
        }

        // Autoplay next episode
        if (nextEpisodeUrl) {
            window.location.href = nextEpisodeUrl;
        }
    });

    /**
     * Update episode watch progress via API
     */
    async function updateProgress(seconds, completed = false) {
        try {
            const percentage = (seconds / video.duration) * 100;
            const response = await fetch('api/episode_progress.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    episode_id: episodeId,
                    progress: Math.floor(percentage),
                    completed: completed
                })
            });
            const data = await response.json();
            console.log('Episode progress updated:', data);
        } catch (error) {
            console.error('Error updating episode progress:', error);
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
                if (data.trials_remaining !== undefined && typeof showToast === 'function') {
                    showToast(`Trial watch used. ${data.trials_remaining} remaining.`, 'info');
                }
            }
        } catch (error) {
            console.error('Error decrementing trial:', error);
        }
    }
});

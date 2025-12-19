/**
 * Billboard Auto-Rotation with Video Preview
 * Rotates through featured movies with video backgrounds
 */

class BillboardRotator {
    constructor() {
        this.currentIndex = 0;
        this.items = document.querySelectorAll('.billboard-item');
        this.dots = document.querySelectorAll('.billboard-dot');
        this.rotationInterval = null;
        this.rotationDuration = 15000; // 15 seconds

        if (this.items.length === 0) return;

        this.init();
    }

    init() {
        // Pause all videos initially
        this.pauseAllVideos();

        // Start playing the first (active) video
        this.playActiveVideo();

        // Setup dot navigation
        this.setupDotNavigation();

        // Start auto-rotation if more than one item
        if (this.items.length > 1) {
            this.startRotation();
        }

        // Pause rotation on hover
        const billboard = document.querySelector('.billboard');
        if (billboard) {
            billboard.addEventListener('mouseenter', () => this.pauseRotation());
            billboard.addEventListener('mouseleave', () => this.startRotation());
        }
    }

    pauseAllVideos() {
        this.items.forEach(item => {
            const video = item.querySelector('.billboard-video');
            if (video) {
                video.pause();
                video.currentTime = 0;
            }
        });
    }

    playActiveVideo() {
        const activeItem = this.items[this.currentIndex];
        if (!activeItem) return;

        const video = activeItem.querySelector('.billboard-video');
        if (!video) return;

        // Wait for video metadata if not loaded
        if (video.readyState < 1) {
            video.addEventListener('loadedmetadata', () => {
                this.startVideoPlayback(video);
            }, { once: true });
            video.load();
        } else {
            this.startVideoPlayback(video);
        }
    }

    startVideoPlayback(video) {
        // Set random start time (10% - 80% of video)
        const duration = video.duration;
        if (duration && !isNaN(duration) && duration > 0) {
            const minStart = duration * 0.10;
            const maxStart = duration * 0.80;
            video.currentTime = minStart + Math.random() * (maxStart - minStart);
        }

        // Play video
        video.play().catch(err => {
            console.log('Video autoplay prevented:', err);
        });
    }

    setupDotNavigation() {
        this.dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                this.goToSlide(index);
                this.resetRotation();
            });
        });
    }

    goToSlide(index) {
        if (index === this.currentIndex || index >= this.items.length) return;

        // Pause current video
        const currentVideo = this.items[this.currentIndex].querySelector('.billboard-video');
        if (currentVideo) {
            currentVideo.pause();
        }

        // Remove active class from current item and dot
        this.items[this.currentIndex].classList.remove('active');
        if (this.dots[this.currentIndex]) {
            this.dots[this.currentIndex].classList.remove('active');
        }

        // Update index
        this.currentIndex = index;

        // Add active class to new item and dot
        this.items[this.currentIndex].classList.add('active');
        if (this.dots[this.currentIndex]) {
            this.dots[this.currentIndex].classList.add('active');
        }

        // Play the new active video
        this.playActiveVideo();
    }

    next() {
        const nextIndex = (this.currentIndex + 1) % this.items.length;
        this.goToSlide(nextIndex);
    }

    startRotation() {
        if (this.rotationInterval) return;

        this.rotationInterval = setInterval(() => {
            this.next();
        }, this.rotationDuration);
    }

    pauseRotation() {
        if (this.rotationInterval) {
            clearInterval(this.rotationInterval);
            this.rotationInterval = null;
        }
    }

    resetRotation() {
        this.pauseRotation();
        this.startRotation();
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => new BillboardRotator());
} else {
    new BillboardRotator();
}


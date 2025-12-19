/**
 * Modern Video Player
 * Custom video player with advanced controls and UI
 */

class VideoPlayer {
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        if (!this.container) return;

        this.video = this.container.querySelector('video');
        this.options = options;

        this.init();
    }

    init() {
        // Create controls UI
        this.createControls();

        // Bind events
        this.bindEvents();

        // Initialize state
        this.isPlaying = false;
        this.isMuted = false;
        this.isFullscreen = false;
        this.volume = 1;
        this.hideControlsTimeout = null;
    }

    createControls() {
        const controlsHTML = `
            <div class="video-controls-overlay"></div>
            <div class="video-loader">
                <div class="spinner"></div>
            </div>
            <div class="video-controls">
                <div class="video-progress-container">
                    <div class="video-progress-bar">
                        <div class="video-progress-filled"></div>
                        <div class="video-progress-thumb"></div>
                    </div>
                    <div class="video-time-tooltip">00:00</div>
                </div>
                
                <div class="video-controls-main">
                    <div class="video-controls-left">
                        <button class="video-btn play-btn" title="Play/Pause">
                            <span class="icon-play">▶</span>
                            <span class="icon-pause" style="display: none;">❚❚</span>
                        </button>
                        
                        <div class="volume-container">
                            <button class="video-btn volume-btn" title="Mute/Unmute">
                                <span class="icon-volume-high">🔊</span>
                                <span class="icon-volume-low" style="display: none;">🔉</span>
                                <span class="icon-volume-muted" style="display: none;">🔇</span>
                            </button>
                            <div class="volume-slider-container">
                                <input type="range" class="volume-slider" min="0" max="1" step="0.1" value="1">
                            </div>
                        </div>
                        
                        <div class="time-display">
                            <span class="current-time">00:00</span> / <span class="duration">00:00</span>
                        </div>
                    </div>
                    
                    <div class="video-controls-right">
                        <div class="speed-container">
                            <button class="video-btn speed-btn" title="Playback Speed">1x</button>
                            <div class="speed-menu">
                                <div class="speed-option" data-speed="0.5">0.5x</div>
                                <div class="speed-option" data-speed="0.75">0.75x</div>
                                <div class="speed-option active" data-speed="1">Normal</div>
                                <div class="speed-option" data-speed="1.25">1.25x</div>
                                <div class="speed-option" data-speed="1.5">1.5x</div>
                                <div class="speed-option" data-speed="2">2x</div>
                            </div>
                        </div>
                        
                        <button class="video-btn fullscreen-btn" title="Fullscreen">
                            <span class="icon-fullscreen">⛶</span>
                            <span class="icon-exit-fullscreen" style="display: none;">✕</span>
                        </button>
                    </div>
                </div>
            </div>
        `;

        const controlsDiv = document.createElement('div');
        controlsDiv.className = 'video-player-ui';
        controlsDiv.innerHTML = controlsHTML;
        this.container.appendChild(controlsDiv);

        // Cache elements
        this.ui = {
            overlay: this.container.querySelector('.video-controls-overlay'),
            controls: this.container.querySelector('.video-controls'),
            loader: this.container.querySelector('.video-loader'),
            playBtn: this.container.querySelector('.play-btn'),
            volumeBtn: this.container.querySelector('.volume-btn'),
            volumeSlider: this.container.querySelector('.volume-slider'),
            timeDisplay: this.container.querySelector('.time-display'),
            currentTime: this.container.querySelector('.current-time'),
            duration: this.container.querySelector('.duration'),
            progressBar: this.container.querySelector('.video-progress-bar'),
            progressFilled: this.container.querySelector('.video-progress-filled'),
            progressThumb: this.container.querySelector('.video-progress-thumb'),
            timeTooltip: this.container.querySelector('.video-time-tooltip'),
            speedBtn: this.container.querySelector('.speed-btn'),
            speedMenu: this.container.querySelector('.speed-menu'),
            fullscreenBtn: this.container.querySelector('.fullscreen-btn')
        };
    }

    bindEvents() {
        // Video events
        this.video.addEventListener('click', () => this.togglePlay());
        this.video.addEventListener('play', () => this.updatePlayState(true));
        this.video.addEventListener('pause', () => this.updatePlayState(false));
        this.video.addEventListener('timeupdate', () => this.updateProgress());
        this.video.addEventListener('loadedmetadata', () => {
            this.updateDuration();
            this.updateDuration();
            this.ui.loader.style.display = 'none';
        });

        // ... rest of events ...

        this.video.addEventListener('waiting', () => this.ui.loader.style.display = 'flex');
        this.video.addEventListener('playing', () => this.ui.loader.style.display = 'none');
        this.video.addEventListener('volumechange', () => this.updateVolumeUI());
        this.video.addEventListener('dblclick', () => this.toggleFullscreen());

        // UI events
        this.ui.playBtn.addEventListener('click', () => this.togglePlay());
        this.ui.overlay.addEventListener('click', () => this.togglePlay());

        this.ui.volumeBtn.addEventListener('click', () => this.toggleMute());
        this.ui.volumeSlider.addEventListener('input', (e) => this.setVolume(e.target.value));

        this.ui.fullscreenBtn.addEventListener('click', () => this.toggleFullscreen());

        // Progress bar interaction
        let isDragging = false;

        const handleSeek = (e) => {
            const rect = this.ui.progressBar.getBoundingClientRect();
            const pos = (e.clientX - rect.left) / rect.width;
            const percentage = Math.max(0, Math.min(1, pos));

            if (isDragging) {
                this.ui.progressFilled.style.width = `${percentage * 100}%`;
                this.ui.progressThumb.style.left = `${percentage * 100}%`;
            } else {
                this.video.currentTime = percentage * this.video.duration;
            }
        };

        this.ui.progressBar.addEventListener('mousedown', (e) => {
            isDragging = true;
            handleSeek(e);
        });

        document.addEventListener('mousemove', (e) => {
            if (isDragging) handleSeek(e);
            this.showControls();
        });

        document.addEventListener('mouseup', (e) => {
            if (isDragging) {
                isDragging = false;
                const rect = this.ui.progressBar.getBoundingClientRect();
                const pos = (e.clientX - rect.left) / rect.width;
                const percentage = Math.max(0, Math.min(1, pos));
                this.video.currentTime = percentage * this.video.duration;
            }
        });

        // Hover tooltip
        this.ui.progressBar.addEventListener('mousemove', (e) => {
            const rect = this.ui.progressBar.getBoundingClientRect();
            const pos = (e.clientX - rect.left) / rect.width;
            const time = pos * this.video.duration;

            this.ui.timeTooltip.textContent = this.formatTime(time);
            this.ui.timeTooltip.style.left = `${e.clientX - rect.left}px`;
            this.ui.timeTooltip.style.display = 'block';
        });

        this.ui.progressBar.addEventListener('mouseleave', () => {
            this.ui.timeTooltip.style.display = 'none';
        });

        // Speed control
        this.ui.speedBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.ui.speedMenu.classList.toggle('show');
        });

        this.container.querySelectorAll('.speed-option').forEach(opt => {
            opt.addEventListener('click', (e) => {
                e.stopPropagation();
                const speed = parseFloat(opt.dataset.speed);
                this.setSpeed(speed);
                this.ui.speedMenu.classList.remove('show');

                // Update active state
                this.container.querySelectorAll('.speed-option').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');
            });
        });

        // Close menus on click outside
        document.addEventListener('click', () => {
            this.ui.speedMenu.classList.remove('show');
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA') return;

            switch (e.key.toLowerCase()) {
                case ' ':
                case 'k':
                    e.preventDefault();
                    this.togglePlay();
                    break;
                case 'f':
                    this.toggleFullscreen();
                    break;
                case 'm':
                    this.toggleMute();
                    break;
                case 'arrowright':
                    this.video.currentTime += 5;
                    break;
                case 'arrowleft':
                    this.video.currentTime -= 5;
                    break;
                case 'arrowup':
                    e.preventDefault();
                    this.setVolume(Math.min(1, this.video.volume + 0.1));
                    break;
                case 'arrowdown':
                    e.preventDefault();
                    this.setVolume(Math.max(0, this.video.volume - 0.1));
                    break;
            }
        });

        // Auto hide controls
        this.container.addEventListener('mousemove', () => this.showControls());
        this.container.addEventListener('mouseleave', () => {
            if (this.isPlaying) this.hideControls();
        });
    }

    togglePlay() {
        if (this.video.paused) {
            this.video.play();
        } else {
            this.video.pause();
        }
    }

    updatePlayState(playing) {
        this.isPlaying = playing;
        const playIcon = this.ui.playBtn.querySelector('.icon-play');
        const pauseIcon = this.ui.playBtn.querySelector('.icon-pause');

        if (playing) {
            playIcon.style.display = 'none';
            pauseIcon.style.display = 'inline';
            this.startHideControlsTimer();
        } else {
            playIcon.style.display = 'inline';
            pauseIcon.style.display = 'none';
            this.showControls();
        }
    }

    updateProgress() {
        const percent = (this.video.currentTime / this.video.duration) * 100;
        this.ui.progressFilled.style.width = `${percent}%`;
        this.ui.progressThumb.style.left = `${percent}%`;
        this.ui.currentTime.textContent = this.formatTime(this.video.currentTime);
    }

    updateDuration() {
        this.ui.duration.textContent = this.formatTime(this.video.duration);
    }

    formatTime(seconds) {
        if (!seconds || isNaN(seconds)) return '00:00';

        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = Math.floor(seconds % 60);

        if (h > 0) {
            return `${h}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
        }
        return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    }

    setVolume(value) {
        this.video.volume = value;
        this.ui.volumeSlider.value = value;
    }

    toggleMute() {
        this.video.muted = !this.video.muted;
    }

    updateVolumeUI() {
        const volume = this.video.muted ? 0 : this.video.volume;
        this.ui.volumeSlider.value = volume;

        const highIcon = this.ui.volumeBtn.querySelector('.icon-volume-high');
        const lowIcon = this.ui.volumeBtn.querySelector('.icon-volume-low');
        const mutedIcon = this.ui.volumeBtn.querySelector('.icon-volume-muted');

        highIcon.style.display = 'none';
        lowIcon.style.display = 'none';
        mutedIcon.style.display = 'none';

        if (volume === 0 || this.video.muted) {
            mutedIcon.style.display = 'inline';
        } else if (volume < 0.5) {
            lowIcon.style.display = 'inline';
        } else {
            highIcon.style.display = 'inline';
        }
    }

    setSpeed(speed) {
        this.video.playbackRate = speed;
        this.ui.speedBtn.textContent = speed + 'x';
    }

    toggleFullscreen() {
        if (!document.fullscreenElement) {
            this.container.requestFullscreen().catch(err => {
                console.error(`Error attempting to enable fullscreen: ${err.message}`);
            });
        } else {
            document.exitFullscreen();
        }
    }

    showControls() {
        this.ui.controls.classList.remove('hide');
        this.container.style.cursor = 'default';
        this.startHideControlsTimer();
    }

    hideControls() {
        if (this.isPlaying) {
            this.ui.controls.classList.add('hide');
            this.container.style.cursor = 'none';
        }
    }

    startHideControlsTimer() {
        clearTimeout(this.hideControlsTimeout);
        if (this.isPlaying) {
            this.hideControlsTimeout = setTimeout(() => this.hideControls(), 3000);
        }
    }


}

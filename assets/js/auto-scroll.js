/**
 * Auto-scroll functionality for movie rows
 * Simple infinite loop using CSS transforms
 */

class AutoScroller {
    constructor() {
        this.scrollers = document.querySelectorAll('.auto-scroll');

        if (this.scrollers.length === 0) return;

        this.init();
    }

    init() {
        this.scrollers.forEach(scroller => {
            this.setupInfiniteScroll(scroller);
        });
    }

    setupInfiniteScroll(scroller) {
        // Wrap existing content
        const wrapper = document.createElement('div');
        wrapper.className = 'auto-scroll-wrapper';

        // Move all children into wrapper
        while (scroller.firstChild) {
            wrapper.appendChild(scroller.firstChild);
        }

        // Clone the wrapper for seamless loop
        const clone = wrapper.cloneNode(true);

        // Add both to scroller
        scroller.appendChild(wrapper);
        scroller.appendChild(clone);

        // Add animation class
        scroller.classList.add('scrolling');

        // Pause on hover
        scroller.addEventListener('mouseenter', () => {
            scroller.classList.add('paused');
        });

        scroller.addEventListener('mouseleave', () => {
            scroller.classList.remove('paused');
        });
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => new AutoScroller());
} else {
    new AutoScroller();
}

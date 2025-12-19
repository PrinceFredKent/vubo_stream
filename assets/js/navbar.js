/**
 * Navbar Scroll Effect & Mobile Menu
 */

const initNavbar = () => {
    const navbar = document.querySelector('.navbar');

    // Navbar Scroll Logic
    if (navbar) {
        const handleScroll = () => {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        };
        handleScroll();
        window.addEventListener('scroll', handleScroll);
    }

    // Mobile Menu Logic
    const mobileToggle = document.getElementById('mobileToggle');
    const mobileClose = document.getElementById('mobileClose');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileOverlay = document.getElementById('mobileOverlay');

    function toggleMenu() {
        mobileMenu.classList.toggle('active');
        mobileOverlay.classList.toggle('active');
        document.body.style.overflow = mobileMenu.classList.contains('active') ? 'hidden' : '';
    }

    if (mobileToggle) mobileToggle.addEventListener('click', toggleMenu);
    if (mobileClose) mobileClose.addEventListener('click', toggleMenu);
    if (mobileOverlay) mobileOverlay.addEventListener('click', toggleMenu);

    // Mobile Search Logic
    window.handleMobileSearch = function (input) {
        const query = input.value.trim();
        const resultsContainer = document.getElementById('mobileSearchResults');

        if (query.length < 2) {
            resultsContainer.innerHTML = '';
            resultsContainer.style.display = 'none';
            return;
        }

        fetch(`${window.location.origin}/vubo/api/search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                resultsContainer.style.display = 'block';
                if (data.length > 0) {
                    resultsContainer.innerHTML = data.map(item => `
                        <div class="search-result-item" onclick="window.location.href='${item.type === 'movie' ? 'watch.php?id=' : 'series_detail.php?id='}${item.id}'">
                            <img src="${item.thumbnail}" alt="${item.title}">
                            <div class="search-result-info">
                                <div class="search-result-title">${item.title}</div>
                                <div class="search-result-meta">${item.year} • ${item.type.toUpperCase()}</div>
                            </div>
                        </div>
                    `).join('');
                } else {
                    resultsContainer.innerHTML = '<div style="padding:10px;text-align:center;color:#999;">No results found</div>';
                }
            });
    };
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNavbar);
} else {
    initNavbar();
}

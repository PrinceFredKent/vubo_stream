/**
 * Search Functionality
 * Real-time search with autocomplete dropdown
 */

// Debounce function to limit API calls
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Search functionality
const searchInput = document.getElementById('searchInput');
const searchResults = document.getElementById('searchResults');

console.log('Search script loaded. Input:', searchInput, 'Results container:', searchResults);

if (searchInput && searchResults) {
    // Handle input with debounce (300ms delay)
    searchInput.addEventListener('input', debounce(function (e) {
        const query = e.target.value.trim();

        if (query.length < 2) {
            searchResults.innerHTML = '';
            searchResults.classList.remove('active');
            return;
        }

        performSearch(query);
    }, 300));

    // Handle Enter key - go to full results page
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            const query = e.target.value.trim();
            if (query.length >= 2) {
                window.location.href = `search_results.php?q=${encodeURIComponent(query)}`;
            }
        }
    });

    // Close results when clicking outside
    document.addEventListener('click', function (e) {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.classList.remove('active');
        }
    });

    // Show results when focusing on input with existing query
    searchInput.addEventListener('focus', function () {
        const query = searchInput.value.trim();
        if (query.length >= 2 && searchResults.innerHTML) {
            searchResults.classList.add('active');
        }
    });
}

function performSearch(query) {
    console.log('Searching for:', query);
    fetch(`api/search.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            console.log('Search results:', data);
            // API returns array directly, not wrapped in success/results
            if (Array.isArray(data)) {
                displaySearchResults(data, query);
            } else {
                searchResults.innerHTML = '<div class="search-no-results">No results found</div>';
                searchResults.classList.add('active');
            }
        })
        .catch(error => {
            console.error('Search error:', error);
        });
}

function displaySearchResults(results, query) {
    if (!results || results.length === 0) {
        searchResults.innerHTML = '<div class="search-no-results">No results found</div>';
        searchResults.classList.add('active');
        return;
    }

    let html = '';

    results.forEach(item => {
        const isMovie = item.type === 'movie';
        const url = isMovie ? `watch.php?id=${item.id}` : `series_detail.php?id=${item.id}`;
        const thumbnail = item.thumbnail || 'assets/img/placeholder.jpg';
        const vjBadge = item.vj ? `<span class="vj-badge-small">${escapeHtml(item.vj)}</span>` : '';

        html += `
            <a href="${url}" class="search-result-item">
                <img src="${thumbnail}" alt="${escapeHtml(item.title)}" onerror="this.src='assets/img/placeholder.jpg'">
                <div class="search-result-info">
                    <div class="search-result-title">${escapeHtml(item.title)} ${vjBadge}</div>
                    <div class="search-result-meta">${item.year || 'N/A'} • ${isMovie ? 'Movie' : 'Series'} • ⭐ ${parseFloat(item.rating || 0).toFixed(1)}</div>
                </div>
            </a>
        `;
    });

    html += `<a href="search_results.php?q=${encodeURIComponent(query)}" class="search-view-all">View all results →</a>`;

    searchResults.innerHTML = html;
    searchResults.classList.add('active');
}

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

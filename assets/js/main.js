document.addEventListener('DOMContentLoaded', () => {
    // NexusForum Main JS
    
    // Auto-hide flash messages after 3 seconds
    setTimeout(() => {
        const flashes = document.querySelectorAll('.alert-success, .alert-info');
        flashes.forEach(f => f.style.opacity = '0');
        setTimeout(() => {
            flashes.forEach(f => f.style.display = 'none');
        }, 300);
    }, 3000);

    // [VULN: CWE-79] DOM XSS - Reading from URL and injecting directly into DOM without sanitization
    const urlParams = new URLSearchParams(window.location.search);
    const searchQuery = urlParams.get('q') || urlParams.get('search');
    const searchResultContainer = document.getElementById('search-results-query');
    
    if (searchQuery && searchResultContainer) {
        // Unsafe assignment using innerHTML
        searchResultContainer.innerHTML = 'Showing results for: <strong>' + searchQuery + '</strong>';
    }

    // Toggle mobile menu (if exists)
    const menuBtn = document.querySelector('.mobile-menu-btn');
    const nav = document.querySelector('.site-nav');
    if (menuBtn && nav) {
        menuBtn.addEventListener('click', () => {
            nav.classList.toggle('active');
        });
    }
});

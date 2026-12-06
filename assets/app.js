import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');


document.addEventListener('click', async (event) => {
    const toggleBtn = event.target.closest('.js-watchlist-toggle');
    if (toggleBtn) {
        const response = await fetch(toggleBtn.dataset.url, {
            method: 'POST',
            headers: { 'X-CSRF-Token': toggleBtn.dataset.csrf },
        });
        if (!response.ok || response.redirected) return;

        const data = await response.json();
        toggleBtn.textContent = data.inWatchlist ? '✓ Dans ma watchlist' : '+ Ajouter à ma watchlist';
        toggleBtn.classList.toggle('bg-emerald-600', data.inWatchlist);
        toggleBtn.classList.toggle('bg-white/10', !data.inWatchlist);
        return;
    }

    const statusBtn = event.target.closest('.js-watchlist-status');
    if (statusBtn) {
        const response = await fetch(statusBtn.dataset.url, {
            method: 'POST',
            headers: { 'X-CSRF-Token': statusBtn.dataset.csrf },
        });
        if (!response.ok || response.redirected) return;

        const data = await response.json();
        const seen = data.status === 'vu';
        statusBtn.textContent = data.label;
        statusBtn.classList.toggle('bg-emerald-600', seen);
        statusBtn.classList.toggle('bg-amber-500', !seen);
    }
});
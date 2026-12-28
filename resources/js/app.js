import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Amazon-style Search Autocomplete Component
window.searchAutocomplete = (suggestUrl, initialQuery = '') => ({
    query: initialQuery,
    results: [],
    open: false,
    loading: false,
    timer: null,
    fetchSuggestions() {
        clearTimeout(this.timer);
        const q = this.query.trim();
        if (q.length < 1) {
            this.results = [];
            this.open = false;
            return;
        }
        this.timer = setTimeout(async () => {
            this.loading = true;
            try {
                const res = await fetch(`${suggestUrl}?q=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) {
                    this.results = await res.json();
                    this.open = this.results.length > 0;
                }
            } catch (_) {
                this.results = [];
            } finally {
                this.loading = false;
            }
        }, 180);
    },
});

Alpine.start();

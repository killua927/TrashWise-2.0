document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('searchInput');
    const filterPurok = document.getElementById('filterPurok');
    const filterDay = document.getElementById('filterDay');
    const cards = document.querySelectorAll('.sched-card');
    const noResults = document.getElementById('noResults');

    function applyFilters() {
        const searchVal = searchInput.value.toLowerCase().trim();
        const purokVal = filterPurok.value;
        const dayVal = filterDay.value;
        let visibleCount = 0;

        cards.forEach(card => {
            const matchPurok = purokVal === '' || card.dataset.purok === purokVal;
            const matchDay = dayVal === '' || card.dataset.day === dayVal;
            const matchSearch = searchVal === '' || card.dataset.search.includes(searchVal);

            if (matchPurok && matchDay && matchSearch) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (noResults) {
            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (filterPurok) filterPurok.addEventListener('change', applyFilters);
    if (filterDay) filterDay.addEventListener('change', applyFilters);

    window.resetFilters = function() {
        searchInput.value = '';
        filterPurok.value = '';
        filterDay.value = '';
        applyFilters();
    }
});
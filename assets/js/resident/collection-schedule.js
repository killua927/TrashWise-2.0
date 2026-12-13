document.addEventListener('DOMContentLoaded', () => {
    const filterPurok = document.getElementById('filterPurok');
    const filterDay = document.getElementById('filterDay');
    const cards = document.querySelectorAll('.sched-card');
    const noResults = document.getElementById('noResults');

    function applyFilters() {
        const purokVal = filterPurok.value;
        const dayVal = filterDay.value;
        let visibleCount = 0;

        cards.forEach(card => {
            const matchPurok = purokVal === '' || card.dataset.purok === purokVal;
            const matchDay = dayVal === '' || card.dataset.day === dayVal;

            if (matchPurok && matchDay) {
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

    if (filterPurok) filterPurok.addEventListener('change', applyFilters);
    if (filterDay) filterDay.addEventListener('change', applyFilters);

    window.resetFilters = function() {
        filterPurok.value = '';
        filterDay.value = '';
        applyFilters();
    }
});
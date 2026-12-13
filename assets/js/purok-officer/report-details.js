document.addEventListener('DOMContentLoaded', () => {
    const actionSelect = document.getElementById('verifyActionSelect');
    const reasonGroup = document.getElementById('reasonGroup');

    if (actionSelect && reasonGroup) {
        actionSelect.addEventListener('change', () => {
            if (actionSelect.value === 'invalid') {
                reasonGroup.style.display = 'block';
                reasonGroup.querySelector('textarea').required = true;
            } else {
                reasonGroup.style.display = 'none';
                reasonGroup.querySelector('textarea').required = false;
            }
        });
    }
});
document.addEventListener('DOMContentLoaded', () => {
    const actionSelect = document.querySelector('select[name="action"]');
    const reasonField = document.querySelector('textarea[name="reason"]');
    
    if (actionSelect && reasonField) {
        actionSelect.addEventListener('change', () => {
            if (actionSelect.value === 'verified') {
                reasonField.required = false;
            } else {
                reasonField.required = true;
            }
        });
    }
});
document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.querySelector('select[name="role_key"]');
    const purokSelect = document.querySelector('select[name="purok_id"]');
    
    if (roleSelect && purokSelect) {
        roleSelect.addEventListener('change', () => {
            const purokGroup = purokSelect.closest('.form-group');
            if (roleSelect.value === 'purok_officer') {
                purokGroup.style.opacity = '1';
                purokSelect.required = true;
            } else {
                purokGroup.style.opacity = '0.5';
                purokSelect.required = false;
                purokSelect.value = '';
            }
        });
    }
});
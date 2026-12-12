document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', (e) => {
            const nameInput = form.querySelector('input[name="name"]');
            if (nameInput.value.trim() === '') {
                e.preventDefault();
                alert('Category name is required.');
            }
        });
    }
});
document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.querySelector('input[type="file"]');
    if (fileInput) {
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file && file.size > 5 * 1024 * 1024) {
                alert('File is too large. Maximum size is 5MB.');
                e.target.value = '';
            }
        });
    }
});
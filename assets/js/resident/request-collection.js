document.addEventListener('DOMContentLoaded', () => {
    const mapInput = document.getElementById('mapLinkInput');
    const viewMapBtn = document.getElementById('viewMapBtn');
    const showMapHelp = document.getElementById('showMapHelp');
    const helpBox = document.getElementById('mapHelpBox');
    const photoInput = document.getElementById('photoInput');
    const fileNameDisplay = document.getElementById('fileNameDisplay');

    // 1. Handle Google Maps Link
    mapInput.addEventListener('input', () => {
        const url = mapInput.value.trim();
        if (url.startsWith('http://') || url.startsWith('https://')) {
            viewMapBtn.style.display = 'block';
            viewMapBtn.onclick = () => window.open(url, '_blank');
        } else {
            viewMapBtn.style.display = 'none';
        }
    });

    // 2. Toggle Help Box
    showMapHelp.addEventListener('click', (e) => {
        e.preventDefault();
        helpBox.style.display = helpBox.style.display === 'none' ? 'block' : 'none';
    });

    // 3. Handle File Upload Display
    photoInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 5 * 1024 * 1024) {
                alert('File is too large. Maximum size is 5MB.');
                photoInput.value = '';
                fileNameDisplay.textContent = '';
                return;
            }
            fileNameDisplay.textContent = `Selected: ${file.name}`;
        } else {
            fileNameDisplay.textContent = '';
        }
    });
});
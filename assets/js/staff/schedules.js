document.addEventListener('DOMContentLoaded', () => {
    // Validation for schedule creation
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', (e) => {
            const timeSlot = form.querySelector('input[name="time_slot"]').value;
            if (timeSlot.length < 3) {
                e.preventDefault();
                alert('Please provide a valid time slot (e.g., 6:00 AM - 8:00 AM).');
            }
        });
    }
});
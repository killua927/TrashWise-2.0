document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('loginForm');
    if (!form) return;
    form.addEventListener('submit', (e) => {
        const email = form.querySelector('#email').value.trim();
        const pass  = form.querySelector('#password').value;
        if (!email || !pass) {
            e.preventDefault();
            alert('Please enter your email and password.');
        }
    });
});
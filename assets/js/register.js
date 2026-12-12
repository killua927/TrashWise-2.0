document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registerForm');
    if (!form) return;

    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const usernameMsg = document.getElementById('username-msg');
    const emailMsg = document.getElementById('email-msg');
    const usernameIcon = document.getElementById('username-icon');
    const emailIcon = document.getElementById('email-icon');
    const suggestionsBox = document.getElementById('username-suggestions');

    let usernameTimeout;
    let emailTimeout;

    // Helper to set visual state
    function setValidationState(input, iconEl, msgEl, state, message) {
        // Reset classes
        input.classList.remove('is-valid', 'is-invalid');
        iconEl.className = 'validation-icon';
        msgEl.className = 'validation-msg';
        msgEl.innerHTML = '';
        
        if (state === 'valid') {
            input.classList.add('is-valid');
            iconEl.classList.add('icon-valid');
            iconEl.innerHTML = '✓';
            msgEl.classList.add('text-success');
            if (message) msgEl.innerHTML = message;
        } else if (state === 'invalid') {
            input.classList.add('is-invalid');
            iconEl.classList.add('icon-invalid');
            iconEl.innerHTML = '✕';
            msgEl.classList.add('text-danger');
            if (message) msgEl.innerHTML = message;
        }
    }

    // Check Username
    usernameInput.addEventListener('input', () => {
        clearTimeout(usernameTimeout);
        const val = usernameInput.value.trim();
        
        // Reset UI and hide suggestions immediately
        suggestionsBox.style.display = 'none';
        usernameIcon.className = 'validation-icon';
        usernameIcon.innerHTML = '';
        
        if (val.length === 0) {
            usernameInput.classList.remove('is-valid', 'is-invalid');
            usernameMsg.innerHTML = '';
            return;
        }

        if (val.length < 3) {
            setValidationState(usernameInput, usernameIcon, usernameMsg, 'invalid', 'Must be at least 3 characters.');
            return;
        }

        // Show loading state
        usernameMsg.className = 'validation-msg text-muted';
        usernameMsg.innerHTML = 'Checking...';

        usernameTimeout = setTimeout(() => {
            fetch(`/TrashWise-2.0/api/check_availability.php?type=username&value=${encodeURIComponent(val)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.ok && data.available) {
                        setValidationState(usernameInput, usernameIcon, usernameMsg, 'valid', 'Username is available!');
                    } else if (data.ok && !data.available) {
                        setValidationState(usernameInput, usernameIcon, usernameMsg, 'invalid', data.message);
                        
                        // Render Suggestions
                        if (data.suggestions && data.suggestions.length > 0) {
                            suggestionsBox.innerHTML = '<span>Try one of these:</span>';
                            data.suggestions.forEach(sug => {
                                const chip = document.createElement('button');
                                chip.type = 'button';
                                chip.className = 'suggestion-chip';
                                chip.textContent = sug;
                                chip.onclick = () => {
                                    usernameInput.value = sug;
                                    usernameInput.dispatchEvent(new Event('input')); // Trigger re-check
                                };
                                suggestionsBox.appendChild(chip);
                            });
                            suggestionsBox.style.display = 'flex';
                        }
                    } else {
                         // API Error
                        usernameMsg.innerHTML = ''; 
                    }
                })
                .catch(() => { usernameMsg.innerHTML = ''; });
        }, 500); // 500ms debounce
    });

    // Check Email
    emailInput.addEventListener('input', () => {
        clearTimeout(emailTimeout);
        const val = emailInput.value.trim();
        
        emailIcon.className = 'validation-icon';
        emailIcon.innerHTML = '';

        if (val.length === 0) {
            emailInput.classList.remove('is-valid', 'is-invalid');
            emailMsg.innerHTML = '';
            return;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(val)) {
            setValidationState(emailInput, emailIcon, emailMsg, 'invalid', 'Please enter a valid email address.');
            return;
        }

        // Show loading state
        emailMsg.className = 'validation-msg text-muted';
        emailMsg.innerHTML = 'Checking...';

        emailTimeout = setTimeout(() => {
            fetch(`/TrashWise-2.0/api/check_availability.php?type=email&value=${encodeURIComponent(val)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.ok && data.available) {
                        setValidationState(emailInput, emailIcon, emailMsg, 'valid', 'Email is available!');
                    } else if (data.ok && !data.available) {
                        setValidationState(emailInput, emailIcon, emailMsg, 'invalid', data.message + ' <a href="/TrashWise-2.0/pages/login.php">Log in instead?</a>');
                    }
                })
                .catch(() => { emailMsg.innerHTML = ''; });
        }, 500); // 500ms debounce
    });

    // Standard Form Submit Validation
    form.addEventListener('submit', (e) => {
        const p1 = document.getElementById('password').value;
        const p2 = document.getElementById('password_confirm').value;

        if (usernameInput.classList.contains('is-invalid') || emailInput.classList.contains('is-invalid')) {
            e.preventDefault();
            alert('Please fix the errors in the form before submitting.');
            return;
        }

        if (p1.length < 8) {
            e.preventDefault(); alert('Password must be at least 8 characters.');
        } else if (p1 !== p2) {
            e.preventDefault(); alert('Passwords do not match.');
        }
    });
});
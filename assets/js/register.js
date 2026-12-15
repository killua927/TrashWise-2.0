document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registerForm');
    if (!form) return;

    // --- Existing Username & Email Validation ---
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const usernameMsg = document.getElementById('username-msg');
    const emailMsg = document.getElementById('email-msg');
    const usernameIcon = document.getElementById('username-icon');
    const emailIcon = document.getElementById('email-icon');
    const suggestionsBox = document.getElementById('username-suggestions');

    let usernameTimeout;
    let emailTimeout;

    function setValidationState(input, iconEl, msgEl, state, message) {
        input.classList.remove('is-valid', 'is-invalid');
        iconEl.className = 'validation-icon';
        msgEl.className = 'validation-msg';
        msgEl.innerHTML = '';
        if (state === 'valid') {
            input.classList.add('is-valid'); iconEl.classList.add('icon-valid'); iconEl.innerHTML = '✓';
            msgEl.classList.add('text-success'); if (message) msgEl.innerHTML = message;
        } else if (state === 'invalid') {
            input.classList.add('is-invalid'); iconEl.classList.add('icon-invalid'); iconEl.innerHTML = '✕';
            msgEl.classList.add('text-danger'); if (message) msgEl.innerHTML = message;
        }
    }

    usernameInput.addEventListener('input', () => {
        clearTimeout(usernameTimeout);
        const val = usernameInput.value.trim();
        suggestionsBox.style.display = 'none';
        usernameIcon.className = 'validation-icon'; usernameIcon.innerHTML = '';
        if (val.length === 0) { usernameInput.classList.remove('is-valid', 'is-invalid'); usernameMsg.innerHTML = ''; return; }
        if (val.length < 3) { setValidationState(usernameInput, usernameIcon, usernameMsg, 'invalid', 'Min 3 chars.'); return; }
        usernameMsg.className = 'validation-msg text-muted'; usernameMsg.innerHTML = 'Checking...';
        usernameTimeout = setTimeout(() => {
            fetch(`/TrashWise-2.0/api/check_availability.php?type=username&value=${encodeURIComponent(val)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.ok && data.available) setValidationState(usernameInput, usernameIcon, usernameMsg, 'valid', 'Available');
                    else if (data.ok && !data.available) {
                        setValidationState(usernameInput, usernameIcon, usernameMsg, 'invalid', data.message);
                        if (data.suggestions) {
                            suggestionsBox.innerHTML = '<span>Try one of these:</span>';
                            data.suggestions.forEach(sug => {
                                const chip = document.createElement('button'); chip.type = 'button'; chip.className = 'suggestion-chip'; chip.textContent = sug;
                                chip.onclick = () => { usernameInput.value = sug; usernameInput.dispatchEvent(new Event('input')); };
                                suggestionsBox.appendChild(chip);
                            });
                            suggestionsBox.style.display = 'flex';
                        }
                    }
                }).catch(() => { usernameMsg.innerHTML = ''; });
        }, 500);
    });

    emailInput.addEventListener('input', () => {
        clearTimeout(emailTimeout);
        const val = emailInput.value.trim();
        emailIcon.className = 'validation-icon'; emailIcon.innerHTML = '';
        if (val.length === 0) { emailInput.classList.remove('is-valid', 'is-invalid'); emailMsg.innerHTML = ''; return; }
        if (!val.includes('@')) { setValidationState(emailInput, emailIcon, emailMsg, 'invalid', 'Invalid email.'); return; }
        emailMsg.className = 'validation-msg text-muted'; emailMsg.innerHTML = 'Checking...';
        emailTimeout = setTimeout(() => {
            fetch(`/TrashWise-2.0/api/check_availability.php?type=email&value=${encodeURIComponent(val)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.ok && data.available) setValidationState(emailInput, emailIcon, emailMsg, 'valid', 'Available');
                    else if (data.ok && !data.available) setValidationState(emailInput, emailIcon, emailMsg, 'invalid', data.message);
                }).catch(() => { emailMsg.innerHTML = ''; });
        }, 500);
    });

    // --- SMS OTP SIMULATION ---
    const proceedBtn = document.getElementById('proceedToOtpBtn');
    const otpModal = document.getElementById('otpModal');
    const otpPhoneDisplay = document.getElementById('otpPhoneDisplay');
    const smsOtpCode = document.getElementById('smsOtpCode');
    const otpDigits = document.querySelectorAll('.otp-digit');
    const verifyOtpBtn = document.getElementById('verifyOtpBtn');
    const resendOtpBtn = document.getElementById('resendOtpBtn');
    const cancelOtpBtn = document.getElementById('cancelOtpBtn');
    const otpTimerSpan = document.getElementById('otpTimer');
    const otpMessage = document.getElementById('otpMessage');

    let generatedOtp = '';
    let countdownInterval;

    function generateOtp() {
        return Math.floor(100000 + Math.random() * 900000).toString();
    }

    function startTimer() {
        let timeLeft = 60;
        resendOtpBtn.disabled = true;
        otpTimerSpan.textContent = timeLeft;
        clearInterval(countdownInterval);
        countdownInterval = setInterval(() => {
            timeLeft--;
            otpTimerSpan.textContent = timeLeft;
            if (timeLeft <= 0) {
                clearInterval(countdownInterval);
                resendOtpBtn.disabled = false;
                resendOtpBtn.textContent = 'Resend OTP';
                otpTimerSpan.parentElement.style.display = 'none';
            }
        }, 1000);
    }

    function openOtpModal(phone) {
        generatedOtp = generateOtp();
        otpPhoneDisplay.textContent = phone || 'your mobile number';
        smsOtpCode.textContent = generatedOtp;
        otpMessage.className = 'otp-message';
        otpMessage.textContent = '';
        otpDigits.forEach(input => input.value = '');
        otpModal.style.display = 'flex';
        otpDigits[0].focus();
        startTimer();
    }

    proceedBtn.addEventListener('click', () => {
        // Validate form fields before showing OTP
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        // Check duplicate validation state
        if (usernameInput.classList.contains('is-invalid') || emailInput.classList.contains('is-invalid')) {
            alert('Please fix the errors in the form before proceeding.');
            return;
        }
        // Open OTP Modal
        openOtpModal(document.getElementById('phone').value);
    });

    // Auto-move to next input
    otpDigits.forEach((input, index) => {
        input.addEventListener('input', (e) => {
            if (e.target.value && index < otpDigits.length - 1) {
                otpDigits[index + 1].focus();
            }
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                otpDigits[index - 1].focus();
            }
        });
    });

    verifyOtpBtn.addEventListener('click', () => {
        const enteredOtp = Array.from(otpDigits).map(d => d.value).join('');
        if (enteredOtp.length !== 6) {
            otpMessage.className = 'otp-message error';
            otpMessage.textContent = 'Please enter the complete 6-digit code.';
            return;
        }
        if (enteredOtp === generatedOtp) {
            otpMessage.className = 'otp-message success';
            otpMessage.textContent = 'OTP Verified! Completing registration...';
            verifyOtpBtn.disabled = true;
            setTimeout(() => {
                form.submit(); // Submit the actual registration form
            }, 1000);
        } else {
            otpMessage.className = 'otp-message error';
            otpMessage.textContent = 'Incorrect OTP. Please try again.';
        }
    });

    resendOtpBtn.addEventListener('click', () => {
        generatedOtp = generateOtp();
        smsOtpCode.textContent = generatedOtp;
        otpMessage.className = 'otp-message success';
        otpMessage.textContent = 'A new OTP has been generated.';
        startTimer();
    });

    cancelOtpBtn.addEventListener('click', () => {
        otpModal.style.display = 'none';
        clearInterval(countdownInterval);
    });
});
document.addEventListener('DOMContentLoaded', () => {
    // --- 1. Filtering and Search Logic ---
    const searchInput = document.getElementById('searchInput');
    const filterRole = document.getElementById('filterRole');
    const filterPurok = document.getElementById('filterPurok');
    const tableRows = document.querySelectorAll('.user-row');
    const userCountDisplay = document.getElementById('userCountDisplay');
    const noResults = document.getElementById('noResults');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const roleValue = filterRole.value.toLowerCase();
        const purokValue = filterPurok.value.toLowerCase();
        let visibleCount = 0;

        tableRows.forEach(row => {
            const name = row.getAttribute('data-name');
            const email = row.getAttribute('data-email');
            const username = row.getAttribute('data-username');
            const role = row.getAttribute('data-role').toLowerCase();
            const purok = row.getAttribute('data-purok').toLowerCase();

            // Check Search Term
            const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm) || username.includes(searchTerm);
            
            // Check Role Filter
            const matchesRole = roleValue === '' || role === roleValue;
            
            // Check Purok Filter
            const matchesPurok = purokValue === '' || purok === purokValue;

            if (matchesSearch && matchesRole && matchesPurok) {
                row.style.display = ''; // Show
                visibleCount++;
            } else {
                row.style.display = 'none'; // Hide
            }
        });

        // Update UI Counts
        userCountDisplay.textContent = `Showing ${visibleCount} user${visibleCount !== 1 ? 's' : ''}`;
        noResults.style.display = visibleCount === 0 ? 'block' : 'none';
    }

    // Attach Event Listeners for filters
    if (searchInput) searchInput.addEventListener('input', filterTable);
    if (filterRole) filterRole.addEventListener('change', filterTable);
    if (filterPurok) filterPurok.addEventListener('change', filterTable);


    // --- 2. Real-Time Validation Logic ---
    function setValidationState(inputEl, iconEl, msgEl, state, message) {
        inputEl.classList.remove('is-valid', 'is-invalid');
        iconEl.className = 'validation-icon';
        msgEl.className = 'validation-msg';
        msgEl.innerHTML = '';
        
        if (state === 'valid') {
            inputEl.classList.add('is-valid');
            iconEl.classList.add('icon-valid');
            iconEl.innerHTML = '✓';
            msgEl.classList.add('text-success');
            msgEl.innerHTML = message || '';
        } else if (state === 'invalid') {
            inputEl.classList.add('is-invalid');
            iconEl.classList.add('icon-invalid');
            iconEl.innerHTML = '✕';
            msgEl.classList.add('text-danger');
            msgEl.innerHTML = message || '';
        } else if (state === 'loading') {
            msgEl.classList.add('text-muted');
            msgEl.innerHTML = 'Checking...';
        }
    }

    function checkAvailability(type, value, excludeId = 0, callback) {
        if (!value) { callback(null); return; }
        fetch(`/TrashWise-2.0/api/check_admin_user.php?type=${type}&value=${encodeURIComponent(value)}&exclude_id=${excludeId}`)
            .then(res => res.json())
            .then(data => callback(data))
            .catch(() => callback(null));
    }

    // CREATE FORM VALIDATION
    let createTimeout;
    const createUsername = document.getElementById('create_username');
    const createEmail = document.getElementById('create_email');

    if (createUsername) {
        createUsername.addEventListener('input', () => {
            clearTimeout(createTimeout);
            const val = createUsername.value.trim();
            const icon = document.getElementById('create_username_icon');
            const msg = document.getElementById('create_username_msg');

            if (val.length < 3) {
                setValidationState(createUsername, icon, msg, 'invalid', 'Min 3 chars.');
                return;
            }
            setValidationState(createUsername, icon, msg, 'loading');
            
            createTimeout = setTimeout(() => {
                checkAvailability('username', val, 0, (data) => {
                    if (!data) return;
                    if (data.available) setValidationState(createUsername, icon, msg, 'valid', 'Available');
                    else setValidationState(createUsername, icon, msg, 'invalid', data.message);
                });
            }, 500);
        });
    }

    if (createEmail) {
        createEmail.addEventListener('input', () => {
            clearTimeout(createTimeout);
            const val = createEmail.value.trim();
            const icon = document.getElementById('create_email_icon');
            const msg = document.getElementById('create_email_msg');

            if (!val.includes('@')) {
                setValidationState(createEmail, icon, msg, 'invalid', 'Invalid email.');
                return;
            }
            setValidationState(createEmail, icon, msg, 'loading');

            createTimeout = setTimeout(() => {
                checkAvailability('email', val, 0, (data) => {
                    if (!data) return;
                    if (data.available) setValidationState(createEmail, icon, msg, 'valid', 'Available');
                    else setValidationState(createEmail, icon, msg, 'invalid', data.message);
                });
            }, 500);
        });
    }

    // EDIT MODAL LOGIC
    let editTimeout;
    window.openEditModal = function(user) {
        document.getElementById('edit_user_id').value = user.user_id;
        document.getElementById('edit_first_name').value = user.first_name;
        document.getElementById('edit_last_name').value = user.last_name;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_purok_id').value = user.purok_id || '';

        const uInput = document.getElementById('edit_username');
        const eInput = document.getElementById('edit_email');
        uInput.classList.remove('is-valid', 'is-invalid');
        eInput.classList.remove('is-valid', 'is-invalid');
        document.getElementById('edit_username_icon').className = 'validation-icon';
        document.getElementById('edit_email_icon').className = 'validation-icon';
        document.getElementById('edit_username_msg').innerHTML = '';
        document.getElementById('edit_email_msg').innerHTML = '';

        document.getElementById('editModal').style.display = 'flex';
    };

    window.closeEditModal = function() {
        document.getElementById('editModal').style.display = 'none';
    };

    const editUsername = document.getElementById('edit_username');
    const editEmail = document.getElementById('edit_email');

    if (editUsername) {
        editUsername.addEventListener('input', () => {
            clearTimeout(editTimeout);
            const val = editUsername.value.trim();
            const excludeId = document.getElementById('edit_user_id').value;
            const icon = document.getElementById('edit_username_icon');
            const msg = document.getElementById('edit_username_msg');

            if (val.length < 3) {
                setValidationState(editUsername, icon, msg, 'invalid', 'Min 3 chars.');
                return;
            }
            setValidationState(editUsername, icon, msg, 'loading');

            editTimeout = setTimeout(() => {
                checkAvailability('username', val, excludeId, (data) => {
                    if (!data) return;
                    if (data.available) setValidationState(editUsername, icon, msg, 'valid', 'Available');
                    else setValidationState(editUsername, icon, msg, 'invalid', data.message);
                });
            }, 500);
        });
    }

    if (editEmail) {
        editEmail.addEventListener('input', () => {
            clearTimeout(editTimeout);
            const val = editEmail.value.trim();
            const excludeId = document.getElementById('edit_user_id').value;
            const icon = document.getElementById('edit_email_icon');
            const msg = document.getElementById('edit_email_msg');

            if (!val.includes('@')) {
                setValidationState(editEmail, icon, msg, 'invalid', 'Invalid email.');
                return;
            }
            setValidationState(editEmail, icon, msg, 'loading');

            editTimeout = setTimeout(() => {
                checkAvailability('email', val, excludeId, (data) => {
                    if (!data) return;
                    if (data.available) setValidationState(editEmail, icon, msg, 'valid', 'Available');
                    else setValidationState(editEmail, icon, msg, 'invalid', data.message);
                });
            }, 500);
        });
    }

    // Prevent form submissions if invalid
    const createForm = document.getElementById('createForm');
    if (createForm) {
        createForm.addEventListener('submit', (e) => {
            if (createUsername.classList.contains('is-invalid') || createEmail.classList.contains('is-invalid')) {
                e.preventDefault();
                alert('Please fix the duplicate errors before creating the account.');
            }
        });
    }

    const editForm = document.getElementById('editForm');
    if (editForm) {
        editForm.addEventListener('submit', (e) => {
            if (editUsername.classList.contains('is-invalid') || editEmail.classList.contains('is-invalid')) {
                e.preventDefault();
                alert('Please fix the duplicate errors before saving.');
            }
        });
    }

    const modal = document.getElementById('editModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });
    }
});
function openModal(mode, data = null) {
    const modal = document.getElementById('reportModal');
    const form = document.getElementById('reportForm');
    const title = document.getElementById('modalTitle');
    const op = document.getElementById('formOp');
    const id = document.getElementById('formId');
    const submitBtn = document.getElementById('formSubmitBtn');
    const photoText = document.getElementById('currentPhotoText');

    form.reset(); // Clear previous inputs

    if (mode === 'create') {
        title.textContent = 'Submit New Report';
        op.value = 'create';
        id.value = '';
        submitBtn.textContent = 'Submit Report';
        photoText.style.display = 'none';
        document.getElementById('formPriority').value = 'normal'; // Default
    } else if (mode === 'edit' && data) {
        title.textContent = 'Edit Report';
        op.value = 'update';
        id.value = data.report_id;
        submitBtn.textContent = 'Save Changes';

        // Populate fields
        document.getElementById('formCategory').value = data.category_id;
        document.getElementById('formPriority').value = data.priority || 'normal';
        document.getElementById('formPurok').value = data.purok_id;
        document.getElementById('formStreet').value = data.street || '';
        document.getElementById('formLandmark').value = data.landmark || '';
        document.getElementById('formMap').value = data.map_link || '';
        document.getElementById('formDesc').value = data.description;

        // Show existing photo note if applicable (requires fetching attachments or just a general note)
        photoText.textContent = 'Uploading a new photo will add it as additional evidence.';
        photoText.style.display = 'block';
    }

    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('reportModal').style.display = 'none';
}

document.getElementById('reportModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
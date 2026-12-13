function editLocation(data) {
    // Update UI to Edit Mode
    document.getElementById('formTitle').textContent = 'Edit Location';
    document.getElementById('formOp').value = 'update';
    document.getElementById('formId').value = data.location_id;

    // Populate form fields
    document.getElementById('formName').value = data.name;
    document.getElementById('formPurok').value = data.purok_id;
    document.getElementById('formType').value = data.location_type;
    document.getElementById('formAddress').value = data.address_details || '';
    document.getElementById('formHours').value = data.operating_hours || '';
    document.getElementById('formMapLink').value = data.map_link || ''; // NEW

    document.getElementById('submitBtn').textContent = 'Save Changes';
    document.getElementById('cancelBtn').style.display = 'block';

    document.getElementById('formCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetForm() {
    // Reset form to Create Mode
    document.getElementById('locationForm').reset();
    document.getElementById('formTitle').textContent = 'Add New Location';
    document.getElementById('formOp').value = 'create';
    document.getElementById('formId').value = '';

    // Reset Buttons
    document.getElementById('submitBtn').textContent = 'Add Location';
    document.getElementById('cancelBtn').style.display = 'none';
}
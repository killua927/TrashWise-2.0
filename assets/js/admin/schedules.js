document.addEventListener('DOMContentLoaded', () => {
    // We don't need much JS here as the form works normally, 
    // but we need the edit function to populate the sidebar form.
});

function editSchedule(data) {
    // Change form title and hidden fields
    document.getElementById('formTitle').textContent = 'Edit Schedule';
    document.getElementById('formOp').value = 'update';
    document.getElementById('formId').value = data.schedule_id;
    
    // Populate fields
    document.getElementById('formPurok').value = data.purok_id;
    document.getElementById('formDay').value = data.day_of_week;
    document.getElementById('formTime').value = data.time_slot;
    document.getElementById('formWaste').value = data.waste_type;
    document.getElementById('formNotes').value = data.notes || '';

    // Update UI buttons
    document.getElementById('submitBtn').textContent = 'Save Changes';
    document.getElementById('cancelBtn').style.display = 'block';

    // Scroll to form on mobile
    const formCard = document.getElementById('formCard');
    formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetForm() {
    document.getElementById('scheduleForm').reset();
    document.getElementById('formTitle').textContent = 'Add New Schedule';
    document.getElementById('formOp').value = 'create';
    document.getElementById('formId').value = '';
    
    document.getElementById('submitBtn').textContent = 'Add Schedule';
    document.getElementById('cancelBtn').style.display = 'none';
}
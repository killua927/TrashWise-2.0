function editSchedule(data) {
    document.getElementById('formTitle').textContent = 'Edit Schedule';
    document.getElementById('formOp').value = 'update';
    document.getElementById('formId').value = data.schedule_id;
    document.getElementById('formPurok').value = data.purok_id;
    document.getElementById('formDay').value = data.day_of_week;
    document.getElementById('formTime').value = data.time_slot;
    document.getElementById('formWaste').value = data.waste_type;
    document.getElementById('formNotes').value = data.notes || '';
    document.getElementById('submitBtn').textContent = 'Save Changes';
    document.getElementById('cancelBtn').style.display = 'block';
    document.getElementById('formCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
}
function resetForm() {
    document.getElementById('scheduleForm').reset();
    document.getElementById('formTitle').textContent = 'Add New Schedule';
    document.getElementById('formOp').value = 'create';
    document.getElementById('formId').value = '';
    document.getElementById('submitBtn').textContent = 'Add Schedule';
    document.getElementById('cancelBtn').style.display = 'none';
}
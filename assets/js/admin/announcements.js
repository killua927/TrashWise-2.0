function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'New Announcement';
    document.getElementById('formOp').value = 'create';
    document.getElementById('formId').value = '';
    document.getElementById('formTitle').value = '';
    document.getElementById('formContent').value = '';
    document.getElementById('formPublish').value = new Date().toISOString().slice(0, 16);
    document.getElementById('formExpires').value = '';
    document.getElementById('formIsPublished').checked = true;
    document.getElementById('announcementModal').style.display = 'flex';
}

function openEditModal(data) {
    document.getElementById('modalTitle').textContent = 'Edit Announcement';
    document.getElementById('formOp').value = 'update';
    document.getElementById('formId').value = data.announcement_id;
    document.getElementById('formTitle').value = data.title;
    document.getElementById('formContent').value = data.content;
    
    // Format Dates for datetime-local input
    if (data.publish_at) {
        document.getElementById('formPublish').value = data.publish_at.replace(' ', 'T').slice(0, 16);
    }
    if (data.expires_at) {
        document.getElementById('formExpires').value = data.expires_at.replace(' ', 'T').slice(0, 16);
    } else {
        document.getElementById('formExpires').value = '';
    }
    
    document.getElementById('formIsPublished').checked = data.is_published == 1;
    document.getElementById('announcementModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('announcementModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('announcementModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
function openModal(mode, data = null) {
    const modal = document.getElementById('announcementModal');
    const title = document.getElementById('modalTitle');
    const op = document.getElementById('formOp');
    const id = document.getElementById('formId');
    
    document.getElementById('announcementForm').reset();

    if (mode === 'create') {
        title.textContent = 'New Announcement';
        op.value = 'create';
        id.value = '';
        document.getElementById('formPublish').value = new Date().toISOString().slice(0, 16);
        document.getElementById('formIsPublished').checked = true;
    } else if (mode === 'edit' && data) {
        title.textContent = 'Edit Announcement';
        op.value = 'update';
        id.value = data.announcement_id;
        document.getElementById('formTitle').value = data.title;
        document.getElementById('formContent').value = data.content;
        if (data.publish_at) document.getElementById('formPublish').value = data.publish_at.replace(' ', 'T').slice(0, 16);
        if (data.expires_at) document.getElementById('formExpires').value = data.expires_at.replace(' ', 'T').slice(0, 16);
        document.getElementById('formIsPublished').checked = data.is_published == 1;
    }
    
    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('announcementModal').style.display = 'none';
}

document.getElementById('announcementModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
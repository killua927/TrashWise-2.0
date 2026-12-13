function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.style.display = 'none');
    
    document.getElementById('tab-' + tab).style.display = 'block';
    event.target.classList.add('active');
}

function openRevertModal(id, ref) {
    document.getElementById('revertId').value = id;
    document.getElementById('revertRef').textContent = ref;
    document.getElementById('revertModal').style.display = 'flex';
}

function closeRevertModal() {
    document.getElementById('revertModal').style.display = 'none';
}
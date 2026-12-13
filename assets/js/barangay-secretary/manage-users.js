function openEditModal(user) {
    document.getElementById('edit_id').value = user.user_id;
    document.getElementById('edit_fname').value = user.first_name;
    document.getElementById('edit_lname').value = user.last_name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_purok').value = user.purok_id || '';
    document.getElementById('editModal').style.display = 'flex';
}
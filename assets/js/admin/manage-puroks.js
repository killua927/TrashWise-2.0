// We need to fetch the Secretary and Residents dynamically when opening details.
// To avoid an extra AJAX request, we'll pass the basic Purok data via JSON,
// but we'll use a simple fetch to get the assigned users for that specific purok.

function viewPurokDetails(purok) {
    document.getElementById('mainPurokView').style.display = 'none';
    document.getElementById('purokDetailView').style.display = 'block';
    
    document.getElementById('dt_purok_name').textContent = purok.name;
    document.getElementById('dt_purok_id_input').value = purok.purok_id;
    
    const statusBadge = document.getElementById('dt_purok_status');
    statusBadge.textContent = purok.is_active == 1 ? 'Active' : 'Inactive';
    statusBadge.className = 'badge ' + (purok.is_active == 1 ? 'badge-success' : 'badge-danger');

    // Handle Map Link
    const mapLink = document.getElementById('dt_map_link');
    const noMap = document.getElementById('dt_no_map');
    const mapInput = document.getElementById('dt_map_link_input');
    
    if (purok.map_link && purok.map_link.trim() !== '') {
        mapLink.href = purok.map_link;
        mapLink.style.display = 'inline-block';
        noMap.style.display = 'none';
        mapInput.value = purok.map_link;
    } else {
        mapLink.style.display = 'none';
        noMap.style.display = 'block';
        mapInput.value = '';
    }

    // Fetch Personnel and Residents
    fetch(`/TrashWise-2.0/api/get_purok_users.php?purok_id=${purok.purok_id}`)
        .then(res => res.json())
        .then(data => {
            const personnelDiv = document.getElementById('dt_personnel');
            const residentsDiv = document.getElementById('dt_residents');
            
            personnelDiv.innerHTML = '';
            residentsDiv.innerHTML = '';

            // Render Personnel
            if (data.personnel && data.personnel.length > 0) {
                data.personnel.forEach(user => {
                    personnelDiv.innerHTML += `
                        <div class="person-item">
                            <div class="person-avatar">${user.first_name[0]}${user.last_name[0]}</div>
                            <div class="person-info">
                                <strong>${user.first_name} ${user.last_name}</strong>
                                <small>${user.role_name}</small>
                            </div>
                        </div>
                    `;
                });
            } else {
                personnelDiv.innerHTML = '<p class="text-muted">No personnel assigned to this purok yet.</p>';
            }

            // Render Residents
            if (data.residents && data.residents.length > 0) {
                data.residents.forEach(user => {
                    residentsDiv.innerHTML += `
                        <div class="resident-item">
                            <div class="person-avatar" style="background:#e0f2fe; color:#0369a1;">${user.first_name[0]}${user.last_name[0]}</div>
                            <div class="person-info">
                                <strong>${user.first_name} ${user.last_name}</strong>
                                <small>@${user.username} • ${user.email}</small>
                            </div>
                        </div>
                    `;
                });
            } else {
                residentsDiv.innerHTML = '<p class="text-muted">No residents registered in this purok yet.</p>';
            }
        })
        .catch(err => console.error(err));
}

function closePurokDetails() {
    document.getElementById('purokDetailView').style.display = 'none';
    document.getElementById('mainPurokView').style.display = 'block';
}
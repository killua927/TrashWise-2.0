function openRequestModal(rq) {
    document.getElementById('modal_ref').textContent = rq.reference_no;
    document.getElementById('modal_resident').textContent = rq.requester_name;
    document.getElementById('modal_service').textContent = rq.category_name;
    document.getElementById('modal_desc').textContent = rq.description;
    document.getElementById('modal_loc').textContent = (rq.purok_name || '') + ' ' + (rq.street || '');

    // Map Link
    const mapWrap = document.getElementById('modal_map_wrap');
    const mapLink = document.getElementById('modal_map_link');
    if (rq.map_link) {
        mapLink.href = rq.map_link;
        mapWrap.style.display = 'block';
    } else {
        mapWrap.style.display = 'none';
    }

    // Fetch Photo Evidence
    const gallery = document.getElementById('modal_photos_gallery');
    gallery.innerHTML = '<span style="color:var(--gray-500); font-size:0.85rem;">Loading photos...</span>';
    fetch(`/TrashWise-2.0/api/get_request_attachments.php?request_id=${rq.request_id}`)
        .then(res => res.json())
        .then(data => {
            gallery.innerHTML = '';
            if (data.success && data.files.length > 0) {
                data.files.forEach(path => {
                    gallery.innerHTML += `<a href="/TrashWise-2.0/assets/images/${path}" target="_blank"><img src="/TrashWise-2.0/assets/images/${path}" style="width:80px; height:80px; object-fit:cover; border-radius:6px; border:1px solid var(--gray-300);"></a>`;
                });
            } else {
                gallery.innerHTML = '<span style="color:var(--gray-500); font-size:0.85rem;">No photos attached.</span>';
            }
        })
        .catch(() => {
            gallery.innerHTML = '<span style="color:var(--red-500); font-size:0.85rem;">Failed to load photos.</span>';
        });

    document.getElementById('modal_pay_status').textContent = rq.payment_status.replace('_', ' ');
    document.getElementById('modal_pay_amount').textContent = rq.payment_amount ? '₱' + parseFloat(rq.payment_amount).toFixed(2) : 'Not set';
    document.getElementById('modal_txn_ref').textContent = rq.transaction_ref || 'N/A';

    document.getElementById('formConfirm').style.display = 'none';
    document.getElementById('formProgress').style.display = 'none';
    document.getElementById('statusNotice').style.display = 'none';

    if (rq.status === 'submitted' || rq.status === 'under_review') {
        document.getElementById('formConfirm').style.display = 'block';
        document.getElementById('confirm_id').value = rq.request_id;
    } else if (rq.status === 'ready_for_collection' || rq.status === 'scheduled' || rq.status === 'in_progress') {
        document.getElementById('formProgress').style.display = 'block';
        document.getElementById('progress_id').value = rq.request_id;
    } else if (rq.status === 'collected') {
        document.getElementById('statusNotice').style.display = 'block';
        document.getElementById('statusNotice').textContent = 'Collection marked as collected. Waiting for Resident to confirm completion.';
    } else if (rq.status === 'completed') {
        document.getElementById('statusNotice').style.display = 'block';
        document.getElementById('statusNotice').textContent = 'Request completed by Resident.';
    } else if (rq.status === 'rejected') {
        document.getElementById('statusNotice').style.display = 'block';
        document.getElementById('statusNotice').textContent = 'Request was rejected. Reason: ' + (rq.rejection_reason || 'N/A');
    }

    document.getElementById('requestModal').style.display = 'flex';
}

function closeRequestModal() {
    document.getElementById('requestModal').style.display = 'none';
}

document.getElementById('requestModal').addEventListener('click', function(e) {
    if (e.target === this) closeRequestModal();
});
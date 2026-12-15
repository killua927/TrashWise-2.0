function openRequestModal(rq) {
    // Populate info
    document.getElementById('modal_ref').textContent = rq.reference_no;
    document.getElementById('modal_resident').textContent = rq.requester_name;
    document.getElementById('modal_service').textContent = rq.category_name;
    document.getElementById('modal_desc').textContent = rq.description;
    document.getElementById('modal_loc').textContent = (rq.purok_name || '') + ' ' + (rq.street || '');

    // Payment
    document.getElementById('modal_pay_status').textContent = rq.payment_status.replace('_', ' ');
    document.getElementById('modal_pay_amount').textContent = rq.payment_amount ? '₱' + parseFloat(rq.payment_amount).toFixed(2) : 'Not set';
    document.getElementById('modal_txn_ref').textContent = rq.transaction_ref || 'N/A';

    // Hide all forms initially
    document.getElementById('formConfirm').style.display = 'none';
    document.getElementById('formProgress').style.display = 'none';
    document.getElementById('statusNotice').style.display = 'none';

    // Show appropriate form based on status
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

// Close modal on outside click
document.getElementById('requestModal').addEventListener('click', function(e) {
    if (e.target === this) closeRequestModal();
});
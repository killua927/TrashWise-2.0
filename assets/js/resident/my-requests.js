let activeRequest = null;

function openGCashModal(rq) {
    activeRequest = rq;
    document.getElementById('gcash_amount').textContent = '₱' + parseFloat(rq.payment_amount).toFixed(2);
    document.getElementById('gcash_req_ref').textContent = rq.reference_no;
    document.getElementById('gcash_service').textContent = rq.category_name;

    document.getElementById('gcashStep1').style.display = 'block';
    document.getElementById('gcashStepSuccess').style.display = 'none';
    document.getElementById('confirmGcashBtn').disabled = false;

    document.getElementById('gcashModal').style.display = 'flex';
}

function closeGCashModal() {
    document.getElementById('gcashModal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', () => {
    const confirmBtn = document.getElementById('confirmGcashBtn');
    if (!confirmBtn) return;

    confirmBtn.addEventListener('click', function() {
        if (!activeRequest) return;
        this.disabled = true;

        // Safely grab the CSRF token from the hidden input we added
        const csrfInput = document.getElementById('globalCsrfToken');
        const csrfToken = csrfInput ? csrfInput.value : '';

        if (!csrfToken) {
            alert('Session error: CSRF token missing. Please refresh the page.');
            this.disabled = false;
            return;
        }

        const formData = new FormData();
        formData.append('request_id', activeRequest.request_id);
        formData.append('csrf_token', csrfToken);

        // Fetch immediately - no artificial loading delay
        fetch('/TrashWise-2.0/api/process_gcash_payment.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('gcashStep1').style.display = 'none';
                document.getElementById('receipt_amount').textContent = '₱' + data.amount;
                document.getElementById('receipt_req_ref').textContent = data.request_ref;
                document.getElementById('receipt_txn_ref').textContent = data.transaction_ref;
                document.getElementById('receipt_date').textContent = data.paid_at;
                document.getElementById('gcashStepSuccess').style.display = 'block';
            } else {
                alert('Payment Error: ' + (data.error || 'Unknown error'));
                this.disabled = false;
            }
        })
        .catch(() => {
            alert('Connection error. Please try again.');
            this.disabled = false;
        });
    });
});
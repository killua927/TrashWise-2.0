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
    const successStep = document.getElementById('gcashStepSuccess');
    if (successStep && successStep.style.display === 'block') {
        location.reload();
    } else {
        document.getElementById('gcashModal').style.display = 'none';
    }
}

function openEditRequestModal(rq) {
    document.getElementById('edit_req_id').value = rq.request_id;
    document.getElementById('edit_description').value = rq.description || '';
    document.getElementById('edit_street').value = rq.street || '';
    document.getElementById('edit_landmark').value = rq.landmark || '';
    document.getElementById('edit_quantity').value = rq.quantity || '';
    document.getElementById('edit_map_link').value = rq.map_link || '';
    document.getElementById('editRequestModal').style.display = 'flex';
}

document.addEventListener('DOMContentLoaded', () => {
    const confirmBtn = document.getElementById('confirmGcashBtn');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            if (!activeRequest) return;
            this.disabled = true;

            const csrfInput = document.getElementById('globalCsrfToken');
            const csrfToken = csrfInput ? csrfInput.value : '';

            if (!csrfToken) {
                alert('Session expired. Please refresh.');
                this.disabled = false;
                return;
            }

            const formData = new FormData();
            formData.append('request_id', activeRequest.request_id);
            formData.append('csrf_token', csrfToken);

            fetch('/TrashWise-2.0/api/process_gcash_payment.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(async res => {
                const text = await res.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Non-JSON response:', text);
                    throw new Error('Server returned invalid response');
                }
            })
            .then(data => {
                if (data.success) {
                    document.getElementById('gcashStep1').style.display = 'none';
                    document.getElementById('receipt_amount').textContent = '₱' + data.amount;
                    document.getElementById('receipt_req_ref').textContent = data.request_ref;
                    document.getElementById('receipt_txn_ref').textContent = data.transaction_ref;
                    document.getElementById('receipt_date').textContent = data.paid_at;
                    document.getElementById('gcashStepSuccess').style.display = 'block';
                } else {
                    alert('Payment Error: ' + (data.error || 'Unknown'));
                    this.disabled = false;
                }
            })
            .catch(err => {
                console.error('Payment fetch error:', err);
                alert('Payment could not be processed. Please try again.');
                this.disabled = false;
            });
        });
    }
});
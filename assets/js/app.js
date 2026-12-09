// Cemetery Reservation System — App JS

// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 5000);
    });

    // Confirm dangerous actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // Auto-calculate balance preview in reservation form
    const totalInput = document.getElementById('total_amount');
    const paidInput  = document.getElementById('amount_paid');
    const balanceEl  = document.getElementById('balance_preview');

    function updateBalance() {
        if (!totalInput || !paidInput || !balanceEl) return;
        const total = parseFloat(totalInput.value) || 0;
        const paid  = parseFloat(paidInput.value)  || 0;
        balanceEl.textContent = '₱ ' + (total - paid).toLocaleString('en-PH', { minimumFractionDigits: 2 });
    }

    if (totalInput) totalInput.addEventListener('input', updateBalance);
    if (paidInput)  paidInput.addEventListener('input', updateBalance);
    updateBalance();
});
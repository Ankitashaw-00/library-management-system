// js/script.js — LibraryMS Client-side Scripts
// Author: Surojit Singha

document.addEventListener('DOMContentLoaded', function () {

    // ── Auto-dismiss alerts after 4 seconds ──────────────────
    const alerts = document.querySelectorAll('.alert.auto-dismiss');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 4000);
    });

    // ── Live search filter for tables ────────────────────────
    const searchInput = document.getElementById('liveSearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            const query = this.value.toLowerCase().trim();
            const rows  = document.querySelectorAll('table tbody tr');
            rows.forEach(function (row) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }

    // ── Confirm delete / action dialogs ──────────────────────
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Are you sure?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // ── Character counter for textareas ──────────────────────
    document.querySelectorAll('textarea[maxlength]').forEach(function (ta) {
        const max     = parseInt(ta.getAttribute('maxlength'));
        const counter = document.createElement('small');
        counter.className = 'text-muted float-end';
        ta.parentNode.insertBefore(counter, ta.nextSibling);
        function update() { counter.textContent = ta.value.length + ' / ' + max; }
        ta.addEventListener('input', update);
        update();
    });

    // ── Due date minimum = today on issue form ────────────────
    const dueDateInput = document.getElementById('due_date');
    if (dueDateInput) {
        const today = new Date().toISOString().split('T')[0];
        dueDateInput.setAttribute('min', today);
        if (!dueDateInput.value) {
            // Default: 14 days from today
            const def = new Date();
            def.setDate(def.getDate() + 14);
            dueDateInput.value = def.toISOString().split('T')[0];
        }
    }

    // ── Sidebar active link highlight ─────────────────────────
    const currentPath = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(function (link) {
        const href = link.getAttribute('href');
        if (href && href.includes(currentPath) && currentPath !== '') {
            link.classList.add('active');
        }
    });

    // ── Tooltip init ─────────────────────────────────────────
    const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipEls.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    // ── Fine calculator (return book page) ───────────────────
    const returnDateEl = document.getElementById('return_date');
    const dueDateEl    = document.getElementById('due_date_display');
    const fineEl       = document.getElementById('fine_display');
    if (returnDateEl && dueDateEl && fineEl) {
        function calcFine() {
            const due    = new Date(dueDateEl.textContent.trim());
            const ret    = new Date(returnDateEl.value);
            if (isNaN(due) || isNaN(ret)) return;
            const diff   = Math.floor((ret - due) / (1000 * 60 * 60 * 24));
            const rate   = 1.00; // ₹1 per day
            const fine   = diff > 0 ? (diff * rate).toFixed(2) : '0.00';
            fineEl.textContent = '₹' + fine + (diff > 0 ? ' (' + diff + ' days overdue)' : ' (no fine)');
            fineEl.className = diff > 0 ? 'fw-bold text-danger' : 'fw-bold text-success';
            const fineInput = document.getElementById('fine_input');
            if (fineInput) fineInput.value = fine;
        }
        returnDateEl.addEventListener('change', calcFine);
        calcFine(); // Calculate immediately on page load
    }

    // ── Print button ─────────────────────────────────────────
    document.querySelectorAll('[data-action="print"]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

});

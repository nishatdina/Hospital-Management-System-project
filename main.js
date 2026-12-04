/* ============================================================
   Hospital Management System - Interactions
   ============================================================ */
(function () {
    'use strict';

    /* ---------- Sidebar toggle (mobile / overlay) ---------- */
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }
    if (toggle && sidebar && backdrop) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', closeSidebar);
    }

    /* ---------- Auto-dismiss flash alerts ---------- */
    document.querySelectorAll('.flash-container .alert').forEach(function (el) {
        setTimeout(function () {
            var bs = window.bootstrap ? window.bootstrap.Alert.getOrCreateInstance(el) : null;
            if (bs) bs.close();
        }, 5000);
    });

    /* ---------- Animated stat counters ---------- */
    function animateCounters() {
        document.querySelectorAll('[data-count]').forEach(function (el) {
            if (el.dataset.counted) return;
            var target = parseFloat(el.dataset.count);
            if (isNaN(target)) return;
            el.dataset.counted = '1';
            var duration = 1100, start = performance.now();
            var isMoney = el.dataset.money === '1';
            function tick(now) {
                var p = Math.min((now - start) / duration, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                var val = target * eased;
                el.textContent = isMoney
                    ? '$' + val.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                    : Math.round(val).toLocaleString();
                if (p < 1) requestAnimationFrame(tick);
                else el.textContent = isMoney
                    ? '$' + target.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                    : Math.round(target).toLocaleString();
            }
            requestAnimationFrame(tick);
        });
    }
    if (document.readyState !== 'loading') animateCounters();
    else document.addEventListener('DOMContentLoaded', animateCounters);

    /* ---------- Generic delete confirmation modal ---------- */
    function buildDeleteModal() {
        var existing = document.getElementById('deleteModal');
        if (existing) return existing;
        var wrap = document.createElement('div');
        wrap.innerHTML =
            '<div class="modal fade" id="deleteModal" tabindex="-1">' +
            '  <div class="modal-dialog modal-dialog-centered">' +
            '    <div class="modal-content border-0 shadow">' +
            '      <div class="modal-body text-center p-4">' +
            '        <div class="display-6 text-danger mb-2"><i class="fas fa-triangle-exclamation"></i></div>' +
            '        <h5 class="fw-bold" id="deleteModalTitle">Confirm Deletion</h5>' +
            '        <p class="text-muted mb-4" id="deleteModalBody">Are you sure?</p>' +
            '        <form id="deleteModalForm" method="post" action="">' + csrfInput() + '</form>' +
            '        <div class="d-flex gap-2 justify-content-center">' +
            '          <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>' +
            '          <button type="submit" form="deleteModalForm" class="btn btn-danger px-4"><i class="fas fa-trash me-1"></i>Delete</button>' +
            '        </div>' +
            '      </div>' +
            '    </div>' +
            '  </div>' +
            '</div>';
        document.body.appendChild(wrap.firstElementChild);
        return document.getElementById('deleteModal');
    }
    function csrfInput() {
        var m = document.querySelector('meta[name="csrf-token"]');
        if (!m) return '';
        return '<input type="hidden" name="csrf_token" value="' + m.getAttribute('content') + '">';
    }
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-delete-url]');
        if (!btn) return;
        ev.preventDefault();
        var modal = buildDeleteModal();
        document.getElementById('deleteModalBody').textContent =
            (btn.dataset.deleteMessage || 'Are you sure you want to delete') +
            (btn.dataset.deleteName ? ' "' + btn.dataset.deleteName + '"?' : '?');
        document.getElementById('deleteModalForm').action = btn.dataset.deleteUrl;
        var bsi = window.bootstrap.Modal.getOrCreateInstance(modal);
        bsi.show();
    });

    /* ---------- Table live filter (client-side quick filter) ---------- */
    document.querySelectorAll('[data-table-filter]').forEach(function (input) {
        var sel = input.dataset.tableFilter;
        input.addEventListener('input', function () {
            var term = input.value.toLowerCase().trim();
            document.querySelectorAll(sel + ' tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(term) > -1 ? '' : 'none';
            });
        });
    });

    /* ---------- Global quick search (topbar) ---------- */
    var search = document.getElementById('globalSearch');
    var results = document.getElementById('searchResults');
    if (search && results) {
        var timer = null;
        search.addEventListener('input', function () {
            clearTimeout(timer);
            var q = search.value.trim();
            if (q.length < 2) { results.classList.remove('show'); return; }
            timer = setTimeout(function () {
                fetch((window.HMS_BASE || '') + '/search.php?q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); })
                    .then(function (data) { renderResults(data, q); })
                    .catch(function () { results.classList.remove('show'); });
            }, 220);
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.topbar-search')) results.classList.remove('show');
        });
        search.addEventListener('focus', function () {
            if (results.innerHTML.trim()) results.classList.add('show');
        });
    }
    function renderResults(data, q) {
        var html = '';
        if (data.patients && data.patients.length) {
            html += '<div class="res-group"><div class="res-title">Patients</div>';
            data.patients.forEach(function (p) {
                html += '<a class="res-item" href="' + (window.HMS_BASE || '') + '/modules/patients/view.php?id=' + p.id + '"><i class="fas fa-user-injured"></i>' + esc(p.name) + ' <small class="text-muted">(' + esc(p.code) + ')</small></a>';
            });
            html += '</div>';
        }
        if (data.doctors && data.doctors.length) {
            html += '<div class="res-group"><div class="res-title">Doctors</div>';
            data.doctors.forEach(function (d) {
                html += '<a class="res-item" href="' + (window.HMS_BASE || '') + '/modules/doctors/view.php?id=' + d.id + '"><i class="fas fa-user-doctor"></i>' + esc(d.name) + ' <small class="text-muted">(' + esc(d.specialization) + ')</small></a>';
            });
            html += '</div>';
        }
        if (!html) html = '<div class="res-empty">No matches for "' + esc(q) + '"</div>';
        results.innerHTML = html;
        results.classList.add('show');
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    /* ---------- Auto-recalc for billing form ---------- */
    window.recalcBill = function () {
        var get = function (id) { var el = document.getElementById(id); return el ? parseFloat(el.value) || 0 : 0; };
        var cons = get('consultation_fee'), treat = get('treatment_charges'), med = get('medicine_charges'), disc = get('discount');
        var total = cons + treat + med;
        var final = Math.max(0, total - disc);
        var tEl = document.getElementById('total_amount'), fEl = document.getElementById('final_amount');
        if (tEl) tEl.value = total.toFixed(2);
        if (fEl) fEl.value = final.toFixed(2);
        var sumEl = document.getElementById('billSummary');
        if (sumEl) sumEl.textContent = '$' + final.toFixed(2);
    };

    /* ---------- Print helpers ---------- */
    window.printArea = function (id) {
        var el = document.getElementById(id);
        if (!el) { window.print(); return; }
        var w = window.open('', '_blank');
        w.document.write('<html><head><title>Print</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet"></head><body style="padding:30px;">' + el.innerHTML + '</body></html>');
        w.document.close();
        w.focus();
        setTimeout(function () { w.print(); w.close(); }, 350);
    };

    /* ---------- Inject CSRF meta + base url for JS ---------- */
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta) {
        meta = document.createElement('meta');
        meta.setAttribute('name', 'csrf-token');
        var t = document.querySelector('input[name="csrf_token"]');
        if (t) meta.setAttribute('content', t.value);
        document.head.appendChild(meta);
    }
    window.HMS_BASE = (window.HMS_BASE || document.body.getAttribute('data-base') || '');
})();

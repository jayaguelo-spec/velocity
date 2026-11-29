/**
 * js/admin_tabs.js — sidebar tab navigation for admin.php
 *
 * Handles tab switching (Dashboard / Manage Fleet / Manage Bookings)
 * via the sidebar nav links and the hash in the URL.
 * Also wires up the bike Add/Edit modal and alert dismissal.
 */
(function () {
    'use strict';

    /* ── Tab switching ── */

    var tabs    = ['dashboard', 'bikes', 'rentals'];
    var navLinks = document.querySelectorAll('.adm-nav-link[data-tab]');

    function activateTab(name) {
        if (tabs.indexOf(name) === -1) { name = 'dashboard'; }

        tabs.forEach(function (t) {
            var pane = document.getElementById('tab-' + t);
            if (pane) { pane.classList.toggle('active', t === name); }
        });

        navLinks.forEach(function (link) {
            link.classList.toggle('is-active', link.getAttribute('data-tab') === name);
        });

        window.scrollTo(0, 0);
    }

    // Load from hash on page open
    var initialHash = (window.location.hash || '').replace('#', '');
    activateTab(initialHash || 'dashboard');

    // Click on sidebar links
    navLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            var tab = link.getAttribute('data-tab');
            if (tab) {
                e.preventDefault();
                window.location.hash = '#' + tab;
                activateTab(tab);
            }
        });
    });

    // "View All Bookings" shortcut in overview tab
    var goRentals = document.getElementById('go-rentals-btn');
    if (goRentals) {
        goRentals.addEventListener('click', function (e) {
            e.preventDefault();
            window.location.hash = '#rentals';
            activateTab('rentals');
        });
    }

    /* ── Alert dismissal ── */

    document.querySelectorAll('.adm-alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alert = btn.closest('.adm-alert');
            if (alert) { alert.style.display = 'none'; }
        });
    });

    /* ── Bike modal ── */

    var modal        = document.getElementById('bike-modal');
    var modalTitle   = document.getElementById('bike-modal-action');
    var modalForm    = modal ? modal.querySelector('form') : null;
    var bikeId       = document.getElementById('bike-id');
    var statusGroup  = document.getElementById('bike-status-group');
    var submitBtn    = document.getElementById('bike-form-submit');

    function openModal(title, action) {
        modalTitle.textContent = title;
        if (modalForm) { modalForm.action = action; }
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
        if (modalForm) { modalForm.reset(); }
        if (bikeId) { bikeId.value = ''; }
        if (statusGroup) { statusGroup.classList.add('is-hidden'); }
    }

    // Open for Add
    var addBtn = document.getElementById('btn-add-bike-trigger');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            openModal('Add New Bike', 'api/manage_bike.php?action=create');
            if (submitBtn) { submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Bike Details'; }
        });
    }

    // Open for Edit
    document.querySelectorAll('.btn-edit-bike').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal('Edit Bike', 'api/manage_bike.php?action=update');
            if (bikeId) { bikeId.value = btn.dataset.id; }

            var nameEl  = document.getElementById('bike-name');
            var catEl   = document.getElementById('bike-category');
            var priceEl = document.getElementById('bike-price');
            var descEl  = document.getElementById('bike-description');
            var statEl  = document.getElementById('bike-status');

            if (nameEl)  { nameEl.value  = btn.dataset.name  || ''; }
            if (catEl)   { catEl.value   = btn.dataset.category || ''; }
            if (priceEl) { priceEl.value = btn.dataset.price  || ''; }
            if (descEl)  { descEl.value  = btn.dataset.desc   || ''; }
            if (statEl)  { statEl.value  = btn.dataset.status || ''; }

            if (statusGroup) { statusGroup.classList.remove('is-hidden'); }
            if (submitBtn)   { submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Update Bike'; }
        });
    });

    // Close on X button
    var closeBtn = modal ? modal.querySelector('.adm-modal-close') : null;
    if (closeBtn) { closeBtn.addEventListener('click', closeModal); }

    // Close on backdrop click
    var backdrop = modal ? modal.querySelector('.adm-modal-backdrop') : null;
    if (backdrop) { backdrop.addEventListener('click', closeModal); }

    // Close on Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    // confirmDelete is already defined in app.js — no override needed.
})();

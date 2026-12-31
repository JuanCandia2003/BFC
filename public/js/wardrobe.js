/**
 * BFC v2.0 — Shared UI Helpers for Admin Panel, Bailarín Portal & Login
 */
(function () {
    'use strict';

    // Toast notification helper (creates container lazily if missing)
    window.showToast = function (message, type) {
        type = type || 'success';
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(function () {
            toast.remove();
        }, 3800);
    };

    // Modal helpers
    window.openModal = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('active');
        document.body.classList.add('no-scroll');
    };

    window.closeModal = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('active');
        if (!document.querySelector('.modal.active')) {
            document.body.classList.remove('no-scroll');
        }
    };

    // Password visibility toggle
    window.togglePasswordVisibility = function (inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            if (btn) btn.textContent = 'Ocultar';
        } else {
            input.type = 'password';
            if (btn) btn.textContent = 'Mostrar';
        }
    };

    // Sidebar mobile drawer helpers
    window.toggleSidebar = function (forceOpen) {
        const sidebar = document.getElementById('adminSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar) return;
        const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !sidebar.classList.contains('open');
        sidebar.classList.toggle('open', shouldOpen);
        if (backdrop) backdrop.classList.toggle('active', shouldOpen);
        document.body.classList.toggle('no-scroll', shouldOpen);
    };

    // Batch loan accordion toggle
    window.toggleLote = function (id) {
        const card = document.getElementById('lote-' + id);
        if (card) {
            card.classList.toggle('open');
        }
    };

    // Generic searchable list filter for dance/vestuario pickers
    window.filterPicker = function (inputEl, listId) {
        const query = (inputEl.value || '').trim().toLowerCase();
        const list = document.getElementById(listId);
        if (!list) return;
        const rows = list.querySelectorAll('[data-search]');
        rows.forEach(function (row) {
            const text = (row.getAttribute('data-search') || '').toLowerCase();
            row.style.display = text.indexOf(query) !== -1 ? '' : 'none';
        });
    };

    // Close modals & drawer on Escape or backdrop click
    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('modal')) {
            e.target.classList.remove('active');
            if (!document.querySelector('.modal.active')) {
                document.body.classList.remove('no-scroll');
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.active').forEach(function (m) {
                m.classList.remove('active');
            });
            window.toggleSidebar(false);
            document.body.classList.remove('no-scroll');
        }
    });

    // Confirmation helper for POST forms
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form && form.dataset && form.dataset.confirm) {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        }
    });

    // Render server-queued toasts after DOM ready
    document.addEventListener('DOMContentLoaded', function () {
        if (Array.isArray(window.BFC_TOASTS)) {
            window.BFC_TOASTS.forEach(function (item) {
                window.showToast(item.message, item.type || 'success');
            });
        }
    });
})();

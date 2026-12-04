/* SAJOSPS admin – confirmation modal, sidebar toggle, previews (no dependencies). */
(function () {
    'use strict';

    // ---------------------------------------------------------------------
    // Confirmation modal for forms marked with data-confirm.
    // The form's hidden "confirmed" input is set to 1 only after the user
    // confirms; the server refuses deletes without it.
    // ---------------------------------------------------------------------
    var modal = document.getElementById('confirm-modal');
    var pendingForm = null;
    var lastFocus = null;

    function openModal(form) {
        if (!modal) { return; }
        pendingForm = form;
        lastFocus = document.activeElement;
        document.getElementById('confirm-title').textContent = form.getAttribute('data-confirm-title') || 'Are you sure?';
        document.getElementById('confirm-message').textContent = form.getAttribute('data-confirm') || '';
        document.getElementById('confirm-ok').textContent = form.getAttribute('data-confirm-button') || 'Delete';
        modal.hidden = false;
        document.body.classList.add('modal-open');
        modal.querySelector('[data-modal-cancel].btn').focus();
    }
    function closeModal() {
        if (!modal) { return; }
        modal.hidden = true;
        document.body.classList.remove('modal-open');
        pendingForm = null;
        if (lastFocus) { lastFocus.focus(); }
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.hasAttribute('data-confirm') && !form.dataset.confirmed) {
            e.preventDefault();
            openModal(form);
        }
    });

    if (modal) {
        document.getElementById('confirm-ok').addEventListener('click', function () {
            if (!pendingForm) { return; }
            var form = pendingForm;
            var flag = form.querySelector('input[name="confirmed"]');
            if (flag) { flag.value = '1'; }
            form.dataset.confirmed = '1';
            modal.hidden = true;
            document.body.classList.remove('modal-open');
            form.submit();
        });
        modal.querySelectorAll('[data-modal-cancel]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });
        document.addEventListener('keydown', function (e) {
            if (modal.hidden) { return; }
            if (e.key === 'Escape') { closeModal(); }
            if (e.key === 'Tab') { // keep focus inside the dialog
                var f = modal.querySelectorAll('button');
                var first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    // ---------------------------------------------------------------------
    // Mobile sidebar
    // ---------------------------------------------------------------------
    var menuBtn = document.querySelector('.admin-menu-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = sidebar.classList.toggle('is-open');
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('is-open') && !sidebar.contains(e.target)) {
                sidebar.classList.remove('is-open');
                menuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // ---------------------------------------------------------------------
    // Image preview for file inputs with data-preview="imgId"
    // ---------------------------------------------------------------------
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = document.getElementById(input.getAttribute('data-preview'));
            if (img && input.files && input.files[0] && /^image\//.test(input.files[0].type)) {
                img.src = URL.createObjectURL(input.files[0]);
            }
        });
    });

    // Show / hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.querySelector('i').className = show ? 'far fa-eye-slash' : 'far fa-eye';
        });
    });

    // Dismissible alerts
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-dismiss-alert]');
        if (btn) { btn.closest('.alert').remove(); }
    });
})();

/* ============================================================
   NOVA TILES — Admin interactions
   ============================================================ */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        /* ---------- Mobile sidebar ---------- */
        const sidebar = document.getElementById('admin-sidebar');
        const openBtn = document.querySelector('[data-admin-menu]');
        const overlay = document.querySelector('[data-admin-overlay]');
        let previousFocus = null;

        function openMenu() {
            if (!sidebar) return;
            previousFocus = document.activeElement;
            sidebar.classList.add('is-open');
            if (overlay) overlay.hidden = false;
            document.body.classList.add('no-scroll');
            if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
        }

        function closeMenu() {
            if (!sidebar) return;
            sidebar.classList.remove('is-open');
            if (overlay) overlay.hidden = true;
            document.body.classList.remove('no-scroll');
            if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
            if (previousFocus && typeof previousFocus.focus === 'function') {
                previousFocus.focus();
            }
        }

        if (openBtn) {
            openBtn.addEventListener('click', openMenu);
        }

        if (overlay) {
            overlay.addEventListener('click', closeMenu);
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
                closeMenu();
            }
        });

        /* ---------- Confirm destructive actions ---------- */
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const message = form.getAttribute('data-confirm') || 'Are you sure?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        /* ---------- Flash dismiss ---------- */
        document.querySelectorAll('.admin-flash').forEach(function (flash) {
            const close = flash.querySelector('.admin-flash__close');
            const remove = function () {
                flash.classList.add('is-hiding');
                window.setTimeout(function () {
                    flash.remove();
                }, 320);
            };

            if (close) close.addEventListener('click', remove);
            window.setTimeout(function () {
                if (flash.isConnected) remove();
            }, 8000);
        });

        /* ---------- Drag-and-drop image previews ---------- */
        const previewMap = {
            'product-image': 'product-image-preview',
            'hero-image': 'hero-image-preview'
        };

        Object.keys(previewMap).forEach(function (inputId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewMap[inputId]);
            if (!input || !preview) return;

            input.addEventListener('change', function () {
                const file = input.files && input.files[0];
                if (!file || !file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = function (event) {
                    preview.src = String(event.target.result);
                };
                reader.readAsDataURL(file);
            });
        });

        /* ---------- Image removal toggles ---------- */
        document.querySelectorAll('[data-remove-image]').forEach(function (checkbox) {
            const targetId = checkbox.getAttribute('data-remove-image');
            const preview = document.getElementById(targetId);
            if (!preview) return;

            checkbox.addEventListener('change', function () {
                preview.style.opacity = checkbox.checked ? '0.25' : '1';
            });
        });
    });
})();

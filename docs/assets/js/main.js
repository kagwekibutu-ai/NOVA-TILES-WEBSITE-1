/* ============================================================
   NOVA TILES — Shared UI behaviour
   ============================================================ */

(function () {
    'use strict';

    const locks = new Set();

    function lockBody(name) {
        locks.add(name);
        document.body.classList.add('no-scroll');
    }

    function unlockBody(name) {
        locks.delete(name);
        if (locks.size === 0) {
            document.body.classList.remove('no-scroll');
        }
    }

    function trapFocus(container, event) {
        const focusable = container.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );
        if (!focusable.length) {
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function removeFlash(el) {
        el.classList.add('is-hiding');
        window.setTimeout(function () {
            el.remove();
        }, 320);
    }

    function toast(message, type) {
        type = type || 'success';
        let stack = document.querySelector('.flash-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'flash-stack container';
            const header = document.querySelector('.site-header');
            if (header) {
                header.insertAdjacentElement('afterend', stack);
            } else {
                document.body.prepend(stack);
            }
        }

        const el = document.createElement('div');
        el.className = 'flash flash--' + type;

        const text = document.createElement('span');
        text.textContent = message;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'flash__close';
        close.setAttribute('aria-label', 'Dismiss message');
        close.innerHTML = '&times;';
        close.addEventListener('click', function () {
            removeFlash(el);
        });

        el.appendChild(text);
        el.appendChild(close);
        stack.appendChild(el);

        window.setTimeout(function () {
            if (el.isConnected) {
                removeFlash(el);
            }
        }, 6500);
    }

    window.NovaUI = {
        lockBody: lockBody,
        unlockBody: unlockBody,
        trapFocus: trapFocus,
        toast: toast
    };

    document.addEventListener('DOMContentLoaded', function () {
        /* ---------- Sticky header shadow ---------- */
        const header = document.getElementById('site-header');
        if (header) {
            const onScroll = function () {
                header.classList.toggle('is-scrolled', window.scrollY > 8);
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }

        /* ---------- Flash messages ---------- */
        document.querySelectorAll('.flash').forEach(function (flash) {
            const close = flash.querySelector('.flash__close');
            if (close) {
                close.addEventListener('click', function () {
                    removeFlash(flash);
                });
            }
            window.setTimeout(function () {
                if (flash.isConnected) {
                    removeFlash(flash);
                }
            }, 8000);
        });

        /* ---------- Mobile menu ---------- */
        const menu = document.getElementById('mobile-menu');
        const menuOpen = document.querySelector('[data-menu-open]');
        const menuClose = document.querySelector('[data-menu-close]');
        let menuReturnFocus = null;

        function openMenu() {
            if (!menu) return;
            menuReturnFocus = document.activeElement;
            menu.hidden = false;
            lockBody('menu');
            if (menuOpen) menuOpen.setAttribute('aria-expanded', 'true');
            const close = menu.querySelector('[data-menu-close]');
            if (close) close.focus();
        }

        function closeMenu() {
            if (!menu) return;
            menu.hidden = true;
            unlockBody('menu');
            if (menuOpen) menuOpen.setAttribute('aria-expanded', 'false');
            if (menuReturnFocus && typeof menuReturnFocus.focus === 'function') {
                menuReturnFocus.focus();
            }
        }

        if (menuOpen) {
            menuOpen.addEventListener('click', openMenu);
        }
        if (menuClose) {
            menuClose.addEventListener('click', closeMenu);
        }

        /* ---------- Product dropdown ---------- */
        const dropdowns = document.querySelectorAll('[data-dropdown]');

        dropdowns.forEach(function (dropdown) {
            const toggle = dropdown.querySelector('.nav-dropdown__toggle');
            if (!toggle) return;

            toggle.addEventListener('click', function () {
                const isOpen = dropdown.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            dropdown.addEventListener('mouseleave', function () {
                dropdown.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });

        document.addEventListener('click', function (event) {
            dropdowns.forEach(function (dropdown) {
                if (!dropdown.classList.contains('is-open')) return;
                if (!dropdown.contains(event.target)) {
                    dropdown.classList.remove('is-open');
                    const toggle = dropdown.querySelector('.nav-dropdown__toggle');
                    if (toggle) toggle.setAttribute('aria-expanded', 'false');
                }
            });
        });

        /* ---------- Escape key ---------- */
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (menu && !menu.hidden) {
                    closeMenu();
                    return;
                }
                dropdowns.forEach(function (dropdown) {
                    dropdown.classList.remove('is-open');
                    const toggle = dropdown.querySelector('.nav-dropdown__toggle');
                    if (toggle) toggle.setAttribute('aria-expanded', 'false');
                });
            }

            if (event.key === 'Tab' && menu && !menu.hidden) {
                trapFocus(menu, event);
            }
        });

        /* ---------- Shop filters drawer ---------- */
        const filters = document.querySelector('.shop-filters');
        const filtersToggle = document.querySelector('[data-filters-open]');
        const filtersClose = document.querySelector('[data-filters-close]');
        const filtersOverlay = document.querySelector('[data-filters-overlay]');
        let filtersReturnFocus = null;

        function openFilters() {
            if (!filters) return;
            filtersReturnFocus = document.activeElement;
            filters.hidden = false;
            if (filtersOverlay) filtersOverlay.hidden = false;
            lockBody('filters');
            window.requestAnimationFrame(function () {
                filters.classList.add('is-open');
                if (filtersOverlay) filtersOverlay.classList.add('is-open');
            });
            if (filtersToggle) filtersToggle.setAttribute('aria-expanded', 'true');
            if (filtersClose) filtersClose.focus();
        }

        function closeFilters() {
            if (!filters) return;
            filters.classList.remove('is-open');
            if (filtersOverlay) filtersOverlay.classList.remove('is-open');
            unlockBody('filters');
            if (filtersToggle) filtersToggle.setAttribute('aria-expanded', 'false');
            window.setTimeout(function () {
                if (filtersOverlay) filtersOverlay.hidden = true;
            }, 320);
            if (filtersReturnFocus && typeof filtersReturnFocus.focus === 'function') {
                filtersReturnFocus.focus();
            }
        }

        if (filtersToggle) filtersToggle.addEventListener('click', openFilters);
        if (filtersClose) filtersClose.addEventListener('click', closeFilters);
        if (filtersOverlay) filtersOverlay.addEventListener('click', closeFilters);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && filters && filters.classList.contains('is-open')) {
                closeFilters();
            }
        });

        /* ---------- Auto-submit sort and filter dropdowns ---------- */
        document.querySelectorAll('.sort-form select, [data-auto-submit] select').forEach(function (select) {
            select.addEventListener('change', function () {
                const form = select.closest('form');
                if (form) form.submit();
            });
        });

        /* ---------- Fulfilment method ---------- */
        const fulfilmentForm = document.querySelector('[data-checkout-form]');
        if (fulfilmentForm) {
            const pickupPoint = fulfilmentForm.getAttribute('data-pickup-point') || 'the NOVA TILES shop';
            const locationInput = fulfilmentForm.querySelector('#location');
            const locationLabel = fulfilmentForm.querySelector('[data-location-label]');
            const locationRequired = fulfilmentForm.querySelector('[data-location-required]');
            const locationOptional = fulfilmentForm.querySelector('[data-location-optional]');
            const locationHint = fulfilmentForm.querySelector('[data-location-hint]');
            const fulfilmentHint = fulfilmentForm.querySelector('[data-fulfillment-hint]');

            const updateFulfilment = function () {
                const selected = fulfilmentForm.querySelector('input[name="fulfillment_method"]:checked');
                const isPickup = !!selected && selected.value === 'pickup';

                if (locationInput) {
                    locationInput.required = !isPickup;
                    locationInput.placeholder = isPickup
                        ? 'Area, estate or town (optional)'
                        : 'Estate, road, town or nearest landmark';
                }
                if (locationLabel) {
                    locationLabel.textContent = isPickup ? 'Location / Collection Note' : 'Delivery Location / Address';
                }
                if (locationRequired) {
                    locationRequired.hidden = isPickup;
                }
                if (locationOptional) {
                    locationOptional.hidden = !isPickup;
                }
                if (locationHint) {
                    locationHint.textContent = isPickup
                        ? 'Used only if we need to reach you about collection.'
                        : 'Include the estate, road, town or nearest landmark.';
                }
                if (fulfilmentHint) {
                    fulfilmentHint.textContent = isPickup
                        ? 'Collect from our shop at ' + pickupPoint + '. We will confirm when your order is ready.'
                        : 'We will confirm the delivery fee and timing on WhatsApp before you commit.';
                }
            };

            fulfilmentForm.addEventListener('change', function (event) {
                if (event.target && event.target.name === 'fulfillment_method') {
                    updateFulfilment();
                }
            });
            updateFulfilment();
        }

        /* ---------- Copy to clipboard ---------- */
        document.querySelectorAll('[data-copy-target]').forEach(function (button) {
            button.addEventListener('click', function () {
                const target = document.querySelector(button.getAttribute('data-copy-target'));
                if (!target) return;
                const text = target.innerText;

                const done = function () {
                    toast('Order message copied to your clipboard.');
                    const original = button.innerHTML;
                    button.innerHTML = 'Copied';
                    window.setTimeout(function () {
                        button.innerHTML = original;
                    }, 2200);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done).catch(fallback);
                } else {
                    fallback();
                }

                function fallback() {
                    const area = document.createElement('textarea');
                    area.value = text;
                    area.setAttribute('readonly', '');
                    area.style.position = 'fixed';
                    area.style.opacity = '0';
                    document.body.appendChild(area);
                    area.select();
                    try {
                        document.execCommand('copy');
                        done();
                    } catch (error) {
                        toast('Could not copy automatically. Please select the message manually.', 'error');
                    }
                    area.remove();
                }
            });
        });
    });
})();

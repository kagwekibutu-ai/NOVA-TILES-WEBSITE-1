/* ============================================================
   NOVA TILES — Cart engine
   Stores the order list in localStorage, renders the drawer,
   cart page and checkout summary. No prices are invented.
   ============================================================ */

(function () {
    'use strict';

    const config = window.NOVA || {};
    const STORAGE_KEY = config.storageKey || 'nova_tiles_cart_v1';
    const API_URL = config.productsUrl || ((config.base || '') + '/api/products.php');
    const PRODUCTS_PAGE_URL = config.productsPageUrl || ((config.base || '') + '/products.php');

    const state = {
        items: [],
        products: new Map(),
        loading: false,
        drawerOpen: false,
        drawerReturnFocus: null
    };

    /* ---------- Utilities ---------- */

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatPrice(value) {
        if (value === null || value === undefined || value === '' || isNaN(Number(value))) {
            return 'Request Price';
        }
        return 'KSh ' + new Intl.NumberFormat('en-KE', { maximumFractionDigits: 0 }).format(Number(value));
    }

    function lineKey(item) {
        return [item.id, item.size || '', item.finish || '', item.notes || ''].join('|');
    }

    function normalizeItem(raw) {
        if (!raw || typeof raw !== 'object') return null;
        const id = parseInt(raw.id, 10);
        if (!id || id < 1) return null;
        let qty = parseInt(raw.qty, 10);
        if (!qty || qty < 1) qty = 1;
        if (qty > 99) qty = 99;
        return {
            id: id,
            qty: qty,
            size: String(raw.size || '').slice(0, 60).trim(),
            finish: String(raw.finish || '').slice(0, 60).trim(),
            notes: String(raw.notes || '').slice(0, 300).trim()
        };
    }

    function readCart() {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) return [];
            const merged = new Map();
            parsed.forEach(function (entry) {
                const item = normalizeItem(entry);
                if (!item) return;
                const key = lineKey(item);
                if (merged.has(key)) {
                    merged.get(key).qty = Math.min(99, merged.get(key).qty + item.qty);
                } else {
                    merged.set(key, item);
                }
            });
            return Array.from(merged.values());
        } catch (error) {
            return [];
        }
    }

    function saveCart() {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state.items));
        } catch (error) {
            /* Storage may be unavailable; the page still works for this visit. */
        }
        updateBadge();
        dispatchUpdate();
    }

    function dispatchUpdate() {
        document.dispatchEvent(new CustomEvent('nova:cart-updated', { detail: { count: cartCount() } }));
    }

    function cartCount() {
        return state.items.reduce(function (total, item) {
            return total + item.qty;
        }, 0);
    }

    function updateBadge() {
        const count = cartCount();
        document.querySelectorAll('[data-cart-count]').forEach(function (badge) {
            badge.textContent = String(count);
            badge.hidden = count === 0;
        });
        document.querySelectorAll('[data-cart-open]').forEach(function (button) {
            button.setAttribute('aria-label', count === 0 ? 'Open your order list (empty)' : 'Open your order list, ' + count + ' item' + (count === 1 ? '' : 's'));
        });
    }

    function productFor(item) {
        return state.products.get(item.id) || null;
    }

    function specsText(item) {
        const parts = [];
        if (item.size) parts.push('Size: ' + item.size);
        if (item.finish) parts.push('Finish: ' + item.finish);
        if (item.notes) parts.push('Notes: ' + item.notes);
        return parts.join(' · ');
    }

    function totals() {
        let subtotal = 0;
        let hasPriced = false;
        let hasUnpriced = false;

        state.items.forEach(function (item) {
            const product = productFor(item);
            if (!product) return;
            if (product.price === null || product.price === undefined || product.price === '') {
                hasUnpriced = true;
            } else {
                subtotal += Number(product.price) * item.qty;
                hasPriced = true;
            }
        });

        return {
            subtotal: (hasPriced && !hasUnpriced) ? subtotal : null,
            hasPriced: hasPriced,
            hasUnpriced: hasUnpriced
        };
    }

    function summaryText() {
        const t = totals();
        if (t.hasUnpriced) {
            return 'Request Quotation';
        }
        if (t.hasPriced) {
            return formatPrice(t.subtotal);
        }
        return 'Request Price';
    }

    function pruneMissingItems() {
        const before = state.items.length;
        state.items = state.items.filter(function (item) {
            return state.products.has(item.id);
        });
        if (state.items.length !== before) {
            saveCart();
            if (window.NovaUI) {
                window.NovaUI.toast('Some items are no longer available and were removed from your order list.', 'error');
            }
        }
    }

    /* ---------- API ---------- */

    function missingIds() {
        return state.items
            .map(function (item) { return item.id; })
            .filter(function (id, index, list) {
                return list.indexOf(id) === index && !state.products.has(id);
            });
    }

    function loadProducts() {
        const ids = missingIds();
        if (!ids.length) {
            return Promise.resolve(true);
        }

        state.loading = true;

        const staticMode = Boolean(config.productsUrl);

        return fetch(API_URL, staticMode ? {
            headers: { 'Accept': 'application/json' }
        } : {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids: ids })
        })
            .then(function (response) {
                if (!response.ok) throw new Error('Request failed');
                return response.json();
            })
            .then(function (data) {
                if (!data || !Array.isArray(data.products)) return false;
                const wanted = new Set(ids);
                data.products.forEach(function (product) {
                    if (staticMode && !wanted.has(Number(product.id))) return;
                    state.products.set(Number(product.id), product);
                });
                return true;
            })
            .catch(function () {
                if (window.NovaUI) {
                    window.NovaUI.toast('We could not load your order list. Please check your connection and refresh.', 'error');
                }
                return false;
            })
            .finally(function () {
                state.loading = false;
            });
    }

    /* ---------- Drawer ---------- */

    function drawerElement() {
        return document.getElementById('cart-drawer');
    }

    function overlayElement() {
        return document.querySelector('[data-cart-overlay]');
    }

    function openDrawer() {
        const drawer = drawerElement();
        const overlay = overlayElement();
        if (!drawer) return;

        state.drawerReturnFocus = document.activeElement;
        drawer.hidden = false;
        if (overlay) overlay.hidden = false;
        if (window.NovaUI) window.NovaUI.lockBody('cart-drawer');

        window.requestAnimationFrame(function () {
            drawer.classList.add('is-open');
            if (overlay) overlay.classList.add('is-open');
        });

        const closeButton = drawer.querySelector('[data-cart-close]');
        if (closeButton) closeButton.focus();
        state.drawerOpen = true;
    }

    function closeDrawer() {
        const drawer = drawerElement();
        const overlay = overlayElement();
        if (!drawer) return;

        drawer.classList.remove('is-open');
        if (overlay) overlay.classList.remove('is-open');
        if (window.NovaUI) window.NovaUI.unlockBody('cart-drawer');
        state.drawerOpen = false;

        window.setTimeout(function () {
            drawer.hidden = true;
            if (overlay) overlay.hidden = true;
        }, 350);

        if (state.drawerReturnFocus && typeof state.drawerReturnFocus.focus === 'function') {
            state.drawerReturnFocus.focus();
        }
    }

    function renderDrawer() {
        const container = document.querySelector('[data-cart-drawer-items]');
        if (!container) return;

        if (!state.items.length) {
            container.innerHTML = '<div class="cart-empty">' +
                '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.2 8h11.6L19 21H5L6.2 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>' +
                '<p>Your order list is empty.</p>' +
                '<a class="text-link" href="' + escapeHtml(PRODUCTS_PAGE_URL) + '">Browse the collection</a>' +
                '</div>';
        } else {
            container.innerHTML = state.items.map(function (item) {
                const product = productFor(item);
                if (!product) {
                    return '<div class="drawer-line"><div class="drawer-line__body"><p class="drawer-line__title">Loading item…</p></div></div>';
                }
                const specs = specsText(item);
                const lineTotal = (product.price === null || product.price === undefined || product.price === '')
                    ? 'Request Price'
                    : formatPrice(Number(product.price) * item.qty);

                return '<div class="drawer-line" data-line="' + escapeHtml(lineKey(item)) + '">' +
                    '<a class="drawer-line__media" href="' + escapeHtml(product.url) + '">' +
                    '<img src="' + escapeHtml(product.image) + '" alt="' + escapeHtml(product.name) + '" loading="lazy">' +
                    '</a>' +
                    '<div class="drawer-line__body">' +
                    '<p class="drawer-line__title"><a href="' + escapeHtml(product.url) + '">' + escapeHtml(product.name) + '</a></p>' +
                    (specs ? '<p class="drawer-line__specs">' + escapeHtml(specs) + '</p>' : '') +
                    '<div class="drawer-line__row">' +
                    '<div class="qty-control">' +
                    '<button type="button" data-cart-dec aria-label="Decrease quantity">−</button>' +
                    '<input type="number" min="1" max="99" value="' + item.qty + '" data-cart-qty aria-label="Quantity for ' + escapeHtml(product.name) + '">' +
                    '<button type="button" data-cart-inc aria-label="Increase quantity">+</button>' +
                    '</div>' +
                    '<span class="drawer-line__price">' + escapeHtml(lineTotal) + '</span>' +
                    '</div>' +
                    '<button type="button" class="drawer-line__remove" data-cart-remove>Remove</button>' +
                    '</div>' +
                    '</div>';
            }).join('');
        }

        const foot = document.querySelector('[data-cart-drawer-foot]');
        if (foot) {
            foot.hidden = state.items.length === 0;
            const subtotal = foot.querySelector('[data-cart-subtotal]');
            if (subtotal) subtotal.textContent = summaryText();
        }
    }

    /* ---------- Cart page ---------- */

    function renderCartPage() {
        const page = document.querySelector('[data-cart-page]');
        if (!page) return;

        const loading = page.querySelector('[data-cart-page-loading]');
        if (loading) loading.hidden = true;

        const layout = page.querySelector('[data-cart-page-layout]');
        const empty = page.querySelector('[data-cart-page-empty]');
        const list = page.querySelector('#cart-page-items');

        if (!state.items.length) {
            if (layout) layout.hidden = true;
            if (empty) empty.hidden = false;
            return;
        }

        if (layout) layout.hidden = false;
        if (empty) empty.hidden = true;

        if (list) {
            list.innerHTML = state.items.map(function (item) {
                const product = productFor(item);
                if (!product) return '';

                const specs = specsText(item);
                const unit = (product.price === null || product.price === undefined || product.price === '')
                    ? 'Request Price'
                    : formatPrice(product.price);
                const lineTotal = (product.price === null || product.price === undefined || product.price === '')
                    ? 'Request Price'
                    : formatPrice(Number(product.price) * item.qty);

                return '<article class="cart-line" data-line="' + escapeHtml(lineKey(item)) + '">' +
                    '<a class="cart-line__media" href="' + escapeHtml(product.url) + '">' +
                    '<img src="' + escapeHtml(product.image) + '" alt="' + escapeHtml(product.name) + '" loading="lazy">' +
                    '</a>' +
                    '<div class="cart-line__body">' +
                    '<p class="cart-line__cat">' + escapeHtml(product.category_name) + '</p>' +
                    '<h3 class="cart-line__title"><a href="' + escapeHtml(product.url) + '">' + escapeHtml(product.name) + '</a></h3>' +
                    (specs ? '<p class="cart-line__specs">' + escapeHtml(specs) + '</p>' : '') +
                    '<p class="cart-line__unit">Unit: ' + escapeHtml(unit) + '</p>' +
                    '<div class="cart-line__controls">' +
                    '<div class="qty-control">' +
                    '<button type="button" data-cart-dec aria-label="Decrease quantity">−</button>' +
                    '<input type="number" min="1" max="99" value="' + item.qty + '" data-cart-qty aria-label="Quantity for ' + escapeHtml(product.name) + '">' +
                    '<button type="button" data-cart-inc aria-label="Increase quantity">+</button>' +
                    '</div>' +
                    '<button type="button" class="cart-line__remove" data-cart-remove>' +
                    '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3M6.5 7l1 14h9l1-14M10 11v6M14 11v6"/></svg>' +
                    'Remove</button>' +
                    '</div>' +
                    '</div>' +
                    '<div class="cart-line__total">' + escapeHtml(lineTotal) + '</div>' +
                    '</article>';
            }).join('');
        }

        const countEls = page.querySelectorAll('[data-cart-page-count]');
        countEls.forEach(function (el) {
            el.textContent = String(cartCount());
        });

        page.querySelectorAll('[data-cart-subtotal]').forEach(function (el) {
            el.textContent = summaryText();
        });

        const pricedNote = page.querySelector('[data-cart-priced-note]');
        if (pricedNote) {
            const t = totals();
            pricedNote.textContent = t.hasUnpriced
                ? 'Items marked “Request Price” will be quoted by our team. No payment is taken online.'
                : 'No payment is taken online. Final pricing and availability are confirmed on WhatsApp.';
        }
    }

    /* ---------- Checkout ---------- */

    function renderCheckout() {
        const page = document.querySelector('[data-checkout-page]');
        if (!page) return;

        const layout = page.querySelector('[data-checkout-layout]');
        const empty = page.querySelector('[data-checkout-empty]');
        const form = page.querySelector('[data-checkout-form]');
        const itemsContainer = page.querySelector('[data-checkout-items]');
        const submit = page.querySelector('[data-checkout-submit]');

        if (!state.items.length) {
            if (layout) layout.hidden = true;
            if (empty) empty.hidden = false;
            if (submit) submit.disabled = true;
            return;
        }

        if (layout) layout.hidden = false;
        if (empty) empty.hidden = true;
        if (submit) submit.disabled = config.orderingEnabled === false;

        if (itemsContainer) {
            itemsContainer.innerHTML = state.items.map(function (item) {
                const product = productFor(item);
                if (!product) return '';
                const specs = specsText(item);
                const lineTotal = (product.price === null || product.price === undefined || product.price === '')
                    ? 'Request Price'
                    : formatPrice(Number(product.price) * item.qty);

                return '<div class="checkout-summary__item">' +
                    '<span class="checkout-summary__item-name">' + escapeHtml(product.name) +
                    ' <span>× ' + item.qty + '</span>' +
                    (specs ? '<small>' + escapeHtml(specs) + '</small>' : '') +
                    '</span>' +
                    '<span>' + escapeHtml(lineTotal) + '</span>' +
                    '</div>';
            }).join('');
        }

        page.querySelectorAll('[data-cart-count-label]').forEach(function (el) {
            el.textContent = String(cartCount());
        });

        page.querySelectorAll('[data-cart-subtotal]').forEach(function (el) {
            el.textContent = summaryText();
        });

        const note = page.querySelector('[data-checkout-priced-note]');
        if (note) {
            const t = totals();
            note.textContent = t.hasUnpriced
                ? 'Some items are priced on request. Our team will confirm the full quotation on WhatsApp before any commitment.'
                : 'Final pricing and availability are confirmed by our team on WhatsApp before any commitment.';
        }

        const jsonInput = form ? form.querySelector('[data-cart-json]') : null;
        if (jsonInput) {
            jsonInput.value = JSON.stringify(state.items);
        }
    }

    function renderAll() {
        renderDrawer();
        renderCartPage();
        renderCheckout();
    }

    /* ---------- Mutations ---------- */

    function addItem(raw) {
        const item = normalizeItem(raw);
        if (!item) return;

        const key = lineKey(item);
        const existing = state.items.find(function (entry) {
            return lineKey(entry) === key;
        });

        if (existing) {
            existing.qty = Math.min(99, existing.qty + item.qty);
        } else {
            state.items.push(item);
        }

        saveCart();
        renderAll();
        loadProducts().then(function (ok) {
            if (ok) pruneMissingItems();
            renderAll();
        });
    }

    function updateQty(key, nextQty) {
        const item = state.items.find(function (entry) {
            return lineKey(entry) === key;
        });
        if (!item) return;

        let qty = parseInt(nextQty, 10);
        if (!qty || qty < 1) qty = 1;
        if (qty > 99) qty = 99;
        item.qty = qty;

        saveCart();
        renderAll();
    }

    function removeItem(key) {
        state.items = state.items.filter(function (entry) {
            return lineKey(entry) !== key;
        });
        saveCart();
        renderAll();
    }

    /* ---------- Events ---------- */

    document.addEventListener('click', function (event) {
        const openButton = event.target.closest('[data-cart-open]');
        if (openButton) {
            event.preventDefault();
            openDrawer();
            return;
        }

        if (event.target.closest('[data-cart-close]')) {
            closeDrawer();
            return;
        }

        if (event.target.closest('[data-cart-overlay]')) {
            closeDrawer();
            return;
        }

        const line = event.target.closest('[data-line]');
        if (line && (event.target.closest('[data-cart-inc]') || event.target.closest('[data-cart-dec]') ||
            event.target.closest('[data-cart-remove]') || event.target.matches('[data-cart-qty]'))) {
            const key = line.getAttribute('data-line');
            const item = state.items.find(function (entry) {
                return lineKey(entry) === key;
            });
            if (!item) return;

            if (event.target.closest('[data-cart-inc]')) {
                updateQty(key, item.qty + 1);
            } else if (event.target.closest('[data-cart-dec]')) {
                updateQty(key, item.qty - 1);
            } else if (event.target.closest('[data-cart-remove]')) {
                removeItem(key);
                if (window.NovaUI) window.NovaUI.toast('Item removed from your order list.');
            }
            return;
        }
    });

    document.addEventListener('change', function (event) {
        if (!event.target.matches('[data-cart-qty]')) return;
        const line = event.target.closest('[data-line]');
        if (!line) return;
        updateQty(line.getAttribute('data-line'), event.target.value);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && state.drawerOpen) {
            closeDrawer();
        }
        if (event.key === 'Tab' && state.drawerOpen) {
            const drawer = drawerElement();
            if (drawer && window.NovaUI) window.NovaUI.trapFocus(drawer, event);
        }
    });

    const checkoutForm = document.querySelector('[data-checkout-form]');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function () {
            const jsonInput = checkoutForm.querySelector('[data-cart-json]');
            if (jsonInput) jsonInput.value = JSON.stringify(state.items);
        });
    }

    /* ---------- Init ---------- */

    state.items = readCart();
    updateBadge();
    renderAll();

    loadProducts().then(function (ok) {
        if (ok) pruneMissingItems();
        renderAll();
    });

    window.NovaCart = {
        add: addItem,
        openDrawer: openDrawer,
        closeDrawer: closeDrawer,
        refresh: function () {
            state.items = readCart();
            updateBadge();
            renderAll();
            loadProducts().then(function (ok) {
                if (ok) pruneMissingItems();
                renderAll();
            });
        },
        count: cartCount
    };
})();

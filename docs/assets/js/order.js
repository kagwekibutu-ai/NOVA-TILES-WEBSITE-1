/* ============================================================
   NOVA TILES — Add-to-order modal
   ============================================================ */

(function () {
    'use strict';

    const modal = document.getElementById('order-modal');
    if (!modal) return;

    const els = {
        image: modal.querySelector('[data-modal-image]'),
        category: modal.querySelector('[data-modal-category]'),
        name: modal.querySelector('[data-modal-name]'),
        price: modal.querySelector('[data-modal-price]'),
        desc: modal.querySelector('[data-modal-desc]'),
        qty: modal.querySelector('[data-modal-qty]'),
        size: modal.querySelector('[data-modal-size]'),
        finish: modal.querySelector('[data-modal-finish]'),
        notes: modal.querySelector('[data-modal-notes]'),
        details: modal.querySelector('[data-modal-details]'),
        add: modal.querySelector('[data-modal-add]'),
        close: modal.querySelectorAll('[data-modal-close]'),
        overlay: modal.querySelector('.modal__overlay')
    };

    let current = null;
    let returnFocus = null;

    function openModal(button) {
        const data = button.dataset;
        current = {
            id: parseInt(data.id, 10),
            name: data.name || 'Product',
            category: data.category || '',
            price: data.price || 'Request Price',
            image: data.image || '',
            url: data.url || '#',
            desc: data.desc || ''
        };

        if (!current.id) return;

        els.image.src = current.image;
        els.image.alt = current.name;
        els.category.textContent = current.category;
        els.name.textContent = current.name;
        els.price.textContent = current.price;
        els.desc.textContent = current.desc;
        els.details.href = current.url;
        els.qty.value = '1';
        els.size.value = '';
        els.finish.value = '';
        els.notes.value = '';

        returnFocus = document.activeElement;
        modal.hidden = false;
        if (window.NovaUI) window.NovaUI.lockBody('order-modal');

        window.requestAnimationFrame(function () {
            els.add.focus();
        });
    }

    function closeModal() {
        modal.hidden = true;
        current = null;
        if (window.NovaUI) window.NovaUI.unlockBody('order-modal');
        if (returnFocus && typeof returnFocus.focus === 'function') {
            returnFocus.focus();
        }
    }

    function clampQty(value) {
        let qty = parseInt(value, 10);
        if (!qty || qty < 1) qty = 1;
        if (qty > 99) qty = 99;
        return qty;
    }

    function addToCart() {
        if (!current || !window.NovaCart) return;

        window.NovaCart.add({
            id: current.id,
            qty: clampQty(els.qty.value),
            size: els.size.value,
            finish: els.finish.value,
            notes: els.notes.value
        });

        closeModal();
        window.NovaCart.openDrawer();

        if (window.NovaUI) {
            window.NovaUI.toast('Added to your order list.');
        }
    }

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-add-to-order]');
        if (trigger) {
            event.preventDefault();
            openModal(trigger);
            return;
        }

        if (!modal.hidden && (event.target.closest('[data-modal-close]'))) {
            closeModal();
            return;
        }

        if (event.target.closest('[data-modal-qty-plus]')) {
            els.qty.value = String(clampQty(parseInt(els.qty.value, 10) + 1));
            return;
        }

        if (event.target.closest('[data-modal-qty-minus]')) {
            els.qty.value = String(clampQty(parseInt(els.qty.value, 10) - 1));
            return;
        }

        if (event.target.closest('[data-modal-add]')) {
            addToCart();
        }
    });

    els.qty.addEventListener('change', function () {
        els.qty.value = String(clampQty(els.qty.value));
    });

    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;

        if (event.key === 'Escape') {
            closeModal();
            return;
        }

        if (event.key === 'Tab' && window.NovaUI) {
            window.NovaUI.trapFocus(modal, event);
        }
    });
})();

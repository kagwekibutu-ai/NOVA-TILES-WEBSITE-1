(function () {
    'use strict';

    const config = window.NOVA || {};
    const STORAGE_KEY = config.storageKey || 'nova_tiles_cart_v1';
    const DATA_URL = config.productsUrl || 'data/products.json';
    const FALLBACK_WHATSAPP = '254793947137';
    const productMap = new Map();
    let productsPromise = null;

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

    function readCart() {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) return [];
            const merged = new Map();
            parsed.forEach(function (entry) {
                if (!entry || typeof entry !== 'object') return;
                const id = parseInt(entry.id, 10);
                if (!id || id < 1) return;
                let qty = parseInt(entry.qty, 10);
                if (!qty || qty < 1) qty = 1;
                if (qty > 99) qty = 99;
                const item = {
                    id: id,
                    qty: qty,
                    size: String(entry.size || '').slice(0, 60).trim(),
                    finish: String(entry.finish || '').slice(0, 60).trim(),
                    notes: String(entry.notes || '').slice(0, 300).trim()
                };
                const key = [item.id, item.size, item.finish, item.notes].join('|');
                if (merged.has(key)) merged.get(key).qty = Math.min(99, merged.get(key).qty + item.qty);
                else merged.set(key, item);
            });
            return Array.from(merged.values());
        } catch (error) {
            return [];
        }
    }

    function ensureProducts() {
        if (!productsPromise) {
            productsPromise = fetch(DATA_URL, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) throw new Error('Request failed');
                    return response.json();
                })
                .then(function (data) {
                    if (!data || !Array.isArray(data.products)) throw new Error('Invalid catalogue data');
                    data.products.forEach(function (product) {
                        productMap.set(Number(product.id), product);
                    });
                    return productMap;
                });
        }
        return productsPromise;
    }

    function whatsappNumber() {
        if (config.whatsappNumber) return String(config.whatsappNumber).replace(/\D/g, '');
        const link = document.querySelector('a[href*="wa.me/"]');
        const match = link ? String(link.getAttribute('href') || '').match(/wa\.me\/(\d+)/) : null;
        return match ? match[1] : FALLBACK_WHATSAPP;
    }

    function showAlert(container, type, message, linkUrl) {
        let alertEl = container.querySelector('[data-static-form-alert]');
        if (!alertEl) {
            alertEl = document.createElement('div');
            alertEl.setAttribute('data-static-form-alert', '');
            container.insertBefore(alertEl, container.firstChild);
        }
        alertEl.className = 'form-alert' + (type === 'info' ? ' form-alert--info' : '');
        alertEl.setAttribute('role', 'alert');
        let html = '<div><p style="margin:0 0 4px;">' + escapeHtml(message) + '</p>';
        if (linkUrl) {
            html += '<p style="margin:8px 0 0;"><a class="text-link" href="' + escapeHtml(linkUrl) +
                '" target="_blank" rel="noopener">Open WhatsApp</a></p>';
        }
        alertEl.innerHTML = html + '</div>';
        alertEl.scrollIntoView({ block: 'nearest' });
    }

    function openWhatsApp(url) {
        const popup = window.open(url, '_blank');
        if (popup) {
            try { popup.opener = null; } catch (error) { /* ignore */ }
            return;
        }
        window.location.href = url;
    }

    function fieldValue(data, name) {
        return String(data.get(name) || '').trim();
    }

    function buildOrderMessage(items, data) {
        const method = data.fulfillment_method === 'pickup' ? 'pickup' : 'delivery';
        const lines = ['Hello NOVA TILES, I would like to place an order from your website.', '', 'Order List:'];
        let itemCount = 0;
        let allPriced = true;
        let estimatedTotal = 0;
        items.forEach(function (item, index) {
            const product = productMap.get(item.id);
            lines.push((index + 1) + '. ' + product.name);
            lines.push('   Quantity: ' + item.qty);
            if (item.size) lines.push('   Size: ' + item.size);
            if (item.finish) lines.push('   Finish: ' + item.finish);
            if (item.notes) lines.push('   Notes: ' + item.notes);
            const price = product.price;
            if (price === null || price === undefined || price === '') {
                lines.push('   Price: Request Price');
                allPriced = false;
            } else {
                const unit = Number(price);
                lines.push('   Price: ' + formatPrice(unit) + ' each');
                estimatedTotal += unit * item.qty;
            }
            itemCount += item.qty;
        });
        lines.push('');
        if (allPriced) lines.push('Estimated Total: ' + formatPrice(estimatedTotal));
        else lines.push('Items: ' + itemCount + ' (some items are priced on request)');
        lines.push('', 'Customer Details:');
        lines.push('Name: ' + data.full_name);
        lines.push('Phone: ' + data.phone);
        if (data.email) lines.push('Email: ' + data.email);
        lines.push('Preferred Contact: ' + (data.preferred_contact || 'WhatsApp'));
        lines.push('Fulfilment: ' + (method === 'pickup'
            ? 'Pick up at the NOVA TILES shop'
            : 'Delivery to my location'));
        if (method === 'pickup') {
            lines.push('Pickup Point: ' + (data.pickup_point || 'Ruiru, Kiambu County, Kenya'));
        }
        if (data.location) {
            lines.push((method === 'pickup' ? 'Customer Location: ' : 'Delivery Location: ') + data.location);
        }
        if (data.notes) {
            lines.push('', 'Additional Notes:', data.notes);
        }
        lines.push('', method === 'pickup'
            ? 'Please confirm availability, pricing and pickup arrangements.'
            : 'Please confirm availability, pricing and delivery.');
        return lines.join('\n');
    }

    function collectForm(form) {
        const fd = new FormData(form);
        const contactLabels = { whatsapp: 'WhatsApp', phone_call: 'Phone call', sms: 'SMS', email: 'Email' };
        const rawContact = fieldValue(fd, 'preferred_contact');
        const fulfillment = fieldValue(fd, 'fulfillment_method') === 'pickup' ? 'pickup' : 'delivery';
        return {
            full_name: fieldValue(fd, 'full_name'),
            phone: fieldValue(fd, 'phone'),
            email: fieldValue(fd, 'email'),
            fulfillment_method: fulfillment,
            pickup_point: fulfillment === 'pickup'
                ? String(form.getAttribute('data-pickup-point') || 'Ruiru, Kiambu County, Kenya')
                : '',
            location: fieldValue(fd, 'location'),
            preferred_contact: contactLabels[rawContact] || rawContact || 'WhatsApp',
            notes: fieldValue(fd, 'notes')
        };
    }

    function init() {
        const form = document.querySelector('[data-checkout-form]');
        if (!form) return;
        ensureProducts().catch(function () { /* handled on submit */ });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const items = readCart();
            if (!items.length) {
                showAlert(form, 'error', 'Your order list is empty. Please add at least one product before checking out.');
                return;
            }
            const data = collectForm(form);
            const errors = [];
            if (!data.full_name) errors.push('Please enter your full name.');
            if (!data.phone || data.phone.replace(/\D/g, '').length < 9) errors.push('Please enter a valid phone number.');
            if (data.fulfillment_method === 'delivery' && !data.location) {
                errors.push('Please enter your delivery location, estate or town so we can arrange delivery.');
            }
            if (errors.length) {
                showAlert(form, 'error', errors.join(' '));
                let invalid = null;
                if (!data.full_name) invalid = form.querySelector('[name="full_name"]');
                else if (!data.phone || data.phone.replace(/\D/g, '').length < 9) invalid = form.querySelector('[name="phone"]');
                else if (data.fulfillment_method === 'delivery' && !data.location) invalid = form.querySelector('[name="location"]');
                if (invalid) invalid.focus();
                return;
            }

            const submit = form.querySelector('[data-checkout-submit]');
            if (submit) submit.disabled = true;
            ensureProducts().then(function () {
                const unavailable = items.find(function (item) {
                    const product = productMap.get(item.id);
                    return !product || !product.orderable;
                });
                if (unavailable) {
                    const product = productMap.get(unavailable.id);
                    const message = product
                        ? '"' + product.name + '" is currently unavailable. Please remove it from your order list.'
                        : 'One of the selected products is no longer available. Please remove it from your order list.';
                    showAlert(form, 'error', message);
                    if (submit) submit.disabled = false;
                    return;
                }
                const message = buildOrderMessage(items, data);
                const url = 'https://wa.me/' + whatsappNumber() + '?text=' + encodeURIComponent(message);
                openWhatsApp(url);
                showAlert(form, 'info',
                    'WhatsApp is opening with your order details. Send the message there so our team can confirm availability, pricing and next steps. Your order list is kept on this device in case you need to resend it.',
                    url);
                if (submit) submit.disabled = false;
            }).catch(function () {
                showAlert(form, 'error', 'We could not prepare your order list. Please check your connection and refresh the page.');
                if (submit) submit.disabled = false;
            });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

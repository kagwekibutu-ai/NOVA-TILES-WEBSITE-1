(function () {
    'use strict';

    const config = window.NOVA || {};
    const FALLBACK_WHATSAPP = '254793947137';
    const RATING_LABELS = {
        5: 'Excellent',
        4: 'Very good',
        3: 'Good',
        2: 'Fair',
        1: 'Poor'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function whatsappNumber() {
        if (config.whatsappNumber) return String(config.whatsappNumber).replace(/\D/g, '');
        const link = document.querySelector('a[href*="wa.me/"]');
        const match = link ? String(link.getAttribute('href') || '').match(/wa\.me\/(\d+)/) : null;
        return match ? match[1] : FALLBACK_WHATSAPP;
    }

    function showAlert(container, type, message, linkUrl) {
        if (!container) return;
        let html = '<div class="form-alert' + (type === 'info' ? ' form-alert--info' : '') +
            '" role="alert"><div><p style="margin:0 0 4px;">' + escapeHtml(message) + '</p>';
        if (linkUrl) {
            html += '<p style="margin:8px 0 0;"><a class="text-link" href="' + escapeHtml(linkUrl) +
                '" target="_blank" rel="noopener">Open WhatsApp</a></p>';
        }
        container.innerHTML = html + '</div></div>';
        container.scrollIntoView({ block: 'nearest' });
    }

    function openWhatsApp(url) {
        const popup = window.open(url, '_blank');
        if (popup) {
            try { popup.opener = null; } catch (error) { /* ignore */ }
            return;
        }
        window.location.href = url;
    }

    function buildMessage(data) {
        const lines = [
            'Hello NOVA TILES, I would like to share a testimonial for my completed order.',
            '',
            'Display Name: ' + data.display_name,
            'Order Reference: ' + data.order_ref,
            'Rating: ' + data.rating + ' out of 5 (' + RATING_LABELS[data.rating] + ')'
        ];
        if (data.title) lines.push('Review Title: ' + data.title);
        lines.push('', 'Review:', data.message, '');
        lines.push('Please verify my completed order and let me know once my testimonial is approved.');
        return lines.join('\n');
    }

    function init() {
        const form = document.querySelector('[data-static-testimonial-form]');
        if (!form) return;

        const alertBox = form.querySelector('[data-static-testimonial-alert]');

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const fd = new FormData(form);
            const rawRating = parseInt(String(fd.get('rating') || ''), 10);
            const data = {
                display_name: String(fd.get('display_name') || '').trim().slice(0, 80),
                order_ref: String(fd.get('order_ref') || '').trim().slice(0, 30),
                rating: rawRating >= 1 && rawRating <= 5 ? rawRating : 0,
                title: String(fd.get('title') || '').trim().slice(0, 140),
                message: String(fd.get('message') || '').trim().slice(0, 1600)
            };

            const errors = [];
            if (data.display_name.length < 2) {
                errors.push('Please enter the display name you would like shown with your review.');
            }
            if (!data.order_ref) {
                errors.push('Please enter your order reference.');
            }
            if (data.rating < 1) {
                errors.push('Please choose a star rating from 1 to 5.');
            }
            if (data.message.length < 20) {
                errors.push('Please write at least 20 characters about your experience.');
            }

            if (errors.length) {
                showAlert(alertBox, 'error', errors.join(' '));
                let invalid = null;
                if (data.display_name.length < 2) invalid = form.querySelector('[name="display_name"]');
                else if (!data.order_ref) invalid = form.querySelector('[name="order_ref"]');
                else if (data.rating < 1) invalid = form.querySelector('[name="rating"]');
                else if (data.message.length < 20) invalid = form.querySelector('[name="message"]');
                if (invalid) invalid.focus();
                return;
            }

            const url = 'https://wa.me/' + whatsappNumber() + '?text=' + encodeURIComponent(buildMessage(data));
            openWhatsApp(url);
            showAlert(alertBox, 'info',
                'WhatsApp is opening with your review. Send the message there so our team can verify your order and publish approved feedback.',
                url);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

(function () {
    'use strict';

    const config = window.NOVA || {};
    const FALLBACK_WHATSAPP = '254793947137';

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

    function showAlert(form, type, message, linkUrl) {
        const card = form.parentNode;
        let alertEl = card.querySelector('[data-static-contact-alert]');
        if (!alertEl) {
            alertEl = document.createElement('div');
            alertEl.setAttribute('data-static-contact-alert', '');
            card.insertBefore(alertEl, form);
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

    function init() {
        const form = document.querySelector('form[data-static-contact]');
        if (!form) return;

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const fd = new FormData(form);
            const name = String(fd.get('name') || '').trim();
            const email = String(fd.get('email') || '').trim();
            const phone = String(fd.get('phone') || '').trim();
            const subject = String(fd.get('subject') || '').trim();
            const message = String(fd.get('message') || '').trim();
            const errors = [];
            if (!name) errors.push('Please enter your full name.');
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Please enter a valid email address.');
            if (!message) errors.push('Please enter your message.');
            if (errors.length) {
                showAlert(form, 'error', errors.join(' '));
                const invalid = !name ? form.querySelector('[name="name"]')
                    : (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? form.querySelector('[name="email"]') : form.querySelector('[name="message"]'));
                if (invalid) invalid.focus();
                return;
            }

            const lines = [
                'Hello NOVA TILES, I have an enquiry from your website.',
                '',
                'Name: ' + name,
                'Email: ' + email
            ];
            if (phone) lines.push('Phone: ' + phone);
            if (subject) lines.push('Subject: ' + subject);
            lines.push('', 'Message:', message);

            const url = 'https://wa.me/' + whatsappNumber() + '?text=' + encodeURIComponent(lines.join('\n'));
            openWhatsApp(url);
            showAlert(form, 'info',
                'WhatsApp is opening with your enquiry. Send the message there so our team can respond. If WhatsApp does not open, use the link below.',
                url);
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

(function () {
    'use strict';

    const config = window.NOVA || {};
    const DATA_URL = config.testimonialsUrl || 'data/testimonials.json';
    const STAR_PATH = '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3Z"></path>';
    const SHIELD_PATH = '<path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z"></path><path d="m8.5 11.5 2.5 2.5 4.5-4.5"></path>';
    const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function iconSvg(paths) {
        return '<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' +
            paths + '</svg>';
    }

    function starsHtml(rating) {
        const value = Math.max(1, Math.min(5, parseInt(rating, 10) || 1));
        let stars = '';
        for (let i = 1; i <= 5; i += 1) {
            stars += '<span class="rating-star' + (i <= value ? ' is-on' : '') + '">' +
                iconSvg(STAR_PATH) + '</span>';
        }
        return '<span class="rating-stars" role="img" aria-label="' + value + ' out of 5 stars">' + stars + '</span>';
    }

    function formatDate(value) {
        if (!value) return '';
        const date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) return '';
        return MONTHS[date.getUTCMonth()] + ' ' + date.getUTCFullYear();
    }

    function normalizeEntries(payload) {
        const source = Array.isArray(payload)
            ? payload
            : (payload && Array.isArray(payload.testimonials) ? payload.testimonials : []);
        const entries = [];

        source.forEach(function (entry) {
            if (!entry || typeof entry !== 'object') return;
            const displayName = String(entry.display_name || '').trim().slice(0, 80);
            const message = String(entry.message || '').trim().slice(0, 1600);
            const title = String(entry.title || '').trim().slice(0, 140);
            const rating = Math.max(0, Math.min(5, parseInt(entry.rating, 10) || 0));
            if (displayName.length < 2 || message.length < 20 || rating < 1) return;

            entries.push({
                display_name: displayName,
                rating: rating,
                title: title,
                message: message,
                created_label: formatDate(entry.created_at)
            });
        });

        return entries;
    }

    function renderCard(item) {
        const initial = (Array.from(item.display_name)[0] || '?').toUpperCase();
        const title = item.title ? '<h2>' + escapeHtml(item.title) + '</h2>' : '';
        const message = escapeHtml(item.message).replace(/\r?\n/g, '<br>');
        const customerMeta = 'Verified customer' +
            (item.created_label ? ' &middot; ' + escapeHtml(item.created_label) : '');

        return '<article class="testimonial-card">' +
            '<div class="testimonial-card__top">' +
                starsHtml(item.rating) +
                '<span class="testimonial-card__verified">' +
                    iconSvg(SHIELD_PATH) + ' Verified order' +
                '</span>' +
            '</div>' +
            title +
            '<blockquote>' + message + '</blockquote>' +
            '<footer class="testimonial-card__footer">' +
                '<span class="testimonial-card__avatar" aria-hidden="true">' + escapeHtml(initial) + '</span>' +
                '<div>' +
                    '<strong>' + escapeHtml(item.display_name) + '</strong>' +
                    '<span>' + customerMeta + '</span>' +
                '</div>' +
            '</footer>' +
        '</article>';
    }

    function fillSummaries(items) {
        const count = items.length;
        const total = items.reduce(function (sum, item) {
            return sum + item.rating;
        }, 0);
        const average = count ? Math.round((total / count) * 10) / 10 : 0;

        document.querySelectorAll('[data-testimonials-summary]').forEach(function (summary) {
            if (!count) {
                summary.hidden = true;
                summary.innerHTML = '';
                return;
            }

            const compact = summary.classList.contains('testimonials-summary--compact');
            const averageText = average.toFixed(1);
            const detail = compact
                ? '<strong>' + averageText + '/5</strong> from verified orders'
                : '<strong>' + averageText + ' out of 5</strong> from ' + count +
                    ' verified review' + (count === 1 ? '' : 's');

            summary.innerHTML = starsHtml(Math.max(1, Math.round(average))) + '<span>' + detail + '</span>';
            summary.hidden = false;
        });
    }

    function showError(message) {
        document.querySelectorAll('[data-testimonials-grid]').forEach(function (grid) {
            grid.hidden = true;
            grid.innerHTML = '';
        });
        document.querySelectorAll('[data-testimonials-empty]').forEach(function (empty) {
            empty.hidden = true;
        });
        document.querySelectorAll('[data-testimonials-actions]').forEach(function (actions) {
            actions.hidden = true;
        });
        fillSummaries([]);

        const errorBoxes = document.querySelectorAll('[data-testimonials-error]');
        errorBoxes.forEach(function (box) {
            box.hidden = false;
            if (message && !box.querySelector('p')) {
                box.innerHTML = '<div><p style="margin:0;">' + escapeHtml(message) + '</p></div>';
            }
        });
    }

    function init() {
        const grids = document.querySelectorAll('[data-testimonials-grid]');
        if (!grids.length) return;

        fetch(DATA_URL, { headers: { Accept: 'application/json' } })
            .then(function (response) {
                if (!response.ok) throw new Error('Request failed');
                return response.json();
            })
            .then(function (payload) {
                const entries = normalizeEntries(payload);

                document.querySelectorAll('[data-testimonials-error]').forEach(function (box) {
                    box.hidden = true;
                });

                grids.forEach(function (grid) {
                    const limit = Math.max(1, Math.min(24,
                        parseInt(grid.getAttribute('data-testimonials-limit'), 10) || 24));
                    const items = entries.slice(0, limit);

                    if (!items.length) {
                        grid.hidden = true;
                        grid.innerHTML = '';
                        return;
                    }

                    grid.innerHTML = items.map(renderCard).join('');
                    grid.hidden = false;
                });

                const shownCount = Math.min(entries.length, 24);
                if (!entries.length) {
                    fillSummaries([]);
                    document.querySelectorAll('[data-testimonials-empty]').forEach(function (empty) {
                        empty.hidden = false;
                    });
                    document.querySelectorAll('[data-testimonials-actions]').forEach(function (actions) {
                        actions.hidden = true;
                    });
                    return;
                }

                document.querySelectorAll('[data-testimonials-empty]').forEach(function (empty) {
                    empty.hidden = true;
                });
                document.querySelectorAll('[data-testimonials-actions]').forEach(function (actions) {
                    actions.hidden = false;
                });

                const firstGrid = grids[0];
                const limit = Math.max(1, Math.min(24,
                    parseInt(firstGrid.getAttribute('data-testimonials-limit'), 10) || 24));
                fillSummaries(entries.slice(0, Math.min(limit, shownCount)));
            })
            .catch(function () {
                showError('Customer stories could not be loaded right now. Please refresh the page or contact us on WhatsApp.');
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

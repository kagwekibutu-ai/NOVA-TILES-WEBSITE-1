(function () {
    'use strict';

    const config = window.NOVA || {};
    const DATA_URL = config.productsUrl || 'data/products.json';
    const PER_PAGE = 12;
    const ALLOWED_SORTS = ['recommended', 'newest', 'name_asc', 'price_asc', 'price_desc'];
    const SVG_OPEN = '<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">';
    const ICON_ARROW = SVG_OPEN + '<path d="M7 17 17 7"/><path d="M8 7h9v9"/></svg>';
    const ICON_SEARCH = SVG_OPEN + '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/></svg>';
    const ICON_CLOSE = SVG_OPEN + '<path d="m6 6 12 12M18 6 6 18"/></svg>';

    let dataPromise = null;

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalize(value) {
        return String(value == null ? '' : value).trim().toLowerCase();
    }

    function validSort(value) {
        return ALLOWED_SORTS.indexOf(value) !== -1 ? value : 'recommended';
    }

    function parsePage(value) {
        const n = parseInt(value || '1', 10);
        return Number.isFinite(n) && n > 0 ? n : 1;
    }

    function queryParam(url, name) {
        try {
            return new URL(url, window.location.href).searchParams.get(name) || '';
        } catch (error) {
            return '';
        }
    }

    function priceValue(product) {
        if (product.price === null || product.price === undefined || product.price === '') return null;
        const n = Number(product.price);
        return Number.isFinite(n) ? n : null;
    }

    function compareNames(a, b) {
        return String(a.name).localeCompare(String(b.name), 'en', { sensitivity: 'base' });
    }

    function sortProducts(products, sort) {
        const list = products.slice();
        if (sort === 'newest') {
            list.sort(function (a, b) {
                const byDate = String(b.created_at || '').localeCompare(String(a.created_at || ''));
                return byDate !== 0 ? byDate : (b.id - a.id);
            });
        } else if (sort === 'name_asc') {
            list.sort(compareNames);
        } else if (sort === 'price_asc' || sort === 'price_desc') {
            list.sort(function (a, b) {
                const ap = priceValue(a);
                const bp = priceValue(b);
                if (ap === null && bp === null) return compareNames(a, b);
                if (ap === null) return 1;
                if (bp === null) return -1;
                if (ap !== bp) return sort === 'price_asc' ? (ap - bp) : (bp - ap);
                return compareNames(a, b);
            });
        } else {
            list.sort(function (a, b) {
                const featured = Number(b.is_featured || 0) - Number(a.is_featured || 0);
                return featured !== 0 ? featured : (a.id - b.id);
            });
        }
        return list;
    }

    function setHidden(form, name, value) {
        if (!form) return;
        form.querySelectorAll('input[type="hidden"][name="' + name + '"]').forEach(function (input) {
            input.remove();
        });
        if (!value) return;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    }

    function cardHtml(p) {
        const name = escapeHtml(p.name);
        const url = escapeHtml(p.url);
        const category = escapeHtml(p.category_name || '');
        const image = escapeHtml(p.image || '');
        const shortDescription = escapeHtml(p.short_description || '');
        const priceLabel = escapeHtml(p.price_label || 'Request Price');
        let badge = '';
        if (Number(p.is_featured) === 1) {
            badge = '<span class="product-card__badge">Featured</span>';
        } else if (priceValue(p) === null) {
            badge = '<span class="product-card__badge product-card__badge--request">Price on Request</span>';
        }
        let action = '<span class="btn btn--outline btn--sm is-disabled">Unavailable</span>';
        if (p.orderable) {
            action = '<button class="btn btn--gold btn--sm" type="button" data-add-to-order' +
                ' data-id="' + Number(p.id) + '"' +
                ' data-name="' + name + '"' +
                ' data-category="' + category + '"' +
                ' data-price="' + priceLabel + '"' +
                ' data-image="' + image + '"' +
                ' data-url="' + url + '"' +
                ' data-desc="' + shortDescription + '">Add to Order</button>';
        }
        return '<article class="product-card">' +
            '<a class="product-card__media" href="' + url + '" aria-label="View ' + name + '">' +
            '<img src="' + image + '" alt="' + name + '" loading="lazy">' + badge + '</a>' +
            '<div class="product-card__body">' +
            '<p class="product-card__cat">' + category + '</p>' +
            '<h3 class="product-card__title"><a href="' + url + '">' + name + '</a></h3>' +
            '<p class="product-card__meta">' +
            '<span class="product-card__price">' + priceLabel + '</span>' +
            '<span class="product-card__avail ' + escapeHtml(p.availability_class || '') + '">' + escapeHtml(p.availability_label || '') + '</span>' +
            '</p>' +
            '<div class="product-card__actions">' + action +
            '<a class="icon-link" href="' + url + '" aria-label="View details for ' + name + '">' + ICON_ARROW + '</a>' +
            '</div></div></article>';
    }

    function emptyStateHtml(message, linkLabel, linkHref) {
        return '<div class="empty-state">' + ICON_SEARCH +
            '<h2>No products found</h2>' +
            '<p>' + message + '</p>' +
            '<a class="btn btn--gold" href="' + escapeHtml(linkHref) + '">' + escapeHtml(linkLabel) + '</a>' +
            '</div>';
    }

    function paginationHtml(totalPages, pageNum, urlFor, ariaLabel) {
        let html = '<nav class="pagination" aria-label="' + escapeHtml(ariaLabel) + '">';
        html += pageNum > 1
            ? '<a href="' + escapeHtml(urlFor(pageNum - 1)) + '" aria-label="Previous page">&larr;</a>'
            : '<span class="is-disabled" aria-hidden="true">&larr;</span>';
        const windowStart = Math.max(1, pageNum - 2);
        const windowEnd = Math.min(totalPages, pageNum + 2);
        if (windowStart > 1) {
            html += '<a href="' + escapeHtml(urlFor(1)) + '">1</a>';
            if (windowStart > 2) html += '<span class="is-disabled" aria-hidden="true">&hellip;</span>';
        }
        for (let i = windowStart; i <= windowEnd; i++) {
            html += i === pageNum
                ? '<span class="is-current" aria-current="page">' + i + '</span>'
                : '<a href="' + escapeHtml(urlFor(i)) + '">' + i + '</a>';
        }
        if (windowEnd < totalPages) {
            if (windowEnd < totalPages - 1) html += '<span class="is-disabled" aria-hidden="true">&hellip;</span>';
            html += '<a href="' + escapeHtml(urlFor(totalPages)) + '">' + totalPages + '</a>';
        }
        html += pageNum < totalPages
            ? '<a href="' + escapeHtml(urlFor(pageNum + 1)) + '" aria-label="Next page">&rarr;</a>'
            : '<span class="is-disabled" aria-hidden="true">&rarr;</span>';
        return html + '</nav>';
    }

    function showEmpty(root, grid, pagination, html) {
        if (pagination) pagination.remove();
        if (grid) {
            grid.outerHTML = html;
            return;
        }
        const existing = root.querySelector('.empty-state');
        if (existing) {
            existing.outerHTML = html;
            return;
        }
        root.insertAdjacentHTML('beforeend', html);
    }

    function paintGrid(root, grid, pagination, gridClass, itemsHtml, paginationMarkup) {
        const existingEmpty = root.querySelector('.empty-state');
        if (existingEmpty) existingEmpty.remove();
        let gridEl = grid;
        if (!gridEl) {
            gridEl = document.createElement('div');
            gridEl.className = gridClass;
            const container = root.querySelector('.container') || root;
            const filterPanel = root.querySelector('.type-filter-panel');
            if (pagination) {
                pagination.before(gridEl);
            } else if (filterPanel) {
                filterPanel.after(gridEl);
            } else {
                container.appendChild(gridEl);
            }
        }
        gridEl.innerHTML = itemsHtml;
        if (pagination) {
            if (paginationMarkup) pagination.outerHTML = paginationMarkup;
            else pagination.remove();
        } else if (paginationMarkup) {
            gridEl.insertAdjacentHTML('afterend', paginationMarkup);
        }
    }

    function loadData() {
        if (!dataPromise) {
            dataPromise = fetch(DATA_URL, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) throw new Error('Request failed');
                    return response.json();
                })
                .then(function (data) {
                    if (!data || !Array.isArray(data.products)) throw new Error('Invalid catalogue data');
                    return data;
                });
        }
        return dataPromise;
    }

    function loadFailureHtml() {
        return '<div class="empty-state">' + ICON_SEARCH +
            '<h2>Unable to load products</h2>' +
            '<p>Please check your connection and refresh the page to try again.</p>' +
            '</div>';
    }

    function productsQueryUrl(state) {
        const params = new URLSearchParams();
        if (state.category) params.set('category', state.category);
        if (state.q) params.set('q', state.q);
        if (state.sort && state.sort !== 'recommended') params.set('sort', state.sort);
        if (state.page && state.page > 1) params.set('page', String(state.page));
        const query = params.toString();
        return 'products.html' + (query ? '?' + query : '');
    }

    function setupProductsControls(root) {
        const params = new URLSearchParams(window.location.search);
        const state = {
            category: (params.get('category') || '').trim(),
            q: (params.get('q') || '').trim(),
            sort: validSort(params.get('sort') || 'recommended'),
            page: parsePage(params.get('page') || '1')
        };
        const links = Array.prototype.slice.call(document.querySelectorAll('.shop-filters .filter-list a'));
        const knownCategories = links.map(function (link) {
            return queryParam(link.getAttribute('href') || '', 'category');
        }).filter(Boolean);
        if (state.category && knownCategories.indexOf(state.category) === -1) {
            state.category = '';
        }
        let activeName = '';
        links.forEach(function (link) {
            const linkCategory = queryParam(link.getAttribute('href') || '', 'category');
            const href = productsQueryUrl({
                category: linkCategory,
                q: state.q,
                sort: state.sort,
                page: 1
            });
            link.setAttribute('href', href);
            const isActive = linkCategory === state.category;
            link.classList.toggle('is-active', isActive);
            if (isActive) {
                const label = link.querySelector('span');
                activeName = label ? label.textContent.trim() : '';
            }
        });
        state.categoryName = activeName;

        const searchForm = document.querySelector('.shop-filters .search-form');
        const searchInput = searchForm ? searchForm.querySelector('input[name="q"]') : null;
        const sortForm = root.querySelector('.sort-form');
        const sortSelect = sortForm ? sortForm.querySelector('select[name="sort"]') : null;
        if (searchForm) {
            if (searchInput) searchInput.value = state.q;
            setHidden(searchForm, 'category', state.category);
            setHidden(searchForm, 'sort', state.sort !== 'recommended' ? state.sort : '');
        }
        if (sortForm) {
            setHidden(sortForm, 'category', state.category);
            setHidden(sortForm, 'q', state.q);
            if (sortSelect) sortSelect.value = state.sort;
        }

        const searchGroup = document.querySelector('.shop-filters .filter-group');
        if (searchGroup) {
            const existingClear = searchGroup.querySelector('[data-static-clear-search]');
            if (existingClear) existingClear.remove();
            if (state.q) {
                const clearUrl = productsQueryUrl({
                    category: state.category,
                    q: '',
                    sort: state.sort,
                    page: 1
                });
                searchGroup.insertAdjacentHTML('beforeend',
                    '<p class="field-hint" data-static-clear-search style="margin-top:8px;">' +
                    '<a class="text-link" href="' + escapeHtml(clearUrl) + '">Clear search</a></p>');
            }
        }

        const hero = document.querySelector('.page-hero');
        if (hero) {
            const eyebrow = hero.querySelector('.eyebrow');
            const heading = hero.querySelector('h1');
            const text = hero.querySelector('.page-hero__text');
            const breadcrumb = hero.querySelector('.breadcrumb');
            if (state.category) {
                if (eyebrow) eyebrow.textContent = 'Collection';
                if (heading) heading.textContent = state.categoryName;
                if (text) {
                    text.textContent = 'Explore our ' + state.categoryName.toLowerCase() +
                        ' selection. Add pieces to your order list and continue on WhatsApp.';
                }
                if (breadcrumb) {
                    breadcrumb.innerHTML = '<a href="index.html">Home</a>' +
                        '<span class="breadcrumb__sep">/</span>' +
                        '<a href="products.html">Products</a>' +
                        '<span class="breadcrumb__sep">/</span>' +
                        '<span>' + escapeHtml(state.categoryName) + '</span>';
                }
                document.title = state.categoryName + ' \u2013 NOVA TILES';
            } else if (state.q) {
                if (eyebrow) eyebrow.textContent = 'Full Catalogue';
                if (heading) heading.textContent = 'Search results for \u201c' + state.q + '\u201d';
                document.title = 'Search results for \u201c' + state.q + '\u201d \u2013 NOVA TILES';
            }
        }
        return state;
    }

    function initProducts(root) {
        const state = setupProductsControls(root);
        const grid = root.querySelector('.shop-grid');
        const pagination = root.querySelector('.pagination');
        const countEl = root.querySelector('.shop-toolbar__count');

        loadData().then(function (data) {
            let list = data.products.slice();
            if (state.category) {
                list = list.filter(function (p) { return p.category_slug === state.category; });
            }
            if (state.q) {
                const needle = normalize(state.q);
                list = list.filter(function (p) {
                    return normalize(p.name).indexOf(needle) !== -1 ||
                        normalize(p.short_description).indexOf(needle) !== -1 ||
                        normalize(p.subcategory).indexOf(needle) !== -1;
                });
            }
            list = sortProducts(list, state.sort);

            if (!list.length) {
                if (countEl) countEl.innerHTML = '<strong>0</strong> products';
                const message = state.q
                    ? 'We could not find products matching \u201c' + escapeHtml(state.q) + '\u201d. Try a different term or browse the full catalogue.'
                    : 'There are no products in this category yet. Browse the full catalogue or contact our team for help.';
                showEmpty(root, grid, pagination, emptyStateHtml(message, 'View all products', 'products.html'));
                root.setAttribute('data-static-ready', 'true');
                return;
            }

            const total = list.length;
            const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
            const pageNum = Math.min(state.page, totalPages);
            const offset = (pageNum - 1) * PER_PAGE;
            const pageItems = list.slice(offset, offset + PER_PAGE);
            const currentGrid = root.querySelector('.shop-grid');

            if (countEl) {
                countEl.innerHTML = 'Showing <strong>' + (offset + 1) + '\u2013' + Math.min(offset + PER_PAGE, total) +
                    '</strong> of <strong>' + total + '</strong> products';
            }

            const markup = totalPages > 1
                ? paginationHtml(totalPages, pageNum, function (p) {
                    return productsQueryUrl({
                        category: state.category,
                        q: state.q,
                        sort: state.sort,
                        page: p
                    });
                }, 'Product pages')
                : '';
            paintGrid(root, currentGrid, root.querySelector('.pagination'), 'shop-grid',
                pageItems.map(cardHtml).join(''), markup);
            root.setAttribute('data-static-ready', 'true');
        }).catch(function (error) {
            if (window.console && console.error) console.error('[NOVA TILES] Catalogue load failed', error);
            showEmpty(root, root.querySelector('.shop-grid'), root.querySelector('.pagination'), loadFailureHtml());
            root.setAttribute('data-static-ready', 'true');
        });
    }

    function departmentQueryUrl(dept, state) {
        const params = new URLSearchParams();
        if (state.type) params.set('type', state.type);
        if (state.sort && state.sort !== 'recommended') params.set('sort', state.sort);
        if (state.page && state.page > 1) params.set('page', String(state.page));
        const query = params.toString();
        return 'department-' + dept + '.html' + (query ? '?' + query : '');
    }

    function setupDepartmentControls(root, dept, state) {
        const typeForm = root.querySelector('.type-filter-form');
        const typeSelect = typeForm ? typeForm.querySelector('select[name="type"]') : null;
        const sortForm = root.querySelector('.sort-form');
        const sortSelect = sortForm ? sortForm.querySelector('select[name="sort"]') : null;

        if (typeForm) {
            setHidden(typeForm, 'slug', '');
            setHidden(typeForm, 'sort', state.sort !== 'recommended' ? state.sort : '');
            if (typeSelect) {
                const hasOption = Array.prototype.some.call(typeSelect.options, function (option) {
                    return option.value === state.type;
                });
                typeSelect.value = hasOption ? state.type : '';
            }
            const oldClear = typeForm.querySelector('.type-filter-form__clear');
            if (oldClear) oldClear.remove();
            if (state.type) {
                const clearHref = departmentQueryUrl(dept, {
                    type: '',
                    sort: state.sort,
                    page: 1
                });
                typeForm.insertAdjacentHTML('beforeend',
                    '<a class="btn btn--outline btn--sm type-filter-form__clear" href="' + escapeHtml(clearHref) + '">' +
                    ICON_CLOSE + ' Clear type</a>');
            }
        }
        if (sortForm) {
            setHidden(sortForm, 'type', state.type);
            if (sortSelect) sortSelect.value = state.sort;
        }
    }

    function initDepartment(root) {
        const dept = root.getAttribute('data-department') || '';
        const deptName = root.getAttribute('data-department-name') || dept;
        const params = new URLSearchParams(window.location.search);
        const state = {
            type: (params.get('type') || '').trim(),
            sort: validSort(params.get('sort') || 'recommended'),
            page: parsePage(params.get('page') || '1')
        };
        setupDepartmentControls(root, dept, state);
        const grid = root.querySelector('.product-grid');
        const pagination = root.querySelector('.pagination');
        const countEl = root.querySelector('.type-filter-panel .shop-toolbar__count');

        loadData().then(function (data) {
            let list = data.products.filter(function (p) { return p.department === dept; });
            if (state.type) {
                const wantedType = normalize(state.type);
                list = list.filter(function (p) { return normalize(p.subcategory) === wantedType; });
            }
            list = sortProducts(list, state.sort);

            if (!list.length) {
                if (countEl) countEl.innerHTML = '<strong>0</strong> products';
                let message;
                let linkLabel;
                let linkHref;
                if (state.type) {
                    message = 'We could not find any ' + escapeHtml(state.type.toLowerCase()) +
                        ' listed at the moment. Clear the type filter or browse everything in ' + escapeHtml(deptName) + '.';
                    linkLabel = 'View all ' + deptName;
                    linkHref = departmentQueryUrl(dept, { type: '', sort: state.sort, page: 1 });
                } else {
                    message = 'There are no products in this main category yet. Browse another category or contact our team for help.';
                    linkLabel = 'View main categories';
                    linkHref = 'index.html#main-categories';
                }
                showEmpty(root, grid, pagination, emptyStateHtml(message, linkLabel, linkHref));
                root.setAttribute('data-static-ready', 'true');
                return;
            }

            const total = list.length;
            const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
            const pageNum = Math.min(state.page, totalPages);
            const offset = (pageNum - 1) * PER_PAGE;
            const pageItems = list.slice(offset, offset + PER_PAGE);
            const currentGrid = root.querySelector('.product-grid');

            if (countEl) {
                countEl.innerHTML = 'Showing <strong>' + (offset + 1) + '\u2013' + Math.min(offset + PER_PAGE, total) +
                    '</strong> of <strong>' + total + '</strong> ' + (total === 1 ? 'product' : 'products') +
                    (state.type ? ' in <strong>' + escapeHtml(state.type) + '</strong>' : '');
            }

            const markup = totalPages > 1
                ? paginationHtml(totalPages, pageNum, function (p) {
                    return departmentQueryUrl(dept, {
                        type: state.type,
                        sort: state.sort,
                        page: p
                    });
                }, deptName + ' product pages')
                : '';
            paintGrid(root, currentGrid, root.querySelector('.pagination'), 'product-grid',
                pageItems.map(cardHtml).join(''), markup);
            root.setAttribute('data-static-ready', 'true');
        }).catch(function (error) {
            if (window.console && console.error) console.error('[NOVA TILES] Department load failed', error);
            showEmpty(root, root.querySelector('.product-grid'), root.querySelector('.pagination'), loadFailureHtml());
            root.setAttribute('data-static-ready', 'true');
        });
    }

    function init() {
        const productsRoot = document.querySelector('[data-static-catalogue="products"]');
        const departmentRoot = document.querySelector('[data-static-catalogue="department"]');
        if (productsRoot) initProducts(productsRoot);
        if (departmentRoot) initDepartment(departmentRoot);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

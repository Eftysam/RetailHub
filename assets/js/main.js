/**
 * RetailHub - Customer Storefront JavaScript
 */
document.addEventListener('DOMContentLoaded', () => {
    // Auto-dismiss non-error flash alerts smoothly after 5 seconds
    document.querySelectorAll('.rh-flash-container .alert-success, .rh-flash-container .alert-info').forEach((alertEl) => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            bsAlert.close();
        }, 5000);
    });

    // Progressive enhancement for Shop Catalog via JSON API fetch()
    const shopApp = document.getElementById('shopCatalogApp');
    if (!shopApp || typeof window.fetch !== 'function') {
        return;
    }

    window.rhShopAjaxActive = true;

    const apiUrl      = shopApp.dataset.apiUrl;
    const shopUrl     = shopApp.dataset.shopUrl;
    const cartUrl     = shopApp.dataset.cartUrl;
    const wishlistUrl = shopApp.dataset.wishlistUrl;
    const csrfToken   = shopApp.dataset.csrf;

    const filterForm     = document.getElementById('shopFilterForm');
    const sortSelect     = document.getElementById('sortSelect');
    const categoryLinks  = document.querySelectorAll('#shopCategoryList .rh-filter-link');
    const catInput       = document.getElementById('filterCategoryInput');
    const sortInput      = document.getElementById('filterSortInput');
    const searchInput    = document.getElementById('filterSearch');
    const availSelect    = document.getElementById('filterAvailability');
    const minPriceInput  = document.getElementById('filterMinPrice');
    const maxPriceInput  = document.getElementById('filterMaxPrice');
    const clearBtn       = document.getElementById('shopClearFiltersBtn');
    const resetBtn       = document.getElementById('shopResetBtn');

    const loadingEl      = document.getElementById('shopLoadingState');
    const errorEl        = document.getElementById('shopErrorState');
    const errorMsgEl     = document.getElementById('shopErrorMessage');
    const retryBtn       = document.getElementById('shopRetryBtn');
    const containerEl    = document.getElementById('shopProductsContainer');
    const summaryEl      = document.getElementById('shopResultsSummary');
    const pageIndicator  = document.getElementById('shopPageIndicator');
    const headingTitle   = document.getElementById('shopHeadingTitle');

    let lastQueryParams = new URLSearchParams(window.location.search);

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function buildFilterParams(pageNumber = 1) {
        const params = new URLSearchParams();
        const search   = searchInput.value.trim();
        const category = catInput.value.trim();
        const avail    = availSelect.value;
        const sort     = sortSelect.value;
        const minPrice = minPriceInput.value.trim();
        const maxPrice = maxPriceInput.value.trim();

        if (search !== '') params.set('search', search);
        if (category !== '' && category !== '0') params.set('category', category);
        if (avail !== 'all') params.set('availability', avail);
        if (sort !== 'newest') params.set('sort', sort);
        if (minPrice !== '') params.set('min_price', minPrice);
        if (maxPrice !== '') params.set('max_price', maxPrice);
        if (pageNumber > 1) params.set('page', String(pageNumber));

        return params;
    }

    function syncControlsFromParams(params) {
        searchInput.value   = params.get('search') || '';
        const catId         = params.get('category') || '0';
        catInput.value      = catId === '0' ? '' : catId;
        availSelect.value   = params.get('availability') || 'all';
        const sortVal       = params.get('sort') || 'newest';
        sortSelect.value    = sortVal;
        sortInput.value     = sortVal;
        minPriceInput.value = params.get('min_price') || '';
        maxPriceInput.value = params.get('max_price') || '';

        let activeCatName = 'All Products';
        categoryLinks.forEach((link) => {
            const isMatch = link.dataset.categoryId === catId;
            link.classList.toggle('active', isMatch);
            if (isMatch) {
                activeCatName = link.dataset.categoryName || 'All Products';
            }
        });
        headingTitle.textContent = activeCatName;

        const hasFilters = Boolean(
            searchInput.value.trim() ||
            (catId !== '0') ||
            availSelect.value !== 'all' ||
            minPriceInput.value.trim() ||
            maxPriceInput.value.trim()
        );
        clearBtn.classList.toggle('d-none', !hasFilters);
    }

    function renderProductCard(product) {
        const isInStock = Number(product.stock_quantity) > 0;
        const stockText = isInStock ? `${Number(product.stock_quantity)} left` : 'Unavailable';
        const badgeCls  = escapeHtml(product.stock_status.badge);
        const badgeLbl  = escapeHtml(product.stock_status.label);
        const textCls   = escapeHtml(product.stock_status.text_class);

        const addToCartBtn = isInStock ? `
            <form action="${escapeHtml(cartUrl)}" method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="${escapeHtml(csrfToken)}">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="${Number(product.product_id)}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-accent btn-sm rounded-pill px-3" title="Add to Cart" aria-label="Add to Cart">
                    <i class="bi bi-cart-plus"></i>
                </button>
            </form>
        ` : '';

        return `
            <div class="col-sm-6 col-xl-4">
                <article class="rh-product-card">
                    <a href="${escapeHtml(product.details_url)}" class="rh-product-thumb text-decoration-none">
                        <img src="${escapeHtml(product.image_url)}" alt="${escapeHtml(product.product_name)}" loading="lazy">
                        <span class="badge bg-${badgeCls} position-absolute top-0 start-0 m-2 rounded-pill px-2 py-1 shadow-sm" style="font-size: 0.72rem;">
                            ${badgeLbl}
                        </span>
                    </a>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="mb-1">
                            <a href="${escapeHtml(product.category_url)}" class="text-decoration-none text-accent fw-semibold" style="font-size: 0.78rem;">
                                ${escapeHtml(product.category_name)}
                            </a>
                        </div>
                        <h3 class="h6 fw-bold mb-2">
                            <a href="${escapeHtml(product.details_url)}" class="text-decoration-none text-navy stretched-link-title">
                                ${escapeHtml(product.product_name)}
                            </a>
                        </h3>
                        <p class="text-muted small mb-3 flex-grow-1">${escapeHtml(product.description_short)}</p>
                        <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                            <span class="rh-price fs-5">${escapeHtml(product.price_formatted)}</span>
                            <small class="${textCls} fw-medium">${escapeHtml(stockText)}</small>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="${escapeHtml(product.details_url)}" class="btn btn-navy btn-sm flex-grow-1 rounded-pill">
                                <i class="bi bi-eye me-1"></i> View Details
                            </a>
                            <form action="${escapeHtml(wishlistUrl)}" method="POST" class="d-inline">
                                <input type="hidden" name="csrf_token" value="${escapeHtml(csrfToken)}">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="${Number(product.product_id)}">
                                <button type="submit" class="btn btn-outline-navy btn-sm rounded-pill px-2" title="Save to Wishlist" aria-label="Save to Wishlist">
                                    <i class="bi bi-heart"></i>
                                </button>
                            </form>
                            ${addToCartBtn}
                        </div>
                    </div>
                </article>
            </div>
        `;
    }

    function renderPagination(currentPage, totalPages) {
        if (totalPages <= 1) return '';
        let items = '';

        const prevDisabled = currentPage <= 1 ? 'disabled' : '';
        items += `<li class="page-item ${prevDisabled}"><a class="page-link" href="#" data-page="${Math.max(1, currentPage - 1)}">Previous</a></li>`;

        for (let p = 1; p <= totalPages; p++) {
            const active = p === currentPage ? 'active' : '';
            items += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${p}">${p}</a></li>`;
        }

        const nextDisabled = currentPage >= totalPages ? 'disabled' : '';
        items += `<li class="page-item ${nextDisabled}"><a class="page-link" href="#" data-page="${Math.min(totalPages, currentPage + 1)}">Next</a></li>`;

        return `<nav aria-label="Product pagination" class="mt-5"><ul class="pagination justify-content-center">${items}</ul></nav>`;
    }

    async function loadProducts(params, pushHistory = true) {
        lastQueryParams = params;
        syncControlsFromParams(params);

        errorEl.classList.add('d-none');
        errorEl.classList.remove('d-flex');
        loadingEl.classList.remove('d-none');
        containerEl.classList.add('opacity-50');

        const queryString = params.toString();
        const requestUrl  = queryString ? `${apiUrl}?${queryString}` : apiUrl;

        try {
            const response = await fetch(requestUrl, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
            });

            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.error || 'Failed to load products.');
            }

            if (pushHistory) {
                const nextBrowserUrl = queryString ? `${shopUrl}?${queryString}` : shopUrl;
                window.history.pushState({ query: queryString }, '', nextBrowserUrl);
            }

            const count = payload.products.length;
            const total = Number(payload.total);
            const searchKw = params.get('search') || '';
            summaryEl.innerHTML = `Showing ${count} of ${total} product${total === 1 ? '' : 's'}` +
                (searchKw ? ` for "<strong>${escapeHtml(searchKw)}</strong>"` : '');
            pageIndicator.innerHTML = `Page <strong>${Number(payload.page)}</strong> of <strong>${Number(payload.total_pages)}</strong>`;

            if (count === 0) {
                containerEl.innerHTML = `
                    <div class="rh-card p-5 text-center">
                        <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-search"></i></div>
                        <h2 class="h5 fw-bold text-navy">No matching products found</h2>
                        <p class="text-muted small mb-4">Try adjusting your search keywords, category selection, or BDT price range.</p>
                        <button type="button" class="btn btn-accent rounded-pill px-4 js-shop-reset">Browse All Products</button>
                    </div>
                `;
            } else {
                const cardsHtml = payload.products.map(renderProductCard).join('');
                const pagHtml   = renderPagination(Number(payload.page), Number(payload.total_pages));
                containerEl.innerHTML = `<div class="row g-4">${cardsHtml}</div>${pagHtml}`;
            }
        } catch (err) {
            errorMsgEl.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i> ${escapeHtml(err.message || 'Unable to load products.')}`;
            errorEl.classList.remove('d-none');
            errorEl.classList.add('d-flex');
        } finally {
            loadingEl.classList.add('d-none');
            containerEl.classList.remove('opacity-50');
        }
    }

    // Event bindings
    filterForm.addEventListener('submit', (e) => {
        e.preventDefault();
        loadProducts(buildFilterParams(1));
    });

    sortSelect.addEventListener('change', () => {
        sortInput.value = sortSelect.value;
        loadProducts(buildFilterParams(1));
    });

    categoryLinks.forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            catInput.value = link.dataset.categoryId === '0' ? '' : (link.dataset.categoryId || '');
            loadProducts(buildFilterParams(1));
        });
    });

    [clearBtn, resetBtn].forEach((btn) => {
        if (!btn) return;
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            loadProducts(new URLSearchParams());
        });
    });

    containerEl.addEventListener('click', (e) => {
        const pageLink = e.target.closest('a.page-link[data-page]');
        if (pageLink) {
            e.preventDefault();
            const targetPage = Number(pageLink.dataset.page || 1);
            loadProducts(buildFilterParams(targetPage));
            return;
        }
        if (e.target.closest('.js-shop-reset')) {
            e.preventDefault();
            loadProducts(new URLSearchParams());
        }
    });

    retryBtn.addEventListener('click', () => {
        loadProducts(lastQueryParams, false);
    });

    window.addEventListener('popstate', () => {
        loadProducts(new URLSearchParams(window.location.search), false);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('new-businesses-grid');
    if (!grid) return;

    const loading = document.getElementById('new-businesses-loading');
    const errorBox = document.getElementById('new-businesses-error');
    const retryButton = document.getElementById('new-businesses-retry');
    const trigger = document.getElementById('new-businesses-scroll-trigger');
    const bottom = document.getElementById('new-businesses-bottom');
    const emptyState = document.getElementById('new-businesses-empty');

    const apiUrl = grid.dataset.apiUrl;
    const businessBaseUrl = grid.dataset.businessBaseUrl;
    const baseUrl = grid.dataset.baseUrl;
    let loadedCount = Number.parseInt(grid.dataset.initialCount || '0', 10);
    let loadCycles = 0;
    const maxLoadCycles = 5;
    const batchSize = 15;
    let isLoading = false;
    let hasMore = grid.dataset.hasMore === '1';
    let observer = null;

    const setLoading = (state) => {
        isLoading = state;
        if (loading) loading.hidden = !state;
        if (state && errorBox) errorBox.hidden = true;
        if (retryButton) retryButton.disabled = state;
    };

    const normalizeImageUrl = (path) => {
        if (!path) return `${baseUrl}assest/banners/baner1.png`;
        if (/^(https?:)?\/\//i.test(path) || path.startsWith('/')) return path;
        return `${baseUrl}${path.replace(/^\/+/, '')}`;
    };

    const createElement = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    };

    const createBusinessCard = (business) => {
        const article = createElement('article', 'new-business-card');
        const url = `${businessBaseUrl}${encodeURIComponent(String(business.id ?? ''))}`;

        const imageLink = createElement('a', 'new-business-image');
        imageLink.href = url;
        const image = document.createElement('img');
        image.src = normalizeImageUrl(business.image_path);
        image.alt = business.name || 'کسب‌وکار محلی';
        image.loading = 'lazy';
        imageLink.appendChild(image);

        const info = createElement('div', 'new-business-info');
        info.appendChild(createElement('span', 'new-business-category', business.category_name || 'کسب‌وکار محلی'));

        const heading = createElement('h3');
        const titleLink = createElement('a', '', business.name || 'کسب‌وکار محلی');
        titleLink.href = url;
        heading.appendChild(titleLink);
        info.appendChild(heading);
        info.appendChild(createElement('p', '', business.description || ''));

        const location = createElement('div', 'new-business-location');
        location.appendChild(createElement('span', '', '📍'));
        const locationParts = [business.parent_location_name, business.location_name].filter(Boolean);
        location.appendChild(createElement('span', '', business.address || [...new Set(locationParts)].join('، ') || 'محدوده ثبت نشده'));
        info.appendChild(location);

        const footer = createElement('div', 'new-business-footer');
        const detailsLink = createElement('a');
        detailsLink.href = url;
        detailsLink.appendChild(document.createTextNode('مشاهده کسب‌وکار'));
        detailsLink.appendChild(createElement('span', '', '←'));
        footer.appendChild(detailsLink);
        info.appendChild(footer);

        article.append(imageLink, info);
        return article;
    };

    const finishLoading = () => {
        hasMore = false;
        if (observer) observer.disconnect();
        if (trigger) trigger.hidden = true;
        if (bottom) bottom.hidden = false;
    };

    const loadBusinesses = async () => {
        if (isLoading || !hasMore || loadCycles >= maxLoadCycles) return;

        setLoading(true);

        try {
            const response = await fetch(`${apiUrl}?offset=${loadedCount}&limit=${batchSize}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const result = await response.json();
            if (!result.success || !Array.isArray(result.businesses)) {
                throw new Error(result.message || 'پاسخ نامعتبر از سرور دریافت شد.');
            }

            result.businesses.forEach((business) => grid.appendChild(createBusinessCard(business)));
            loadedCount += result.businesses.length;
            loadCycles += 1;

            if (emptyState && loadedCount > 0) emptyState.remove();

            if (result.businesses.length < batchSize || !result.has_more || loadCycles >= maxLoadCycles) {
                finishLoading();
            }
        } catch (error) {
            console.error('Latest businesses loading failed:', error);
            if (errorBox) errorBox.hidden = false;
        } finally {
            setLoading(false);
        }
    };

    if (retryButton) retryButton.addEventListener('click', loadBusinesses);

    if (!hasMore) {
        finishLoading();
        return;
    }

    if ('IntersectionObserver' in window) {
        observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) loadBusinesses();
        }, { root: null, rootMargin: '250px 0px', threshold: 0 });
        if (trigger) observer.observe(trigger);
    } else {
        window.addEventListener('scroll', () => {
            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 250) {
                loadBusinesses();
            }
        }, { passive: true });
    }
});

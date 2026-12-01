/* =====================================
   Business List - Database + Infinite Scroll
===================================== */

// گزینه‌های فیلتر از API داخلی و دیتابیس دریافت می‌شوند.
const FILTER_OPTIONS_ENDPOINT = `${document.getElementById("businessGrid")?.dataset.apiUrl || ""}`;

// =====================================
// 1. DOM Elements
// =====================================
const businessGrid = document.getElementById("businessGrid");
const businessSearchForm = document.getElementById("businessSearchForm");
const businessSearchInput = document.getElementById("businessSearchInput");
const businessSort = document.getElementById("businessSort");
const businessCount = document.getElementById("businessCount");
const businessLoading = document.getElementById("businessLoading");
const businessEmpty = document.getElementById("businessEmpty");
const businessError = document.getElementById("businessError");
const retryBusinessLoad = document.getElementById("retryBusinessLoad");
const activeFilters = document.getElementById("activeFilters");
const clearAllFilters = document.getElementById("clearAllFilters");
const applyFilters = document.getElementById("applyFilters");
const resetFilters = document.getElementById("resetFilters");
const filtersOffcanvasElement = document.getElementById("businessFilters");
const filterProvince = document.getElementById("filterProvince");
const filterCity = document.getElementById("filterCity");
const filterNeighborhood = document.getElementById("filterNeighborhood");
const filterCategory = document.getElementById("filterCategory");
const categoryFilterStatus = document.getElementById("categoryFilterStatus");
const categoryPicker = document.getElementById("categoryPicker");
const categoryPickerList = document.getElementById("categoryPickerList");
const categoryPickerHeading = document.getElementById("categoryPickerHeading");
const categoryPickerBreadcrumb = document.getElementById("categoryPickerBreadcrumb");
const categoryPickerBack = document.getElementById("categoryPickerBack");
const categoryPickerSelectedLabel = document.getElementById("categoryPickerSelectedLabel");
const clearCategorySelection = document.getElementById("clearCategorySelection");
const locationFilterStatus = document.getElementById("locationFilterStatus");
const retryLocationLoad = document.getElementById("retryLocationLoad");
const businessScrollTrigger = document.getElementById("businessScrollTrigger");
const businessListEnd = document.getElementById("businessListEnd");
const businessListHeadingTitle = document.querySelector(".business-list-heading h2");
const businessBreadcrumb = document.querySelector(".breadcrumb-section .breadcrumb");
const businessBreadcrumbSection = document.querySelector(".breadcrumb-section");

// فیلترهای ورودی از صفحات دیگر؛ در پنل نمایش داده می‌شوند و قابل تغییر هستند.
const businessContextFilters = (() => {
    const query = new URLSearchParams(window.location.search);
    const allowedKeys = [
        "context_category_id",
        "context_province_id",
        "context_city_id",
        "context_neighborhood_id",
        "exclude_business_id"
    ];
    const result = {};
    allowedKeys.forEach(key => {
        const value = query.get(key);
        if (value && /^[1-9][0-9]*$/.test(value)) result[key] = value;
    });
    return result;
})();

// همگام‌سازی فیلترهای قابل ویرایش با پارامترهای context در نشانی صفحه.
function syncContextFiltersFromUI() {
    const values = {
        context_province_id: filterProvince.value,
        context_city_id: filterCity.value,
        context_neighborhood_id: filterNeighborhood.value,
        context_category_id: filterCategory.value
    };

    Object.entries(values).forEach(([key, value]) => {
        if (!Object.prototype.hasOwnProperty.call(businessContextFilters, key)) return;
        if (value && /^[1-9][0-9]*$/.test(String(value))) {
            businessContextFilters[key] = String(value);
        } else {
            delete businessContextFilters[key];
        }
    });

    const url = new URL(window.location.href);
    Object.entries(businessContextFilters).forEach(([key, value]) => url.searchParams.set(key, value));
    ["context_province_id", "context_city_id", "context_neighborhood_id", "context_category_id"].forEach(key => {
        if (!businessContextFilters[key]) url.searchParams.delete(key);
    });
    window.history.replaceState({}, "", url.toString());
}

const state = {
    businesses: [],
    filteredBusinesses: [],
    searchTerm: "",
    sortType: "newest",
    filters: {
        provinceId: businessContextFilters.context_province_id || "",
        cityId: businessContextFilters.context_city_id || "",
        neighborhoodId: businessContextFilters.context_neighborhood_id || "",
        rating: 0,
        categoryId: businessContextFilters.context_category_id || "",
        categoryFilterActive: Boolean(businessContextFilters.context_category_id),
        openOnly: false
    },
    offset: 0,
    hasMore: true,
    isLoading: false,
    hasError: false,
    requestVersion: 0,
    requestController: null
};

let searchDebounceTimer = null;
let provinces = [];
let cities = [];
let neighborhoods = [];
let categories = [];
let categoriesByParent = new Map();
let categoryNavigationStack = [];
let categoryRequestVersion = 0;
let cityRequestVersion = 0;
let neighborhoodRequestVersion = 0;
let businessObserver = null;

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
    })[character]);
}

function toPersianNumber(number) {
    return Number(number || 0).toLocaleString("fa-IR");
}

function formatRating(value, count) {
    if (!Number(count)) return "بدون امتیاز";
    return Number(value).toLocaleString("fa-IR", { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}

function showLoading() {
    businessLoading.classList.remove("d-none");
    businessError.classList.add("d-none");
    if (state.businesses.length === 0) {
        businessGrid.classList.add("d-none");
        businessEmpty.classList.add("d-none");
    }
}

function hideLoading() {
    businessLoading.classList.add("d-none");
}

async function getBusinesses(offset, signal) {
    const params = new URLSearchParams({
        businesses_ajax: "1",
        offset: String(offset)
    });
    const categoryId = businessGrid.dataset.categoryId;
    if (categoryId && !state.filters.categoryFilterActive) params.set("category_id", categoryId);
    if (state.searchTerm) params.set("search", state.searchTerm);
    if (state.filters.categoryFilterActive) params.set("category_filter_active", "1");
    Object.entries(state.filters).forEach(([key, value]) => {
        const apiKey = { provinceId: "province_id", cityId: "city_id", neighborhoodId: "neighborhood_id", categoryId: "category_id" }[key];
        const contextKey = {
            provinceId: "context_province_id",
            cityId: "context_city_id",
            neighborhoodId: "context_neighborhood_id",
            categoryId: "context_category_id"
        }[key];
        if (apiKey && value && !(contextKey && businessContextFilters[contextKey])) {
            params.set(apiKey, String(value));
        }
    });
    if (state.filters.rating) params.set("rating", String(state.filters.rating));
    if (state.filters.openOnly) params.set("open_only", "1");

    // محدودیت‌های زمینه‌ای در تمام درخواست‌ها، از جمله Infinite Scroll، حفظ می‌شوند.
    Object.entries(businessContextFilters).forEach(([key, value]) => {
        params.set(key, value);
    });

    params.set("sort", state.sortType);

    const response = await fetch(`${businessGrid.dataset.apiUrl}?${params.toString()}`, {
        method: "GET",
        headers: { "Accept": "application/json" },
        credentials: "same-origin",
        cache: "no-store",
        signal
    });

    if (!response.ok) throw new Error("دریافت کسب‌وکارها ناموفق بود.");
    const result = await response.json();
    if (!result.success || !Array.isArray(result.businesses)) {
        throw new Error(result.message || "پاسخ سرور معتبر نیست.");
    }
    return result;
}

function normalizeBusiness(item) {
    return {
        id: String(item.id),
        name: item.name || "کسب‌وکار محلی",
        description: item.description || "",
        address: item.address || "",
        categoryName: item.category_name || "کسب‌وکار محلی",
        locationName: item.location_name || "",
        cityName: item.city_name || "",
        imagePath: item.image_path || "",
        rating: Number(item.rating_average || 0),
        reviews: Number(item.rating_count || 0),
        registeredAt: item.published_at || "",
        provinceId: item.province_id ? String(item.province_id) : "",
        provinceName: item.province_name || "",
        cityId: item.city_id ? String(item.city_id) : "",
        neighborhoodId: item.location_id && item.location_id !== item.city_id ? String(item.location_id) : "",
        neighborhoodName: item.location_name || "",
        areaName: item.location_name || "",
        isOpenNow: item.is_open_now === null || item.is_open_now === undefined
            ? null
            : Number(item.is_open_now) === 1
    };
}

async function loadBusinesses() {
    if (state.isLoading || !state.hasMore) return;

    state.isLoading = true;
    state.hasError = false;
    const requestVersion = state.requestVersion;
    const controller = new AbortController();
    state.requestController = controller;
    retryBusinessLoad.disabled = true;
    showLoading();

    try {
        const result = await getBusinesses(state.offset, controller.signal);
        if (requestVersion !== state.requestVersion) return;

        const newBusinesses = result.businesses.map(normalizeBusiness);
        state.businesses.push(...newBusinesses);
        state.offset += newBusinesses.length;
        state.hasMore = newBusinesses.length > 0 && Boolean(result.has_more);

        applySearchAndFilters();
        if (!state.hasMore) {
            businessListEnd.classList.toggle("d-none", state.businesses.length === 0);
            businessScrollTrigger.hidden = true;
            if (businessObserver) businessObserver.disconnect();
        }
    } catch (error) {
        if (error.name === "AbortError" || requestVersion !== state.requestVersion) return;
        console.error("Business list loading error:", error);
        state.hasError = true;
        businessError.classList.remove("d-none");
        businessScrollTrigger.hidden = true;
    } finally {
        if (requestVersion === state.requestVersion) {
            state.isLoading = false;
            state.requestController = null;
            retryBusinessLoad.disabled = false;
            hideLoading();
        }
    }
}

function startBusinessSearch(searchTerm) {
    const normalizedTerm = String(searchTerm || "").trim();
    if (normalizedTerm === state.searchTerm) return;

    state.searchTerm = normalizedTerm;
    state.requestVersion++;
    if (state.requestController) state.requestController.abort();
    state.requestController = null;
    state.isLoading = false;
    state.hasError = false;
    state.businesses = [];
    state.filteredBusinesses = [];
    state.offset = 0;
    state.hasMore = true;

    businessGrid.innerHTML = "";
    businessGrid.classList.add("d-none");
    businessEmpty.classList.add("d-none");
    businessError.classList.add("d-none");
    businessListEnd.classList.add("d-none");
    businessScrollTrigger.hidden = false;

    if (businessObserver) businessObserver.observe(businessScrollTrigger);
    loadBusinesses();
}

function applySearchAndFilters() {
    // ترتیب نتایج در سرور اعمال می‌شود تا تمام صفحات Infinite Scroll یک ترتیب ثابت داشته باشند.
    state.filteredBusinesses = [...state.businesses];
    renderBusinesses();
    renderActiveFilters();
}

function resolveImageUrl(path) {
    if (!path) return "";
    if (/^(https?:)?\/\//i.test(path) || path.startsWith("/")) return path;
    return `${businessGrid.dataset.baseUrl || ""}${path.replace(/^\/+/, "")}`;
}

function createBusinessCard(business) {
    const businessUrl = `${businessGrid.dataset.businessBaseUrl}${encodeURIComponent(business.id)}`;
    const imageUrl = resolveImageUrl(business.imagePath);
    const imageMarkup = imageUrl
        ? `<img src="${escapeHTML(imageUrl)}" alt="${escapeHTML(business.name)}" loading="lazy" decoding="async">`
        : `<div class="business-card-placeholder"><i class="bi bi-shop"></i></div>`;
    const ratingText = formatRating(business.rating, business.reviews);
    const locationText = business.address || [business.cityName, business.locationName].filter(Boolean).join("، ") || "محدوده ثبت نشده";
    const statusMarkup = business.isOpenNow === null
        ? '<span class="business-card-status unknown">ساعات کاری ثبت نشده</span>'
        : business.isOpenNow
            ? '<span class="business-card-status">اکنون باز است</span>'
            : '<span class="business-card-status closed">اکنون بسته است</span>';

    return `
        <article class="business-card">
            <a class="business-card-image" href="${escapeHTML(businessUrl)}" aria-label="مشاهده ${escapeHTML(business.name)}">
                ${imageMarkup}
            </a>
            <div class="business-card-content">
                <h3 class="business-card-title"><a href="${escapeHTML(businessUrl)}">${escapeHTML(business.name)}</a></h3>
                <p class="business-card-description">${escapeHTML(business.description)}</p>
                <div class="business-card-info">
                    <div class="business-card-info-item"><i class="bi bi-geo-alt"></i><span>${escapeHTML(locationText)}</span></div>
                    <div class="business-card-info-item"><i class="bi bi-grid"></i><span>${escapeHTML(business.categoryName)}</span></div>
                </div>
                <div class="business-card-meta">
                    <div class="business-card-rating"><i class="bi bi-star-fill"></i> ${escapeHTML(ratingText)}
                        <small>(${toPersianNumber(business.reviews)} نظر)</small>
                    </div>
                    ${statusMarkup}
                </div>
                <div class="business-card-footer"><a href="${escapeHTML(businessUrl)}">مشاهده اطلاعات <i class="bi bi-arrow-left"></i></a></div>
            </div>
        </article>`;
}

function renderBusinesses() {
    hideLoading();
    businessError.classList.add("d-none");
    if (state.filteredBusinesses.length === 0) {
        businessGrid.innerHTML = "";
        businessGrid.classList.add("d-none");
        businessEmpty.classList.toggle("d-none", state.businesses.length > 0 && state.hasMore && !state.searchTerm);
        if (state.businesses.length === 0 && !state.hasMore) businessEmpty.classList.remove("d-none");
        return;
    }
    businessEmpty.classList.add("d-none");
    businessGrid.classList.remove("d-none");
    businessGrid.innerHTML = state.filteredBusinesses.map(createBusinessCard).join("");
}

function renderActiveFilters() {
    activeFilters.querySelectorAll(".active-filter-tag").forEach(tag => tag.remove());

    const filters = [];
    const provinceName = provinces.find(item => String(item.id) === String(state.filters.provinceId))?.name;
    const cityName = cities.find(item => String(item.id) === String(state.filters.cityId))?.name;
    const neighborhoodName = neighborhoods.find(item => String(item.id) === String(state.filters.neighborhoodId))?.name;

    if (provinceName) filters.push({ key: "provinceId", label: `استان: ${provinceName}` });
    if (cityName) filters.push({ key: "cityId", label: `شهر: ${cityName}` });
    if (neighborhoodName) filters.push({ key: "neighborhoodId", label: `محدوده: ${neighborhoodName}` });
    if (state.filters.rating > 0) filters.push({ key: "rating", label: `${toPersianNumber(state.filters.rating)} ستاره به بالا` });

    const selectedCategory = filterCategory.selectedOptions[0]?.textContent;
    if (state.filters.categoryId && selectedCategory) {
        filters.push({ key: "categoryId", label: `دسته‌بندی: ${selectedCategory.trim()}` });
    }
    if (state.filters.openOnly) filters.push({ key: "openOnly", label: "فقط کسب‌وکارهای باز" });

    filters.forEach(filter => {
        const chip = document.createElement("button");
        chip.type = "button";
        chip.className = "filter-chip active-filter-tag";
        chip.dataset.removeFilter = filter.key;
        chip.setAttribute("aria-label", `حذف فیلتر ${filter.label}`);
        chip.innerHTML = `<span>${escapeHTML(filter.label)}</span><i class="bi bi-x-circle-fill" aria-hidden="true"></i>`;
        activeFilters.insertBefore(chip, clearAllFilters);
    });

    activeFilters.classList.toggle("show", filters.length > 0);
    clearAllFilters.classList.remove("d-none");
}

function removeSingleFilter(filterKey) {
    switch (filterKey) {
        case "provinceId":
            delete businessContextFilters.context_province_id;
            delete businessContextFilters.context_city_id;
            delete businessContextFilters.context_neighborhood_id;
            state.filters.provinceId = "";
            state.filters.cityId = "";
            state.filters.neighborhoodId = "";
            filterProvince.value = "";
            cities = [];
            neighborhoods = [];
            fillLocationSelect(filterCity, [], "ابتدا استان را انتخاب کنید");
            fillLocationSelect(filterNeighborhood, [], "ابتدا شهر را انتخاب کنید");
            setLocationFilterStatus("برای فیلتر دقیق‌تر، استان و سپس شهر را انتخاب کنید.");
            break;
        case "cityId":
            delete businessContextFilters.context_city_id;
            delete businessContextFilters.context_neighborhood_id;
            state.filters.cityId = "";
            state.filters.neighborhoodId = "";
            filterCity.value = "";
            neighborhoods = [];
            fillLocationSelect(filterNeighborhood, [], "ابتدا شهر را انتخاب کنید");
            break;
        case "neighborhoodId":
            delete businessContextFilters.context_neighborhood_id;
            state.filters.neighborhoodId = "";
            filterNeighborhood.value = "";
            break;
        case "rating":
            state.filters.rating = 0;
            document.querySelectorAll('#businessFilters input[name="rating"]').forEach(input => input.checked = false);
            previouslySelectedRating = null;
            break;
        case "categoryId":
            delete businessContextFilters.context_category_id;
            state.filters.categoryId = "";
            filterCategory.value = "";
            updateCategoryPickerSelection();
            break;
        case "openOnly":
            state.filters.openOnly = false;
            document.getElementById("openNow").checked = false;
            break;
        default:
            return;
    }

    state.filters.categoryFilterActive = true;
    const url = new URL(window.location.href);
    ["context_province_id", "context_city_id", "context_neighborhood_id", "context_category_id"].forEach(key => {
        if (businessContextFilters[key]) url.searchParams.set(key, businessContextFilters[key]);
        else url.searchParams.delete(key);
    });
    window.history.replaceState({}, "", url.toString());
    renderActiveFilters();
    reloadBusinessesWithFilters();
}

activeFilters.addEventListener("click", event => {
    const removeButton = event.target.closest("[data-remove-filter]");
    if (!removeButton) return;
    removeSingleFilter(removeButton.dataset.removeFilter);
});

businessSearchForm.addEventListener("submit", event => {
    event.preventDefault();
    window.clearTimeout(searchDebounceTimer);
    startBusinessSearch(businessSearchInput.value);
});

businessSearchInput.addEventListener("input", () => {
    window.clearTimeout(searchDebounceTimer);
    searchDebounceTimer = window.setTimeout(() => {
        startBusinessSearch(businessSearchInput.value);
    }, 350);
});
businessSort.addEventListener("change", () => {
    state.sortType = businessSort.value;
    reloadBusinessesWithFilters();
});


// امکان انتخاب یک امتیاز و لغو انتخاب با کلیک دوباره روی همان گزینه.
let previouslySelectedRating = document.querySelector('#businessFilters input[name="rating"]:checked');

document.querySelectorAll('#businessFilters input[name="rating"]').forEach(input => {
    input.addEventListener("click", event => {
        if (previouslySelectedRating === input) {
            // فقط کلیک روی گزینه‌ای که از قبل انتخاب شده باید لغو شود.
            event.preventDefault();
            input.checked = false;
            previouslySelectedRating = null;
            return;
        }

        // انتخاب گزینه جدید را لغو نمی‌کنیم تا رفتار طبیعی radio حفظ شود.
        previouslySelectedRating = input;
    });
});

function getFilterFormSnapshot() {
    const selectedRating = document.querySelector('#businessFilters input[name="rating"]:checked');
    return JSON.stringify({
        provinceId: filterProvince.value,
        cityId: filterCity.value,
        neighborhoodId: filterNeighborhood.value,
        rating: selectedRating ? Number(selectedRating.value) : 0,
        categoryId: filterCategory.value,
        openOnly: document.getElementById("openNow").checked
    });
}

let filterSnapshotOnOpen = null;

function readFilters() {
    syncContextFiltersFromUI();
    state.filters.provinceId = filterProvince.value;
    state.filters.cityId = filterCity.value;
    state.filters.neighborhoodId = filterNeighborhood.value;
    const selectedRating = document.querySelector('#businessFilters input[name="rating"]:checked');
    state.filters.rating = selectedRating ? Number(selectedRating.value) : 0;
    state.filters.categoryId = filterCategory.value;
    state.filters.categoryFilterActive = true;
    state.filters.openOnly = document.getElementById("openNow").checked;
}

// هنگام بسته شدن پنل، تغییرات اعمال‌نشده نیز ثبت شوند.
if (filtersOffcanvasElement) {
    filtersOffcanvasElement.addEventListener("show.bs.offcanvas", () => {
        filterSnapshotOnOpen = getFilterFormSnapshot();
    });

    filtersOffcanvasElement.addEventListener("hidden.bs.offcanvas", () => {
        if (filterSnapshotOnOpen === null) return;

        const hasUnappliedChanges = filterSnapshotOnOpen !== getFilterFormSnapshot();
        filterSnapshotOnOpen = null;

        if (hasUnappliedChanges) {
            readFilters();
            reloadBusinessesWithFilters();
        }
    });
}
function resetFilterInputs() {
    document.querySelectorAll('#businessFilters input[type="checkbox"]').forEach(input => input.checked = false);
    document.querySelectorAll('#businessFilters input[name="rating"]').forEach(input => input.checked = false);
    previouslySelectedRating = null;
    filterProvince.value = "";
    filterCategory.value = businessGrid.dataset.categoryId || "";
    categoryNavigationStack = [];
    updateCategoryPickerSelection();
    renderCategoryPicker();
    filterCity.innerHTML = '<option value="">ابتدا استان را انتخاب کنید</option>';
    filterCity.disabled = true;
    filterNeighborhood.innerHTML = '<option value="">ابتدا شهر را انتخاب کنید</option>';
    filterNeighborhood.disabled = true;
    setLocationFilterStatus("برای فیلتر دقیق‌تر، استان و سپس شهر را انتخاب کنید.");
}
function clearFilters() {
    resetFilterInputs();
    ["context_province_id", "context_city_id", "context_neighborhood_id", "context_category_id"].forEach(key => {
        delete businessContextFilters[key];
    });
    const url = new URL(window.location.href);
    ["context_province_id", "context_city_id", "context_neighborhood_id", "context_category_id"].forEach(key => url.searchParams.delete(key));
    window.history.replaceState({}, "", url.toString());
    state.filters = { provinceId: "", cityId: "", neighborhoodId: "", rating: 0, categoryId: "", categoryFilterActive: false, openOnly: false };
    window.clearTimeout(searchDebounceTimer);
    businessSearchInput.value = "";

    if (state.searchTerm) state.searchTerm = "";
    filterSnapshotOnOpen = getFilterFormSnapshot();
    reloadBusinessesWithFilters();
}
applyFilters.addEventListener("click", () => {
    if (window.bootstrap && filtersOffcanvasElement) {
        // رویداد hidden.bs.offcanvas فیلترها را اعمال می‌کند.
        bootstrap.Offcanvas.getOrCreateInstance(filtersOffcanvasElement).hide();
        return;
    }

    readFilters();
    reloadBusinessesWithFilters();
});
resetFilters.addEventListener("click", clearFilters);
clearAllFilters.addEventListener("click", clearFilters);
retryBusinessLoad.addEventListener("click", () => {
    businessError.classList.add("d-none");
    businessScrollTrigger.hidden = false;
    loadBusinesses();
});

// =====================================
// 21. Database-backed filters
// =====================================
function setLocationFilterStatus(message, type = "") {
    locationFilterStatus.textContent = message;
    locationFilterStatus.className = `location-filter-status ${type ? `is-${type}` : ""}`.trim();
    retryLocationLoad.classList.toggle("d-none", type !== "error");
}

function fillLocationSelect(select, items, placeholder) {
    select.innerHTML = "";
    const first = document.createElement("option");
    first.value = "";
    first.textContent = placeholder;
    select.appendChild(first);
    items.forEach(item => {
        const option = document.createElement("option");
        option.value = item.id;
        option.textContent = item.name;
        select.appendChild(option);
    });
    select.disabled = items.length === 0;
}

async function getFilterOptions(type, parentId = "") {
    const params = new URLSearchParams({ filter_options: type });
    if (parentId) params.set("parent_id", parentId);
    const response = await fetch(`${FILTER_OPTIONS_ENDPOINT}?${params}`, {
        headers: { Accept: "application/json" }, credentials: "same-origin", cache: "no-store"
    });
    if (!response.ok) throw new Error("دریافت گزینه‌های فیلتر ناموفق بود.");
    const result = await response.json();
    if (!result.success || !Array.isArray(result.data)) throw new Error(result.message || "پاسخ سرور معتبر نیست.");
    return result.data;
}

async function loadProvinces() {
    fillLocationSelect(filterProvince, [], "در حال دریافت استان‌ها...");
    setLocationFilterStatus("در حال دریافت فهرست استان‌ها...");
    try {
        provinces = await getFilterOptions("province");
        fillLocationSelect(filterProvince, provinces, "همه استان‌ها");
        if (businessContextFilters.context_province_id) {
            filterProvince.value = businessContextFilters.context_province_id;
            if (filterProvince.value) await loadCities(filterProvince.value);
        }
        setLocationFilterStatus("فهرست استان‌ها دریافت شد.", "success");
        renderActiveFilters();
    } catch (error) {
        fillLocationSelect(filterProvince, [], "خطا در دریافت استان‌ها");
        setLocationFilterStatus(error.message, "error");
    }
}

async function loadCities(provinceId) {
    const requestVersion = ++cityRequestVersion;
    neighborhoodRequestVersion++;
    cities = []; neighborhoods = [];
    fillLocationSelect(filterCity, [], "در حال دریافت شهرها...");
    fillLocationSelect(filterNeighborhood, [], "ابتدا شهر را انتخاب کنید");
    if (!provinceId) {
        fillLocationSelect(filterCity, [], "ابتدا استان را انتخاب کنید");
        return;
    }
    try {
        const data = await getFilterOptions("city", provinceId);
        if (requestVersion !== cityRequestVersion) return;
        cities = data;
        fillLocationSelect(filterCity, cities, cities.length ? "همه شهرهای این استان" : "شهری ثبت نشده است");
        if (businessContextFilters.context_city_id) {
            filterCity.value = businessContextFilters.context_city_id;
            if (filterCity.value) await loadNeighborhoods(filterCity.value);
        }
        renderActiveFilters();
    } catch (error) {
        if (requestVersion !== cityRequestVersion) return;
        fillLocationSelect(filterCity, [], "خطا در دریافت شهرها");
        setLocationFilterStatus(error.message, "error");
    }
}

async function loadNeighborhoods(cityId) {
    const requestVersion = ++neighborhoodRequestVersion;
    neighborhoods = [];
    fillLocationSelect(filterNeighborhood, [], "در حال دریافت محدوده‌ها...");
    if (!cityId) {
        fillLocationSelect(filterNeighborhood, [], "ابتدا شهر را انتخاب کنید");
        return;
    }
    try {
        const data = await getFilterOptions("neighborhood", cityId);
        if (requestVersion !== neighborhoodRequestVersion) return;
        neighborhoods = data;
        fillLocationSelect(filterNeighborhood, neighborhoods, neighborhoods.length ? "همه محله‌ها و محدوده‌ها" : "محدوده‌ای ثبت نشده است");
        if (businessContextFilters.context_neighborhood_id) {
            filterNeighborhood.value = businessContextFilters.context_neighborhood_id;
        }
        renderActiveFilters();
    } catch (error) {
        if (requestVersion !== neighborhoodRequestVersion) return;
        fillLocationSelect(filterNeighborhood, [], "خطا در دریافت محدوده‌ها");
        setLocationFilterStatus(error.message, "error");
    }
}

function getCategoryById(categoryId) {
    return categories.find(category => String(category.id) === String(categoryId)) || null;
}

function getCategoryPath(categoryId) {
    const path = [];
    let current = getCategoryById(categoryId);
    const visited = new Set();
    while (current && !visited.has(String(current.id))) {
        visited.add(String(current.id));
        path.unshift(current);
        current = current.parent_id ? getCategoryById(current.parent_id) : null;
    }
    return path;
}

// عنوان فهرست با دسته‌بندی پایه صفحه یا دسته انتخاب‌شده در فیلتر هماهنگ می‌شود.
function getCurrentListingCategoryId() {
    return state.filters.categoryFilterActive
        ? state.filters.categoryId
        : businessGrid.dataset.categoryId;
}

function updateBusinessBreadcrumb() {
    if (!businessBreadcrumb || !businessBreadcrumbSection) return;

    const siteUrl = businessBreadcrumbSection.dataset.siteUrl || "/";
    const categoryId = getCurrentListingCategoryId();
    const categoryPath = categoryId ? getCategoryPath(categoryId) : [];

    businessBreadcrumb.replaceChildren();

    const homeItem = document.createElement("li");
    homeItem.className = "breadcrumb-item";
    const homeLink = document.createElement("a");
    homeLink.href = siteUrl;
    homeLink.textContent = "صفحه اصلی";
    homeItem.appendChild(homeLink);
    businessBreadcrumb.appendChild(homeItem);

    const categoriesItem = document.createElement("li");
    categoriesItem.className = "breadcrumb-item";
    const categoriesLink = document.createElement("a");
    categoriesLink.href = `${siteUrl}business`;
    categoriesLink.textContent = "دسته‌بندی‌ها";
    categoriesItem.appendChild(categoriesLink);
    businessBreadcrumb.appendChild(categoriesItem);

    if (!categoryPath.length) {
        const allBusinessesItem = document.createElement("li");
        allBusinessesItem.className = "breadcrumb-item active";
        allBusinessesItem.setAttribute("aria-current", "page");
        allBusinessesItem.textContent = "همه کسب‌وکارها";
        businessBreadcrumb.appendChild(allBusinessesItem);
        return;
    }

    categoryPath.forEach((category, index) => {
        const item = document.createElement("li");
        const isLast = index === categoryPath.length - 1;
        item.className = isLast ? "breadcrumb-item active" : "breadcrumb-item";

        if (isLast) {
            item.setAttribute("aria-current", "page");
            item.textContent = category.name;
        } else {
            const link = document.createElement("a");
            link.href = `${siteUrl}business?context_category_id=${encodeURIComponent(category.id)}`;
            link.textContent = category.name;
            item.appendChild(link);
        }

        businessBreadcrumb.appendChild(item);
    });
}

function updateBusinessListHeading() {
    const categoryId = getCurrentListingCategoryId();
    const selectedCategory = categoryId ? getCategoryById(categoryId) : null;

    if (businessListHeadingTitle) {
        businessListHeadingTitle.textContent = selectedCategory
            ? selectedCategory.name
            : "همه کسب‌وکارها";
    }

    updateBusinessBreadcrumb();
}

function updateCategoryPickerSelection() {
    const selected = getCategoryById(filterCategory.value);
    categoryPickerSelectedLabel.textContent = selected ? getCategoryPath(selected.id).map(item => item.name).join(" / ") : "همه دسته‌بندی‌ها";
    clearCategorySelection.classList.toggle("d-none", !selected);
    categoryPicker.querySelectorAll("[data-category-select]").forEach(button => {
        button.classList.toggle("is-selected", String(button.dataset.categorySelect) === String(filterCategory.value));
        button.setAttribute("aria-pressed", String(String(button.dataset.categorySelect) === String(filterCategory.value)));
    });
}

function renderCategoryPicker(direction = "forward") {
    const parentId = categoryNavigationStack.length ? categoryNavigationStack[categoryNavigationStack.length - 1] : "0";
    const currentCategory = parentId === "0" ? null : getCategoryById(parentId);
    const children = categoriesByParent.get(String(parentId)) || [];

    categoryPickerHeading.textContent = currentCategory ? currentCategory.name : "همه دسته‌بندی‌ها";
    categoryPickerHeading.classList.remove("is-heading-entering");
    void categoryPickerHeading.offsetWidth;
    categoryPickerHeading.classList.add("is-heading-entering");
    categoryPickerBack.disabled = categoryNavigationStack.length === 0;
    categoryPickerBreadcrumb.innerHTML = "";

    const rootCrumb = document.createElement("button");
    rootCrumb.type = "button";
    rootCrumb.className = "category-picker-crumb";
    rootCrumb.textContent = "همه دسته‌ها";
    rootCrumb.addEventListener("click", () => {
        categoryNavigationStack = [];
        renderCategoryPicker("backward");
    });
    categoryPickerBreadcrumb.appendChild(rootCrumb);

    categoryNavigationStack.forEach((id, index) => {
        const category = getCategoryById(id);
        if (!category) return;
        const separator = document.createElement("span");
        separator.className = "category-picker-crumb-separator";
        separator.textContent = "‹";
        categoryPickerBreadcrumb.appendChild(separator);

        const crumb = document.createElement("button");
        crumb.type = "button";
        crumb.className = "category-picker-crumb";
        crumb.textContent = category.name;
        crumb.addEventListener("click", () => {
            categoryNavigationStack = categoryNavigationStack.slice(0, index + 1);
            renderCategoryPicker("backward");
        });
        categoryPickerBreadcrumb.appendChild(crumb);
    });

    categoryPickerList.classList.remove("is-entering", "is-entering-forward", "is-entering-backward");
    categoryPickerList.dataset.direction = direction;
    categoryPickerList.innerHTML = "";
    if (!children.length) {
        const empty = document.createElement("div");
        empty.className = "category-picker-empty";
        empty.textContent = "زیر‌دسته‌ای برای این گروه ثبت نشده است.";
        empty.classList.add("category-picker-empty-enter");
        categoryPickerList.appendChild(empty);
        categoryPickerList.classList.add("is-entering");
        return;
    }

    children.forEach((category, index) => {
        const row = document.createElement("div");
        row.className = "category-picker-row";
        row.style.setProperty("--category-row-index", index);
        row.setAttribute("role", "listitem");

        const choose = document.createElement("button");
        choose.type = "button";
        choose.className = "category-picker-item";
        choose.dataset.categorySelect = category.id;
        choose.setAttribute("aria-pressed", String(String(category.id) === String(filterCategory.value)));
        if (String(category.id) === String(filterCategory.value)) choose.classList.add("is-selected");

        const icon = document.createElement("span");
        icon.className = "category-picker-item-icon";
        icon.innerHTML = '<i class="bi bi-folder2" aria-hidden="true"></i>';
        const name = document.createElement("span");
        name.className = "category-picker-item-name";
        name.textContent = category.name;
        const selectedMark = document.createElement("i");
        selectedMark.className = "bi bi-check2 category-picker-check";
        selectedMark.setAttribute("aria-hidden", "true");
        choose.append(icon, name, selectedMark);
        choose.addEventListener("click", () => {
            filterCategory.value = String(category.id);
            state.filters.categoryId = String(category.id);
            state.filters.categoryFilterActive = true;
            syncContextFiltersFromUI();
            updateCategoryPickerSelection();
            renderCategoryPicker();
        });
        row.appendChild(choose);

        if (categoriesByParent.has(String(category.id)) && categoriesByParent.get(String(category.id)).length) {
            const drill = document.createElement("button");
            drill.type = "button";
            drill.className = "category-picker-drill";
            drill.setAttribute("aria-label", `نمایش زیر‌دسته‌های ${category.name}`);
            drill.innerHTML = '<i class="bi bi-chevron-left" aria-hidden="true"></i>';
            drill.addEventListener("click", () => {
                categoryNavigationStack.push(String(category.id));
                renderCategoryPicker("forward");
            });
            row.appendChild(drill);
        }
        categoryPickerList.appendChild(row);
    });
    categoryPickerList.classList.add("is-entering", direction === "backward" ? "is-entering-backward" : "is-entering-forward");
}

async function loadCategories() {
    filterCategory.disabled = true;
    categoryFilterStatus.textContent = "در حال دریافت دسته‌بندی‌ها...";
    categoryPickerList.innerHTML = '<div class="category-picker-loading">در حال دریافت دسته‌بندی‌ها...</div>';
    const requestVersion = ++categoryRequestVersion;
    try {
        const data = await getFilterOptions("categories");
        if (requestVersion !== categoryRequestVersion) return;
        categories = data;
        categoriesByParent = new Map();
        categories.forEach(category => {
            const parent = category.parent_id ? String(category.parent_id) : "0";
            if (!categoriesByParent.has(parent)) categoriesByParent.set(parent, []);
            categoriesByParent.get(parent).push(category);
        });

        filterCategory.innerHTML = '<option value="">همه دسته‌بندی‌ها</option>';
        categories.forEach(category => {
            const option = document.createElement("option");
            option.value = category.id;
            option.textContent = category.name;
            filterCategory.appendChild(option);
        });
        filterCategory.value = businessContextFilters.context_category_id || businessGrid.dataset.categoryId || "";
        state.filters.categoryId = filterCategory.value;
        state.filters.categoryFilterActive = Boolean(businessContextFilters.context_category_id);
        categoryNavigationStack = [];
        updateCategoryPickerSelection();
        renderCategoryPicker();
        updateBusinessListHeading();
        filterCategory.disabled = false;
        categoryFilterStatus.textContent = "دسته‌بندی‌ها و زیر‌دسته‌ها دریافت شدند.";
        renderActiveFilters();
    } catch (error) {
        if (requestVersion !== categoryRequestVersion) return;
        categoryPickerList.innerHTML = '<div class="category-picker-empty">دریافت دسته‌بندی‌ها با خطا مواجه شد.</div>';
        categoryFilterStatus.textContent = error.message;
    }
}

categoryPickerBack.addEventListener("click", () => {
    if (!categoryNavigationStack.length) return;
    categoryNavigationStack.pop();
    renderCategoryPicker("backward");
});

clearCategorySelection.addEventListener("click", () => {
    filterCategory.value = "";
    state.filters.categoryId = "";
    state.filters.categoryFilterActive = true;
    syncContextFiltersFromUI();
    updateCategoryPickerSelection();
    renderCategoryPicker();
});

function reloadBusinessesWithFilters() {
    updateBusinessListHeading();
    state.requestVersion++;
    if (state.requestController) state.requestController.abort();
    state.requestController = null;
    state.isLoading = false;
    state.hasError = false;
    state.businesses = [];
    state.filteredBusinesses = [];
    state.offset = 0;
    state.hasMore = true;
    businessGrid.innerHTML = "";
    businessGrid.classList.add("d-none");
    businessEmpty.classList.add("d-none");
    businessError.classList.add("d-none");
    businessListEnd.classList.add("d-none");
    businessScrollTrigger.hidden = false;
    if (businessObserver) businessObserver.observe(businessScrollTrigger);
    loadBusinesses();
}

filterProvince.addEventListener("change", async () => {
    state.filters.provinceId = filterProvince.value;
    delete businessContextFilters.context_city_id;
    delete businessContextFilters.context_neighborhood_id;
    syncContextFiltersFromUI();
    state.filters.cityId = "";
    state.filters.neighborhoodId = "";
    await loadCities(filterProvince.value);
});
filterCity.addEventListener("change", async () => {
    state.filters.cityId = filterCity.value;
    delete businessContextFilters.context_neighborhood_id;
    syncContextFiltersFromUI();
    state.filters.neighborhoodId = "";
    await loadNeighborhoods(filterCity.value);
});
filterNeighborhood.addEventListener("change", () => {
    state.filters.neighborhoodId = filterNeighborhood.value;
    syncContextFiltersFromUI();
});
retryLocationLoad.addEventListener("click", loadProvinces);

// =====================================
// Initial Load + Infinite Scroll
// =====================================

if ("IntersectionObserver" in window && businessScrollTrigger) {
    businessObserver = new IntersectionObserver(entries => {
        if (entries.some(entry => entry.isIntersecting)) loadBusinesses();
    }, { root: null, rootMargin: "500px 0px", threshold: 0 });
    businessObserver.observe(businessScrollTrigger);
}

loadProvinces();
loadCategories();
loadBusinesses();

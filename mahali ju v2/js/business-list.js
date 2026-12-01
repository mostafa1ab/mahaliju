
/* =====================================
   Business List Page
===================================== */

// =====================================
// 1. Mock Data
// =====================================

const businessesData = [
    {
        id: 1,
        name: "کافه ویونا",
        slug: "cafe-viona",
        description: "محیطی آرام و دلنشین برای دورهمی دوستانه، همراه با انواع قهوه، نوشیدنی‌های سرد و دسرهای خوشمزه.",
        area: "center",
        areaName: "مرکز شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n1",
        neighborhoodName: "مرکز شهر",
        rating: 4.8,
        reviews: 125,
        status: "open",
        registeredAt: "2026-11-20",
        popularity: 95,
        featured: true
    },
    {
        id: 2,
        name: "کافه رُز",
        slug: "cafe-rose",
        description: "ارائه انواع نوشیدنی‌های گرم و سرد، کیک‌های خانگی و صبحانه در فضایی زیبا و صمیمی.",
        area: "north",
        areaName: "شمال شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n2",
        neighborhoodName: "شمال شهر",
        rating: 4.5,
        reviews: 86,
        status: "open",
        registeredAt: "2026-11-18",
        popularity: 82,
        featured: false
    },
    {
        id: 3,
        name: "کافه تایم",
        slug: "cafe-time",
        description: "کافی‌شاپی مناسب برای قرارهای دوستانه و کاری با منوی متنوع قهوه و میان‌وعده.",
        area: "south",
        areaName: "جنوب شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n3",
        neighborhoodName: "جنوب شهر",
        rating: 4.2,
        reviews: 64,
        status: "closed",
        registeredAt: "2026-11-15",
        popularity: 70,
        featured: false
    },
    {
        id: 4,
        name: "کافه لند",
        slug: "cafe-land",
        description: "فضایی مدرن با انواع قهوه تخصصی، دسر و نوشیدنی‌های ویژه برای علاقه‌مندان به قهوه.",
        area: "center",
        areaName: "مرکز شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n1",
        neighborhoodName: "مرکز شهر",
        rating: 4.9,
        reviews: 210,
        status: "open",
        registeredAt: "2026-11-12",
        popularity: 99,
        featured: true
    },
    {
        id: 5,
        name: "کافه آرامش",
        slug: "cafe-aramesh",
        description: "محیطی دنج و آرام برای مطالعه، کار و استراحت با سرو انواع نوشیدنی و خوراکی.",
        area: "north",
        areaName: "شمال شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n2",
        neighborhoodName: "شمال شهر",
        rating: 3.9,
        reviews: 42,
        status: "closed",
        registeredAt: "2026-11-10",
        popularity: 58,
        featured: false
    },
    {
        id: 6,
        name: "کافه کلاسیک",
        slug: "cafe-classic",
        description: "کافی‌شاپی با دکوراسیون کلاسیک و منویی شامل قهوه، چای، کیک و دسرهای متنوع.",
        area: "south",
        areaName: "جنوب شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n3",
        neighborhoodName: "جنوب شهر",
        rating: 4.6,
        reviews: 105,
        status: "open",
        registeredAt: "2026-11-05",
        popularity: 88,
        featured: false
    },
    {
        id: 7,
        name: "کافه آوان",
        slug: "cafe-avan",
        description: "ارائه نوشیدنی‌های متنوع و قهوه‌های تخصصی در فضایی مناسب برای دورهمی.",
        area: "center",
        areaName: "مرکز شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n1",
        neighborhoodName: "مرکز شهر",
        rating: 4.1,
        reviews: 39,
        status: "open",
        registeredAt: "2026-10-28",
        popularity: 65,
        featured: false
    },
    {
        id: 8,
        name: "کافه چارسو",
        slug: "cafe-charsoo",
        description: "محیطی گرم و دوستانه با انواع نوشیدنی، دسر و میان‌وعده‌های خوشمزه.",
        area: "north",
        areaName: "شمال شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n2",
        neighborhoodName: "شمال شهر",
        rating: 4.7,
        reviews: 150,
        status: "open",
        registeredAt: "2026-10-20",
        popularity: 92,
        featured: true
    },
    {
        id: 9,
        name: "کافه نارنج",
        slug: "cafe-narenj",
        description: "کافی‌شاپی کوچک و صمیمی با منوی متنوع نوشیدنی‌های گرم و سرد.",
        area: "south",
        areaName: "جنوب شهر",
        provinceId: "p1",
        provinceName: "زنجان",
        cityId: "c1",
        cityName: "زنجان",
        neighborhoodId: "n3",
        neighborhoodName: "جنوب شهر",
        rating: 3.7,
        reviews: 28,
        status: "closed",
        registeredAt: "2026-10-15",
        popularity: 45,
        featured: false
    }
];


// تنظیمات دریافت اطلاعات جغرافیایی؛ در زمان اتصال بک‌اند، حالت mock غیرفعال می‌شود.
const LOCATION_CONFIG = {
    useMockLocations: true,
    provinceEndpoint: "/api/locations/provinces",
    cityEndpoint: "/api/locations/cities",
    neighborhoodEndpoint: "/api/locations/neighborhoods"
};

// داده‌های محدود زیر فقط برای پیش‌نمایش رابط کاربری هستند و فهرست کامل ایران نیستند.
const mockLocations = {
    provinces: [
        { id: "p1", name: "زنجان" },
        { id: "p2", name: "تهران" }
    ],
    cities: {
        p1: [{ id: "c1", name: "زنجان" }, { id: "c2", name: "ابهر" }, { id: "c3", name: "خرمدره" }],
        p2: [{ id: "c4", name: "تهران" }, { id: "c5", name: "ری" }, { id: "c6", name: "شهریار" }]
    },
    neighborhoods: {
        c1: [{ id: "n1", name: "مرکز شهر" }, { id: "n2", name: "شمال شهر" }, { id: "n3", name: "جنوب شهر" }],
        c4: [{ id: "n4", name: "ونک" }, { id: "n5", name: "صادقیه" }, { id: "n6", name: "پونک" }]
    }
};

// =====================================
// 2. DOM Elements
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

const businessPagination = document.querySelector(".business-pagination");

const filtersOffcanvasElement = document.getElementById("businessFilters");

const filterProvince = document.getElementById("filterProvince");
const filterCity = document.getElementById("filterCity");
const filterNeighborhood = document.getElementById("filterNeighborhood");
const locationFilterStatus = document.getElementById("locationFilterStatus");
const retryLocationLoad = document.getElementById("retryLocationLoad");


// =====================================
// 3. State
// =====================================

const state = {

    businesses: [],
    filteredBusinesses: [],

    currentPage: 1,
    itemsPerPage: 6,

    searchTerm: "",
    sortType: "newest",

    filters: {
        provinceId: "",
        cityId: "",
        neighborhoodId: "",
        rating: 0,
        openOnly: false
    },

    isLoading: false

 };

let provinces = [];
let cities = [];
let neighborhoods = [];
let cityRequestVersion = 0;
let neighborhoodRequestVersion = 0;


// =====================================
// 4. Helper Functions
// =====================================

function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, character => {

        const entities = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        };

        return entities[character];

    });

}


function toPersianNumber(number) {

    return Number(number).toLocaleString("fa-IR");

}


// =====================================
// 5. Loading State
// =====================================

function showLoading() {

    businessLoading.classList.remove("d-none");

    businessGrid.classList.add("d-none");
    businessEmpty.classList.add("d-none");
    businessError.classList.add("d-none");

    businessPagination.classList.add("d-none");

}


// =====================================
// 6. Get Businesses
// =====================================

async function getBusinesses() {

    // در آینده دریافت اطلاعات از API

    return new Promise(resolve => {

        setTimeout(() => {

            resolve(businessesData);

        }, 500);

    });

}


// =====================================
// 7. Load Businesses
// =====================================

async function loadBusinesses() {

    if (state.isLoading) return;

    state.isLoading = true;

    showLoading();

    try {

        state.businesses = await getBusinesses();

        state.currentPage = 1;

        applySearchAndFilters();

    } catch (error) {

        console.error("Business loading error:", error);

        businessLoading.classList.add("d-none");
        businessError.classList.remove("d-none");

    } finally {

        state.isLoading = false;

    }

}


// =====================================
// 8. Search and Filters
// =====================================

function applySearchAndFilters() {

    let result = [...state.businesses];


    // جستجو

    if (state.searchTerm) {

        const search = state.searchTerm.toLowerCase();

        result = result.filter(business => {

            return (
                business.name.toLowerCase().includes(search) ||
                business.description.toLowerCase().includes(search) ||
                business.areaName.toLowerCase().includes(search) ||
                business.provinceName.toLowerCase().includes(search) ||
                business.cityName.toLowerCase().includes(search) ||
                business.neighborhoodName.toLowerCase().includes(search)
            );

        });

    }


    // فیلترهای جغرافیایی سلسله‌مراتبی
    if (state.filters.provinceId) {
        result = result.filter(business => business.provinceId === state.filters.provinceId);
    }

    if (state.filters.cityId) {
        result = result.filter(business => business.cityId === state.filters.cityId);
    }

    if (state.filters.neighborhoodId) {
        result = result.filter(business => business.neighborhoodId === state.filters.neighborhoodId);
    }


    // فیلتر امتیاز

    if (state.filters.rating > 0) {

        result = result.filter(business => {

            return business.rating >= state.filters.rating;

        });

    }


    // فیلتر وضعیت

    if (state.filters.openOnly) {

        result = result.filter(business => {

            return business.status === "open";

        });

    }


    // مرتب‌سازی

    switch (state.sortType) {

        case "newest":

            result.sort((a, b) => {

                return new Date(b.registeredAt) - new Date(a.registeredAt);

            });

            break;


        case "popular":

            result.sort((a, b) => {

                return b.popularity - a.popularity;

            });

            break;


        case "rating":

            result.sort((a, b) => {

                return b.rating - a.rating;

            });

            break;

    }


    state.filteredBusinesses = result;

    const totalPages = Math.ceil(
        result.length / state.itemsPerPage
    );

    state.currentPage = Math.min(
        state.currentPage,
        Math.max(1, totalPages)
    );

    renderBusinesses();

    renderPagination();

    renderActiveFilters();

}


// =====================================
// 9. Create Business Card
// =====================================

function createBusinessCard(business) {

    const statusText = business.status === "open"
        ? "اکنون باز است"
        : "اکنون بسته است";

    const statusClass = business.status === "open"
        ? ""
        : "closed";

    const featuredBadge = business.featured
        ? `
            <span class="business-card-badge">
                <i class="bi bi-patch-check-fill"></i>
                ویژه
            </span>
        `
        : "";

    return `

        <article class="business-card">

            <div class="business-card-image">

                <div class="business-card-placeholder">
                    <i class="bi bi-cup-hot"></i>
                </div>

                ${featuredBadge}

            </div>


            <div class="business-card-content">

                <h3 class="business-card-title">

                    <a href="business-detail.html?slug=${encodeURIComponent(business.slug)}">

                        ${escapeHTML(business.name)}

                    </a>

                </h3>


                <p class="business-card-description">

                    ${escapeHTML(business.description)}

                </p>


                <div class="business-card-info">

                    <div class="business-card-info-item">

                        <i class="bi bi-geo-alt"></i>

                        <span>
                            ${escapeHTML([business.provinceName, business.cityName, business.neighborhoodName].filter(Boolean).join("، "))}
                        </span>

                    </div>


                    <div class="business-card-info-item">

                        <i class="bi bi-shop"></i>

                        <span>
                            کافی‌شاپ و نوشیدنی
                        </span>

                    </div>

                </div>


                <div class="business-card-meta">

                    <div class="business-card-rating">

                        <i class="bi bi-star-fill"></i>

                        ${toPersianNumber(business.rating)}

                        <small>
                            (${toPersianNumber(business.reviews)} نظر)
                        </small>

                    </div>


                    <span class="business-card-status ${statusClass}">

                        ${statusText}

                    </span>

                </div>


                <div class="business-card-footer">

                    <a href="business-detail.html?slug=${encodeURIComponent(business.slug)}">

                        مشاهده اطلاعات

                        <i class="bi bi-arrow-left"></i>

                    </a>

                </div>

            </div>

        </article>

    `;

}


// =====================================
// 10. Render Businesses
// =====================================

function renderBusinesses() {

    businessLoading.classList.add("d-none");
    businessError.classList.add("d-none");

    businessCount.textContent = toPersianNumber(
        state.filteredBusinesses.length
    );


    if (state.filteredBusinesses.length === 0) {

        businessGrid.classList.add("d-none");

        businessEmpty.classList.remove("d-none");

        businessPagination.classList.add("d-none");

        return;

    }


    businessEmpty.classList.add("d-none");

    businessGrid.classList.remove("d-none");


    const startIndex = (state.currentPage - 1) * state.itemsPerPage;

    const endIndex = startIndex + state.itemsPerPage;

    const currentBusinesses = state.filteredBusinesses.slice(
        startIndex,
        endIndex
    );


    businessGrid.innerHTML = currentBusinesses
        .map(createBusinessCard)
        .join("");

}


// =====================================
// 11. Search Event
// =====================================

businessSearchForm.addEventListener("submit", event => {

    event.preventDefault();

    if (state.isLoading) return;

    state.searchTerm = businessSearchInput.value.trim();

    state.currentPage = 1;

    applySearchAndFilters();

});


businessSearchInput.addEventListener("input", () => {

    state.searchTerm = businessSearchInput.value.trim();

    state.currentPage = 1;

    applySearchAndFilters();

});


// =====================================
// 12. Sorting Event
// =====================================

businessSort.addEventListener("change", () => {

    state.sortType = businessSort.value;

    state.currentPage = 1;

    applySearchAndFilters();

});


// =====================================
// 13. Read Filters
// =====================================

function readFilters() {

    state.filters.provinceId = filterProvince.value;
    state.filters.cityId = filterCity.value;
    state.filters.neighborhoodId = filterNeighborhood.value;

    const selectedRating = document.querySelector(
        '#businessFilters input[name="rating"]:checked'
    );

    state.filters.rating = selectedRating
        ? Number(selectedRating.value)
        : 0;

    state.filters.openOnly = document.getElementById("openNow").checked;

}


// =====================================
// 14. Apply Filters
// =====================================

applyFilters.addEventListener("click", () => {

    readFilters();

    state.currentPage = 1;

    applySearchAndFilters();


    // بستن پنجره فیلترها

    if (window.bootstrap && filtersOffcanvasElement) {

        const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(
            filtersOffcanvasElement
        );

        offcanvas.hide();

    }

});


// =====================================
// 15. Reset Filter Inputs
// =====================================

function resetFilterInputs() {

    document.querySelectorAll(
        '#businessFilters input[type="checkbox"]'
    ).forEach(input => {

        input.checked = false;

    });


    document.querySelectorAll(
        '#businessFilters input[name="rating"]'
    ).forEach(input => {
        input.checked = false;
    });

    filterProvince.value = "";
    filterCity.innerHTML = '<option value="">ابتدا استان را انتخاب کنید</option>';
    filterCity.disabled = true;
    filterNeighborhood.innerHTML = '<option value="">ابتدا شهر را انتخاب کنید</option>';
    filterNeighborhood.disabled = true;
    setLocationFilterStatus("برای فیلتر دقیق‌تر، استان و سپس شهر را انتخاب کنید.");

}


// =====================================
// 16. Reset Filters
// =====================================

function clearFilters() {

    resetFilterInputs();

    state.filters = {
        provinceId: "",
        cityId: "",
        neighborhoodId: "",
        rating: 0,
        openOnly: false
    };

    state.searchTerm = "";

    businessSearchInput.value = "";

    state.currentPage = 1;

    applySearchAndFilters();

}


// دکمه پاک کردن داخل پنجره فیلتر

resetFilters.addEventListener("click", () => {

    clearFilters();

});


// دکمه حذف همه فیلترهای فعال

clearAllFilters.addEventListener("click", () => {

    clearFilters();

});


// =====================================
// 17. Active Filters
// =====================================

function renderActiveFilters() {

    activeFilters.querySelectorAll(".active-filter-tag").forEach(tag => {

        tag.remove();

    });

    const filters = [];

    const provinceName = provinces.find(item => item.id === state.filters.provinceId)?.name;
    const cityName = cities.find(item => item.id === state.filters.cityId)?.name;
    const neighborhoodName = neighborhoods.find(item => item.id === state.filters.neighborhoodId)?.name;

    if (provinceName) filters.push(`استان: ${provinceName}`);
    if (cityName) filters.push(`شهر: ${cityName}`);
    if (neighborhoodName) filters.push(`محدوده: ${neighborhoodName}`);


    if (state.filters.rating > 0) {

        filters.push(
            `${toPersianNumber(state.filters.rating)} به بالا`
        );

    }


    if (state.filters.openOnly) {

        filters.push("فقط کسب‌وکارهای باز");

    }


    filters.forEach(filter => {

        const chip = document.createElement("span");

        chip.className = "filter-chip active-filter-tag";

        chip.textContent = filter;

        activeFilters.insertBefore(chip, clearAllFilters);

    });


    activeFilters.classList.toggle(
        "show",
        filters.length > 0
    );

}


// =====================================
// 18. Pagination
// =====================================

function renderPagination() {

    const totalPages = Math.ceil(
        state.filteredBusinesses.length / state.itemsPerPage
    );

    if (totalPages <= 1) {

        businessPagination.classList.add("d-none");

        return;

    }


    businessPagination.classList.remove("d-none");

    let paginationHTML = `
        <ul class="pagination justify-content-center">
    `;


    // صفحه قبلی

    paginationHTML += `

        <li class="page-item ${state.currentPage === 1 ? "disabled" : ""}">

            <button class="page-link"
                type="button"
                data-page="${state.currentPage - 1}"
                aria-label="صفحه قبلی">

                <i class="bi bi-chevron-right"></i>

            </button>

        </li>

    `;


    // شماره صفحات

    for (let page = 1; page <= totalPages; page++) {

        paginationHTML += `

            <li class="page-item ${page === state.currentPage ? "active" : ""}">

                <button class="page-link"
                    type="button"
                    data-page="${page}"
                    ${page === state.currentPage ? 'aria-current="page"' : ""}>

                    ${toPersianNumber(page)}

                </button>

            </li>

        `;

    }


    // صفحه بعدی

    paginationHTML += `

        <li class="page-item ${state.currentPage === totalPages ? "disabled" : ""}">

            <button class="page-link"
                type="button"
                data-page="${state.currentPage + 1}"
                aria-label="صفحه بعدی">

                <i class="bi bi-chevron-left"></i>

            </button>

        </li>

    `;


    paginationHTML += "</ul>";

    businessPagination.innerHTML = paginationHTML;

}


// =====================================
// 19. Pagination Event
// =====================================

businessPagination.addEventListener("click", event => {

    const button = event.target.closest("[data-page]");

    if (!button || button.closest(".disabled")) return;

    const page = Number(button.dataset.page);

    const totalPages = Math.ceil(
        state.filteredBusinesses.length / state.itemsPerPage
    );

    if (
        page < 1 ||
        page > totalPages ||
        page === state.currentPage
    ) {

        return;

    }


    state.currentPage = page;

    renderBusinesses();

    renderPagination();


    document.querySelector(".business-list-section").scrollIntoView({

        behavior: "smooth",
        block: "start"

    });

});


// =====================================
// 20. Retry Event
// =====================================

retryBusinessLoad.addEventListener("click", () => {

    loadBusinesses();

});


// =====================================
// 21. Nationwide Location Filters
// =====================================

function setLocationFilterStatus(message, type = "") {
    locationFilterStatus.textContent = message;
    locationFilterStatus.className = `location-filter-status ${type ? `is-${type}` : ""}`.trim();
    retryLocationLoad.classList.toggle("d-none", type !== "error");
}

function fillLocationSelect(select, items, placeholder) {
    select.innerHTML = "";
    const defaultOption = document.createElement("option");
    defaultOption.value = "";
    defaultOption.textContent = placeholder;
    select.appendChild(defaultOption);

    items.forEach(item => {
        const option = document.createElement("option");
        option.value = item.id;
        option.textContent = item.name;
        select.appendChild(option);
    });
    select.disabled = items.length === 0;
}

async function getLocationData(url, mockData) {
    if (LOCATION_CONFIG.useMockLocations) {
        await new Promise(resolve => setTimeout(resolve, 250));
        return mockData;
    }

    const response = await fetch(url, { headers: { "Accept": "application/json" } });
    if (!response.ok) throw new Error("دریافت اطلاعات موقعیت جغرافیایی ناموفق بود.");
    const result = await response.json();
    if (!result.success || !Array.isArray(result.data)) {
        throw new Error(result.message || "ساختار اطلاعات جغرافیایی معتبر نیست.");
    }
    return result.data;
}

async function loadProvinces() {
    fillLocationSelect(filterProvince, [], "در حال دریافت استان‌ها...");
    setLocationFilterStatus("در حال دریافت فهرست استان‌ها...");
    try {
        provinces = await getLocationData(LOCATION_CONFIG.provinceEndpoint, mockLocations.provinces);
        fillLocationSelect(filterProvince, provinces, "همه استان‌ها");
        setLocationFilterStatus(
            LOCATION_CONFIG.useMockLocations
                ? "فهرست فعلی آزمایشی است؛ در نسخه نهایی اطلاعات همه استان‌ها از API دریافت می‌شود."
                : "فهرست استان‌ها دریافت شد.",
            LOCATION_CONFIG.useMockLocations ? "" : "success"
        );
    } catch (error) {
        fillLocationSelect(filterProvince, [], "خطا در دریافت استان‌ها");
        setLocationFilterStatus(error.message, "error");
    }
}

async function loadCities(provinceId) {
    const requestVersion = ++cityRequestVersion;
    neighborhoodRequestVersion++;
    cities = [];
    neighborhoods = [];
    fillLocationSelect(filterCity, [], "در حال دریافت شهرها...");
    fillLocationSelect(filterNeighborhood, [], "ابتدا شهر را انتخاب کنید");

    if (!provinceId) {
        fillLocationSelect(filterCity, [], "ابتدا استان را انتخاب کنید");
        setLocationFilterStatus("برای فیلتر دقیق‌تر، استان و سپس شهر را انتخاب کنید.");
        return;
    }

    try {
        const mockData = mockLocations.cities[provinceId] || [];
        const url = `${LOCATION_CONFIG.cityEndpoint}?province_id=${encodeURIComponent(provinceId)}`;
        const data = await getLocationData(url, mockData);
        if (requestVersion !== cityRequestVersion) return;
        cities = data;
        fillLocationSelect(filterCity, data, data.length ? "همه شهرهای این استان" : "شهری ثبت نشده است");
        setLocationFilterStatus(data.length ? "شهرهای استان دریافت شدند." : "برای این استان شهری ثبت نشده است.");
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
        setLocationFilterStatus("در صورت نیاز می‌توانید محله یا محدوده را هم انتخاب کنید.");
        return;
    }

    try {
        const mockData = mockLocations.neighborhoods[cityId] || [];
        const url = `${LOCATION_CONFIG.neighborhoodEndpoint}?city_id=${encodeURIComponent(cityId)}`;
        const data = await getLocationData(url, mockData);
        if (requestVersion !== neighborhoodRequestVersion) return;
        neighborhoods = data;
        fillLocationSelect(filterNeighborhood, data, data.length ? "همه محله‌ها و محدوده‌ها" : "محدوده‌ای ثبت نشده است");
        setLocationFilterStatus(data.length ? "محدوده‌های شهر دریافت شدند." : "برای این شهر محدوده‌ای ثبت نشده است.");
    } catch (error) {
        if (requestVersion !== neighborhoodRequestVersion) return;
        fillLocationSelect(filterNeighborhood, [], "خطا در دریافت محدوده‌ها");
        setLocationFilterStatus(error.message, "error");
    }
}

filterProvince.addEventListener("change", async () => {
    state.filters.provinceId = filterProvince.value;
    state.filters.cityId = "";
    state.filters.neighborhoodId = "";
    await loadCities(filterProvince.value);
});

filterCity.addEventListener("change", async () => {
    state.filters.cityId = filterCity.value;
    state.filters.neighborhoodId = "";
    await loadNeighborhoods(filterCity.value);
});

filterNeighborhood.addEventListener("change", () => {
    state.filters.neighborhoodId = filterNeighborhood.value;
});

retryLocationLoad.addEventListener("click", () => {
    loadProvinces();
});

// =====================================
// 22. Initial Load
// =====================================

loadProvinces();
loadBusinesses();

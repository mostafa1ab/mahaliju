
/* =====================================
   Service Request List
   Mock data for front-end development
===================================== */

document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // DOM Elements
    // =====================================

    const $ = (selector) => document.querySelector(selector);

    const grid = $("#requestsGrid");
    const count = $("#requestCount");
    const loading = $("#requestsLoading");
    const empty = $("#requestsEmpty");
    const error = $("#requestsError");
    const pagination = $("#requestsPagination");
    const paginationList = $("#paginationList");

    const searchForm = $("#requestSearchForm");
    const searchInput = $("#requestSearchInput");
    const sortSelect = $("#requestSort");

    const filterCategory = $("#filterCategory");
    const filterSubcategory = $("#filterSubcategory");
    const filterProvince = $("#filterProvince");
    const filterCity = $("#filterCity");

    const filterCount = $("#filterCount");
    const activeFilters = $("#activeRequestFilters");
    const activeFilterChips = $("#activeRequestFilterChips");


    // =====================================
    // Mock Requests
    // =====================================

    const requests = [

        {
            id: 101,
            title: "تعمیر و سرویس کولر گازی منزل",
            description: "کولر گازی منزل خنک نمی‌کند و نیاز به بررسی و سرویس دارد. ترجیحاً متخصص باتجربه برای بازدید و اعلام هزینه مراجعه کند.",
            category: "home",
            subcategory: "air-conditioning",
            categoryName: "خدمات ساختمان و منزل",
            icon: "bi-house-gear",
            province: "زنجان",
            city: "زنجان",
            area: "شهرک کارمندان",
            budget: 1500000,
            budgetLabel: "۱,۵۰۰,۰۰۰ تومان",
            offers: 2,
            date: "2026-11-23",
            dateLabel: "امروز"
        },

        {
            id: 102,
            title: "برق‌کشی و رفع اتصالی واحد مسکونی",
            description: "در بخشی از واحد برق قطع و وصل می‌شود. نیاز به بررسی سیم‌کشی و رفع اصولی اتصالی توسط برق‌کار ماهر دارم.",
            category: "home",
            subcategory: "electrical",
            categoryName: "خدمات ساختمان و منزل",
            icon: "bi-lightning-charge",
            province: "تهران",
            city: "تهران",
            area: "پونک",
            budget: null,
            budgetLabel: "توافقی",
            offers: 0,
            date: "2026-11-22",
            dateLabel: "دیروز"
        },

        {
            id: 103,
            title: "صافکاری و نقاشی گلگیر خودرو",
            description: "گلگیر سمت راست خودرو آسیب دیده و برای صافکاری و نقاشی به متخصص نیاز دارم. لطفاً هزینه و زمان تقریبی انجام کار را اعلام کنید.",
            category: "auto",
            subcategory: "body-paint",
            categoryName: "خدمات خودرو",
            icon: "bi-car-front",
            province: "اصفهان",
            city: "اصفهان",
            area: "مرداویج",
            budget: 4500000,
            budgetLabel: "۴,۵۰۰,۰۰۰ تومان",
            offers: 4,
            date: "2026-11-21",
            dateLabel: "۲ روز پیش"
        },

        {
            id: 104,
            title: "طراحی سایت معرفی محصولات فروشگاه",
            description: "برای فروشگاه محلی به یک وب‌سایت معرفی محصولات با طراحی واکنش‌گرا و پنل مدیریت ساده نیاز دارم. نمونه‌کار و زمان اجرا ارسال شود.",
            category: "digital",
            subcategory: "web-design",
            categoryName: "کامپیوتر و خدمات دیجیتال",
            icon: "bi-laptop",
            province: "زنجان",
            city: "ابهر",
            area: "مرکز شهر",
            budget: 12000000,
            budgetLabel: "۱۲,۰۰۰,۰۰۰ تومان",
            offers: 1,
            date: "2026-11-20",
            dateLabel: "۳ روز پیش"
        },

        {
            id: 105,
            title: "آموزش خصوصی ریاضی پایه نهم",
            description: "برای دانش‌آموز پایه نهم به معلم خصوصی مسلط به مباحث ریاضی نیاز داریم. کلاس‌ها ترجیحاً حضوری و هفته‌ای دو جلسه باشند.",
            category: "education",
            subcategory: "school-tutoring",
            categoryName: "آموزش و تدریس",
            icon: "bi-journal-bookmark",
            province: "تهران",
            city: "شهریار",
            area: "اندیشه",
            budget: null,
            budgetLabel: "توافقی",
            offers: 3,
            date: "2026-11-19",
            dateLabel: "۴ روز پیش"
        },

        {
            id: 106,
            title: "اصلاح و رنگ مو در منزل",
            description: "برای انجام رنگ و اصلاح مو در منزل به آرایشگر حرفه‌ای نیاز دارم. لطفاً نمونه‌کار و حدود قیمت را ارسال کنید.",
            category: "beauty",
            subcategory: "hair-color",
            categoryName: "زیبایی و سلامت",
            icon: "bi-scissors",
            province: "زنجان",
            city: "زنجان",
            area: "سعدی جنوبی",
            budget: 2500000,
            budgetLabel: "۲,۵۰۰,۰۰۰ تومان",
            offers: 5,
            date: "2026-11-18",
            dateLabel: "۵ روز پیش"
        },

        {
            id: 107,
            title: "نصب دوربین مداربسته برای مغازه",
            description: "برای یک مغازه به نصب چهار دوربین مداربسته و راه‌اندازی دستگاه ضبط نیاز دارم. بازدید و اعلام هزینه قبل از شروع کار انجام شود.",
            category: "home",
            subcategory: "surveillance",
            categoryName: "خدمات ساختمان و منزل",
            icon: "bi-camera-video",
            province: "گیلان",
            city: "رشت",
            area: "گلسار",
            budget: 8000000,
            budgetLabel: "۸,۰۰۰,۰۰۰ تومان",
            offers: 2,
            date: "2026-11-17",
            dateLabel: "۶ روز پیش"
        },

        {
            id: 108,
            title: "تعمیر لپ‌تاپ و تعویض فن",
            description: "لپ‌تاپ هنگام کار صدای زیادی دارد و داغ می‌کند. نیاز به بررسی فن و سرویس کامل دستگاه دارم.",
            category: "digital",
            subcategory: "computer-repair",
            categoryName: "کامپیوتر و خدمات دیجیتال",
            icon: "bi-pc-display",
            province: "آذربایجان شرقی",
            city: "تبریز",
            area: "ولیعصر",
            budget: null,
            budgetLabel: "توافقی",
            offers: 1,
            date: "2026-11-16",
            dateLabel: "یک هفته پیش"
        },

        {
            id: 109,
            title: "تعمیر جلوبندی و صدای چرخ جلو",
            description: "خودرو هنگام عبور از دست‌انداز صدای غیرعادی دارد. برای بررسی جلوبندی و دریافت برآورد هزینه درخواست متخصص دارم.",
            category: "auto",
            subcategory: "suspension",
            categoryName: "خدمات خودرو",
            icon: "bi-wrench-adjustable",
            province: "فارس",
            city: "شیراز",
            area: "معالی‌آباد",
            budget: 3000000,
            budgetLabel: "۳,۰۰۰,۰۰۰ تومان",
            offers: 0,
            date: "2026-11-15",
            dateLabel: "۸ روز پیش"
        }

    ];


    // =====================================
    // Subcategories
    // =====================================

    const subcategories = {

        home: [
            { value: "air-conditioning", label: "تعمیر و نصب کولر" },
            { value: "electrical", label: "برق‌کاری و سیم‌کشی" },
            { value: "plumbing", label: "لوله‌کشی و تأسیسات" },
            { value: "painting", label: "نقاشی ساختمان" },
            { value: "cleaning", label: "نظافت منزل" },
            { value: "surveillance", label: "نصب دوربین مداربسته" },
            { value: "carpentry", label: "نجاری و کابینت" },
            { value: "other-home", label: "سایر خدمات ساختمان" }
        ],

        auto: [
            { value: "body-paint", label: "صافکاری و نقاشی خودرو" },
            { value: "mechanic", label: "مکانیکی و تعمیر موتور" },
            { value: "suspension", label: "جلوبندی و تعلیق" },
            { value: "electrical-auto", label: "برق خودرو" },
            { value: "car-wash", label: "کارواش و دیتیلینگ" },
            { value: "other-auto", label: "سایر خدمات خودرو" }
        ],

        digital: [
            { value: "web-design", label: "طراحی سایت" },
            { value: "programming", label: "برنامه‌نویسی" },
            { value: "computer-repair", label: "تعمیر کامپیوتر و لپ‌تاپ" },
            { value: "mobile-repair", label: "تعمیر موبایل" },
            { value: "graphic-design", label: "طراحی گرافیک" },
            { value: "other-digital", label: "سایر خدمات دیجیتال" }
        ],

        education: [
            { value: "school-tutoring", label: "تدریس دروس مدرسه" },
            { value: "university-tutoring", label: "تدریس دروس دانشگاهی" },
            { value: "language", label: "آموزش زبان" },
            { value: "music", label: "آموزش موسیقی" },
            { value: "other-education", label: "سایر خدمات آموزشی" }
        ],

        beauty: [
            { value: "haircut", label: "اصلاح و کوتاهی مو" },
            { value: "hair-color", label: "رنگ و مش مو" },
            { value: "makeup", label: "آرایش و میکاپ" },
            { value: "nail", label: "خدمات ناخن" },
            { value: "skincare", label: "مراقبت پوست" },
            { value: "other-beauty", label: "سایر خدمات زیبایی" }
        ],

        other: [
            { value: "transport", label: "حمل‌ونقل و اسباب‌کشی" },
            { value: "photography", label: "عکاسی و فیلم‌برداری" },
            { value: "events", label: "مراسم و مناسبت‌ها" },
            { value: "other-service", label: "سایر خدمات" }
        ]

    };


    // =====================================
    // Locations
    // =====================================

    const locations = {
        "زنجان": ["زنجان", "ابهر"],
        "تهران": ["تهران", "شهریار"],
        "اصفهان": ["اصفهان"],
        "گیلان": ["رشت"],
        "آذربایجان شرقی": ["تبریز"],
        "فارس": ["شیراز"]
    };


    // =====================================
    // Application State
    // =====================================

    const state = {
        search: "",
        category: "",
        subcategory: "",
        province: "",
        city: "",
        budget: "",
        sort: "newest",
        page: 1,
        perPage: 6
    };


    // =====================================
    // Helper Functions
    // =====================================

    function escapeHTML(value) {
        return String(value).replace(/[&<>"']/g, (char) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        }[char]));
    }


    function toPersianNumber(value) {
        return Number(value).toLocaleString("fa-IR");
    }


    // =====================================
    // Render Request Card
    // =====================================

    function renderCard(item) {

        const query = encodeURIComponent(String(item.id));

        return `
            <article class="service-request-card">

                <div class="request-card-top">
                    <span class="request-category">
                        <i class="bi ${escapeHTML(item.icon)}"></i>
                        ${escapeHTML(item.categoryName)}
                    </span>

                    <span class="request-status">
                        در انتظار پیشنهاد
                    </span>
                </div>

                <h3 class="request-card-title" title="${escapeHTML(item.title)}">
                    ${escapeHTML(item.title)}
                </h3>

                <p class="request-card-description">
                    ${escapeHTML(item.description)}
                </p>

                <div class="request-card-meta">

                    <span class="request-card-location"
                          title="${escapeHTML(`${item.province}، ${item.city}، ${item.area}`)}">

                        <i class="bi bi-geo-alt"></i>

                        ${escapeHTML(`${item.province}، ${item.city}، ${item.area}`)}

                    </span>

                    <span>
                        <i class="bi bi-clock"></i>
                        ${escapeHTML(item.dateLabel)}
                    </span>

                </div>

                <div class="request-card-divider"></div>

                <div class="request-card-bottom">

                    <div class="request-budget">
                        <span class="request-budget-label">
                            بودجه اعلام‌شده
                        </span>

                        <strong class="request-budget-value">
                            ${escapeHTML(item.budgetLabel)}
                        </strong>
                    </div>

                    <span class="request-offers">
                        <i class="bi bi-chat-dots"></i>
                        ${toPersianNumber(item.offers)} پیشنهاد
                    </span>

                </div>

                <a class="request-card-link"
                   href="service-request-detail.html?id=${query}">

                    مشاهده جزئیات و ارسال پیشنهاد

                    <i class="bi bi-arrow-left"></i>

                </a>

            </article>
        `;
    }


    // =====================================
    // Filter Requests
    // =====================================

    function getFilteredRequests() {

        let result = requests.filter((item) => {

            const haystack = `
                ${item.title}
                ${item.description}
                ${item.categoryName}
                ${item.province}
                ${item.city}
                ${item.area}
            `.toLocaleLowerCase("fa");

            return (

                (!state.search || haystack.includes(state.search))

                && (!state.category || item.category === state.category)

                && (!state.subcategory || item.subcategory === state.subcategory)

                && (!state.province || item.province === state.province)

                && (!state.city || item.city === state.city)

                && (
                    !state.budget
                    || (
                        state.budget === "has"
                        ? item.budget !== null
                        : item.budget === null
                    )
                )

            );

        });


        // Sorting

        if (state.sort === "oldest") {

            result.sort((a, b) => a.date.localeCompare(b.date));

        } else if (state.sort === "offers") {

            result.sort((a, b) => a.offers - b.offers);

        } else {

            result.sort((a, b) => b.date.localeCompare(a.date));

        }

        return result;
    }


    // =====================================
    // Pagination
    // =====================================

    function renderPagination(totalPages) {

        if (totalPages <= 1) {

            pagination.classList.add("d-none");
            paginationList.innerHTML = "";

            return;
        }

        pagination.classList.remove("d-none");

        let html = `

            <li class="page-item ${state.page === 1 ? "disabled" : ""}">

                <button class="page-link"
                        type="button"
                        data-page="${state.page - 1}"
                        aria-label="صفحه قبلی">

                    <i class="bi bi-chevron-right"></i>

                </button>

            </li>

        `;


        for (let page = 1; page <= totalPages; page++) {

            html += `

                <li class="page-item ${state.page === page ? "active" : ""}">

                    <button class="page-link"
                            type="button"
                            data-page="${page}"
                            ${state.page === page ? 'aria-current="page"' : ""}>

                        ${toPersianNumber(page)}

                    </button>

                </li>

            `;

        }


        html += `

            <li class="page-item ${state.page === totalPages ? "disabled" : ""}">

                <button class="page-link"
                        type="button"
                        data-page="${state.page + 1}"
                        aria-label="صفحه بعدی">

                    <i class="bi bi-chevron-left"></i>

                </button>

            </li>

        `;

        paginationList.innerHTML = html;
    }


    // =====================================
    // Active Filters
    // =====================================

    function updateActiveFilters() {

        const chips = [];

        if (state.category) {

            chips.push($("#filterCategory option:checked").textContent);

        }

        if (state.subcategory) {

            chips.push($("#filterSubcategory option:checked").textContent);

        }

        if (state.province) {

            chips.push(state.province);

        }

        if (state.city) {

            chips.push(state.city);

        }

        if (state.budget) {

            chips.push(
                state.budget === "has"
                    ? "دارای بودجه"
                    : "بودجه توافقی"
            );

        }


        activeFilters.classList.toggle("d-none", chips.length === 0);

        activeFilterChips.innerHTML = chips
            .map((label) => `
                <span class="request-filter-chip">
                    ${escapeHTML(label)}
                </span>
            `)
            .join("");


        filterCount.textContent = toPersianNumber(chips.length);

        filterCount.classList.toggle("d-none", chips.length === 0);
    }


    // =====================================
    // Main Render
    // =====================================

    function render() {

        const filtered = getFilteredRequests();

        const totalPages = Math.max(
            1,
            Math.ceil(filtered.length / state.perPage)
        );

        state.page = Math.min(state.page, totalPages);

        const start = (state.page - 1) * state.perPage;

        const visible = filtered.slice(
            start,
            start + state.perPage
        );


        count.textContent = toPersianNumber(filtered.length);

        grid.innerHTML = visible.map(renderCard).join("");

        grid.classList.toggle("d-none", filtered.length === 0);

        empty.classList.toggle("d-none", filtered.length !== 0);

        error.classList.add("d-none");

        renderPagination(totalPages);

        updateActiveFilters();
    }


    // =====================================
    // Loading State
    // =====================================

    function setLoading(isLoading) {

        loading.classList.toggle("d-none", !isLoading);

        grid.classList.toggle("d-none", isLoading);

        pagination.classList.toggle("d-none", isLoading);

        if (isLoading) {

            empty.classList.add("d-none");

            error.classList.add("d-none");

        }
    }


    function loadRequests() {

        setLoading(true);

        window.setTimeout(() => {

            setLoading(false);

            render();

        }, 450);

    }


    // =====================================
    // Populate Provinces
    // =====================================

    function populateProvinces() {

        filterProvince.innerHTML = `

            <option value="">
                همه استان‌ها
            </option>

            ${Object.keys(locations).map((province) => `

                <option value="${escapeHTML(province)}">
                    ${escapeHTML(province)}
                </option>

            `).join("")}

        `;

    }


    // =====================================
    // Populate Cities
    // =====================================

    function populateCities(province) {

        const cities = province
            ? (locations[province] || [])
            : [];

        filterCity.innerHTML = `

            <option value="">
                همه شهرها
            </option>

            ${cities.map((city) => `

                <option value="${escapeHTML(city)}">
                    ${escapeHTML(city)}
                </option>

            `).join("")}

        `;

        filterCity.disabled = !province;

    }


    // =====================================
    // Populate Subcategories
    // =====================================

    function populateSubcategories(category) {

        const items = category
            ? (subcategories[category] || [])
            : [];


        if (!category || items.length === 0) {

            filterSubcategory.innerHTML = `

                <option value="">
                    ابتدا دسته‌بندی اصلی را انتخاب کن
                </option>

            `;

            filterSubcategory.disabled = true;

            return;
        }


        filterSubcategory.innerHTML = `

            <option value="">
                همه زیر‌دسته‌ها
            </option>

            ${items.map((item) => `

                <option value="${escapeHTML(item.value)}">
                    ${escapeHTML(item.label)}
                </option>

            `).join("")}

        `;

        filterSubcategory.disabled = false;

    }


    // =====================================
    // Reset Filters
    // =====================================

    function resetFilters() {

        state.category = "";
        state.subcategory = "";
        state.province = "";
        state.city = "";
        state.budget = "";
        state.page = 1;

        filterCategory.value = "";

        populateSubcategories("");

        filterProvince.value = "";

        populateCities("");


        $("input[name='requestBudget'][value='']").checked = true;


        document.querySelectorAll(".category-quicklink").forEach((button) => {

            button.classList.toggle(
                "active",
                button.dataset.category === "all"
            );

        });


        render();

    }


    // =====================================
    // Search
    // =====================================

    searchForm.addEventListener("submit", (event) => {

        event.preventDefault();

        state.search = searchInput.value
            .trim()
            .toLocaleLowerCase("fa");

        state.page = 1;

        loadRequests();

    });


    // =====================================
    // Sorting
    // =====================================

    sortSelect.addEventListener("change", () => {

        state.sort = sortSelect.value;

        state.page = 1;

        render();

    });


    // =====================================
    // Quick Category Links
    // =====================================

    document.querySelectorAll(".category-quicklink").forEach((button) => {

        button.addEventListener("click", () => {

            document.querySelectorAll(".category-quicklink").forEach((item) => {

                item.classList.remove("active");

            });


            button.classList.add("active");


            state.category = button.dataset.category === "all"
                ? ""
                : button.dataset.category;


            state.subcategory = "";

            filterCategory.value = state.category;

            populateSubcategories(state.category);

            state.page = 1;

            render();

        });

    });


    // =====================================
    // Main Category Change
    // =====================================

    filterCategory.addEventListener("change", () => {

        state.subcategory = "";

        populateSubcategories(filterCategory.value);

    });


    // =====================================
    // Province Change
    // =====================================

    filterProvince.addEventListener("change", () => {

        populateCities(filterProvince.value);

    });


    // =====================================
    // Apply Filters
    // =====================================

    $("#applyRequestFilters").addEventListener("click", () => {

        state.category = filterCategory.value;

        state.subcategory = filterSubcategory.value;

        state.province = filterProvince.value;

        state.city = filterCity.value;

        state.budget = $("input[name='requestBudget']:checked").value;

        state.page = 1;


        document.querySelectorAll(".category-quicklink").forEach((button) => {

            button.classList.toggle(
                "active",
                button.dataset.category === (state.category || "all")
            );

        });


        render();

    });


    // =====================================
    // Reset Buttons
    // =====================================

    $("#resetRequestFilters").addEventListener("click", resetFilters);

    $("#clearRequestFilters").addEventListener("click", resetFilters);


    $("#resetRequestSearch").addEventListener("click", () => {

        searchInput.value = "";

        state.search = "";

        resetFilters();

    });


    // =====================================
    // Retry
    // =====================================

    $("#retryRequests").addEventListener("click", loadRequests);


    // =====================================
    // Pagination Click
    // =====================================

    paginationList.addEventListener("click", (event) => {

        const button = event.target.closest("button[data-page]");

        if (!button || button.closest(".disabled")) return;

        state.page = Number(button.dataset.page);

        render();

        $(".requests-list-section").scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

    });


    // =====================================
    // Initial Setup
    // =====================================

    populateProvinces();

    populateSubcategories("");

    loadRequests();

});

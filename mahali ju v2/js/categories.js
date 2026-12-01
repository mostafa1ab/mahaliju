
/* ========================================
   Categories Data (Mock API)
======================================== */

const categoriesData = [
    {
        id: 1,
        title: "رستوران و کافه",
        slug: "restaurants",
        description: "رستوران‌ها، کافه‌ها و فست‌فودها",
        icon: "🍽️",
        businessCount: 125,
        subcategories: [
            { id: 101, title: "کافی‌شاپ", slug: "coffee-shops" },
            { id: 102, title: "رستوران", slug: "restaurants" },
            { id: 103, title: "فست‌فود", slug: "fast-food" },
            { id: 104, title: "کترینگ", slug: "catering" },
            { id: 105, title: "بستنی و آبمیوه", slug: "ice-cream-juice" }
        ]
    },
    {
        id: 2,
        title: "فروشگاه‌ها",
        slug: "shops",
        description: "فروشگاه‌ها و مراکز خرید",
        icon: "🛍️",
        businessCount: 98,
        subcategories: [
            { id: 201, title: "پوشاک", slug: "clothing" },
            { id: 202, title: "مواد غذایی", slug: "groceries" },
            { id: 203, title: "لوازم خانگی", slug: "home-appliances" },
            { id: 204, title: "موبایل و لوازم جانبی", slug: "mobile-accessories" },
            { id: 205, title: "لوازم آرایشی", slug: "cosmetics" }
        ]
    },
    {
        id: 3,
        title: "خدمات فنی",
        slug: "technical-services",
        description: "تعمیرات و خدمات تخصصی فنی",
        icon: "🛠️",
        businessCount: 76,
        subcategories: [
            { id: 301, title: "تعمیرات خودرو", slug: "car-repair" },
            { id: 302, title: "لوله‌کشی", slug: "plumbing" },
            { id: 303, title: "برق‌کاری", slug: "electrician" },
            { id: 304, title: "تعمیر لوازم خانگی", slug: "appliance-repair" },
            { id: 305, title: "صافکاری", slug: "auto-maker" },
            { id: 306, title: "خدمات ساختمانی", slug: "building-services" }
        ]
    },
    {
        id: 4,
        title: "زیبایی و آرایش",
        slug: "beauty",
        description: "سالن‌های زیبایی و خدمات آرایشی",
        icon: "💇",
        businessCount: 64,
        subcategories: [
            { id: 401, title: "آرایشگاه مردانه", slug: "barbershop" },
            { id: 402, title: "سالن زیبایی زنانه", slug: "beauty-salon" },
            { id: 403, title: "خدمات ناخن", slug: "nail-services" },
            { id: 404, title: "میکاپ و گریم", slug: "makeup" },
            { id: 405, title: "مراقبت پوست", slug: "skin-care" }
        ]
    },
    {
        id: 5,
        title: "پزشکی و سلامت",
        slug: "health",
        description: "مراکز درمانی و خدمات سلامت",
        icon: "🩺",
        businessCount: 52,
        subcategories: [
            { id: 501, title: "مطب پزشکان", slug: "doctors" },
            { id: 502, title: "داروخانه", slug: "pharmacy" },
            { id: 503, title: "آزمایشگاه", slug: "laboratory" },
            { id: 504, title: "دندانپزشکی", slug: "dentistry" },
            { id: 505, title: "فیزیوتراپی", slug: "physiotherapy" }
        ]
    },
    {
        id: 6,
        title: "آموزش",
        slug: "education",
        description: "آموزشگاه‌ها و مراکز آموزشی",
        icon: "📚",
        businessCount: 43,
        subcategories: [
            { id: 601, title: "آموزش زبان", slug: "language-schools" },
            { id: 602, title: "آموزش کامپیوتر", slug: "computer-training" },
            { id: 603, title: "آموزش موسیقی", slug: "music-classes" },
            { id: 604, title: "آموزش هنر", slug: "art-classes" },
            { id: 605, title: "آموزش رانندگی", slug: "driving-schools" }
        ]
    }
];


/* ========================================
   DOM Elements
======================================== */

const categoriesGrid = document.getElementById("categoriesGrid");
const categoriesLoading = document.getElementById("categoriesLoading");
const categoriesError = document.getElementById("categoriesError");
const categoriesEmpty = document.getElementById("categoriesEmpty");

const categoriesTotal = document.getElementById("categoriesTotal");

const categorySearch = document.getElementById("categorySearch");
const clearSearch = document.getElementById("clearSearch");
const retryCategories = document.getElementById("retryCategories");


/* ========================================
   API Function
======================================== */

// در آینده درخواست واقعی API در این تابع قرار می‌گیرد.
async function getCategories() {
    return categoriesData;
}


/* ========================================
   Helper Functions
======================================== */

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


function showStatus(status) {
    categoriesLoading.classList.toggle("d-none", status !== "loading");
    categoriesError.classList.toggle("d-none", status !== "error");
    categoriesEmpty.classList.toggle("d-none", status !== "empty");

    categoriesGrid.classList.toggle("d-none", status !== "success");
}


/* ========================================
   Render Categories
======================================== */

function renderCategories(categories) {

    categoriesGrid.innerHTML = "";

    categoriesTotal.textContent =
        `${categories.length.toLocaleString("fa-IR")} دسته‌بندی`;

    categories.forEach(category => {

        const subcategoriesHTML = category.subcategories.map(subcategory => `
            <a
                href="/category/${encodeURIComponent(subcategory.slug)}"
                class="subcategory-link"
            >
                ${escapeHTML(subcategory.title)}
            </a>
        `).join("");

        const card = document.createElement("article");

        card.className = "category-card";

        card.innerHTML = `
            <div class="category-card-header">

                <div class="category-icon" aria-hidden="true">
                    ${escapeHTML(category.icon)}
                </div>

                <div class="category-info">

                    <h3 title="${escapeHTML(category.title)}">
                        ${escapeHTML(category.title)}
                    </h3>

                    <p>
                        ${escapeHTML(category.description)}
                    </p>

                    <span class="category-business-count">
                        ${Number(category.businessCount).toLocaleString("fa-IR")}
                        کسب‌وکار ثبت‌شده
                    </span>

                </div>

            </div>


            <button
                type="button"
                class="category-toggle"
                aria-expanded="false"
            >
                <span>
                    <i class="bi bi-grid"></i>
                    مشاهده زیر دسته‌ها
                </span>

                <i class="bi bi-chevron-down"></i>
            </button>


            <div class="category-subcategories">
                ${subcategoriesHTML}
            </div>
        `;

        categoriesGrid.appendChild(card);
    });

    showStatus("success");
}


/* ========================================
   Load Categories
======================================== */

let allCategories = [];

async function loadCategories() {

    showStatus("loading");

    categoriesTotal.textContent = "در حال دریافت...";

    try {

        const categories = await getCategories();

        if (!Array.isArray(categories)) {
            throw new Error("Invalid categories data");
        }

        allCategories = categories;

        renderCategories(allCategories);

    } catch (error) {

        console.error("Categories loading error:", error);

        categoriesTotal.textContent = "خطا در دریافت اطلاعات";

        showStatus("error");
    }
}


/* ========================================
   Search Categories
======================================== */

function searchCategories(searchValue) {

    const value = searchValue.trim().toLocaleLowerCase("fa");

    clearSearch.classList.toggle("show", value.length > 0);

    if (!value) {
        renderCategories(allCategories);
        return;
    }

    const filteredCategories = allCategories.filter(category => {

        const categoryText = [
            category.title,
            category.description,
            ...category.subcategories.map(item => item.title)
        ].join(" ").toLocaleLowerCase("fa");

        return categoryText.includes(value);
    });

    if (filteredCategories.length === 0) {

        categoriesGrid.innerHTML = "";

        categoriesTotal.textContent = "۰ دسته‌بندی";

        showStatus("empty");

        return;
    }

    renderCategories(filteredCategories);
}


/* ========================================
   Toggle Subcategories
======================================== */

categoriesGrid.addEventListener("click", event => {

    const toggleButton = event.target.closest(".category-toggle");

    if (!toggleButton) return;

    const card = toggleButton.closest(".category-card");

    const subcategories = card.querySelector(".category-subcategories");

    const isExpanded = toggleButton.getAttribute("aria-expanded") === "true";

    toggleButton.setAttribute("aria-expanded", String(!isExpanded));

    subcategories.classList.toggle("show", !isExpanded);
});


/* ========================================
   Event Listeners
======================================== */

categorySearch.addEventListener("input", () => {
    searchCategories(categorySearch.value);
});


clearSearch.addEventListener("click", () => {

    categorySearch.value = "";

    searchCategories("");

    categorySearch.focus();
});


retryCategories.addEventListener("click", () => {
    loadCategories();
});


/* ========================================
   Initial Load
======================================== */

loadCategories();

let test = document.querySelector('#categorySearch')

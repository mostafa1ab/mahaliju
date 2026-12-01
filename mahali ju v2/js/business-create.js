
document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    // =========================================
    // تنظیمات صفحه
    // =========================================

    const CONFIG = {
        useMockData: true,
        useMockSubmit: true,
        maxLogoSize: 5 * 1024 * 1024,
        maxImageSize: 5 * 1024 * 1024,
        maxImages: 5,
        storageKeys: {
            authenticated: "mahaliJuDemoAuthenticated",
            verification: "mahaliJuVerificationStatus",
            roles: "mahaliJuDemoRoles",
            businesses: "mahaliJuDemoBusinesses"
        }
    };

    const mockData = {
        categories: {
            food: [
                { id: "restaurant", name: "رستوران" },
                { id: "cafe", name: "کافه" },
                { id: "fast-food", name: "فست‌فود" },
                { id: "catering", name: "تهیه غذا و کترینگ" },
                { id: "traditional-food", name: "غذای سنتی" }
            ],
            shop: [
                { id: "clothing", name: "پوشاک" },
                { id: "supermarket", name: "سوپرمارکت" },
                { id: "home-appliance", name: "لوازم خانگی" },
                { id: "digital-store", name: "کالای دیجیتال" },
                { id: "other-store", name: "سایر فروشگاه‌ها" }
            ],
            technical: [
                { id: "car-repair", name: "تعمیر خودرو" },
                { id: "home-repair", name: "تعمیرات ساختمان" },
                { id: "electrician", name: "برق‌کاری" },
                { id: "plumbing", name: "لوله‌کشی" },
                { id: "appliance-repair", name: "تعمیر لوازم خانگی" }
            ],
            beauty: [
                { id: "hair-salon", name: "آرایشگاه" },
                { id: "beauty-clinic", name: "کلینیک زیبایی" },
                { id: "nail", name: "خدمات ناخن" },
                { id: "skin-care", name: "خدمات پوست" }
            ],
            health: [
                { id: "doctor", name: "مطب پزشک" },
                { id: "clinic", name: "درمانگاه" },
                { id: "pharmacy", name: "داروخانه" },
                { id: "physiotherapy", name: "فیزیوتراپی" },
                { id: "dentistry", name: "دندان‌پزشکی" }
            ],
            education: [
                { id: "language", name: "آموزشگاه زبان" },
                { id: "school", name: "آموزشگاه درسی" },
                { id: "art", name: "آموزش هنر" },
                { id: "music", name: "آموزش موسیقی" },
                { id: "private-tutor", name: "تدریس خصوصی" }
            ],
            digital: [
                { id: "computer-repair", name: "تعمیرات کامپیوتر" },
                { id: "web-design", name: "طراحی سایت" },
                { id: "software", name: "خدمات نرم‌افزاری" },
                { id: "printing", name: "خدمات چاپ" }
            ],
            transport: [
                { id: "moving", name: "باربری و اسباب‌کشی" },
                { id: "taxi", name: "تاکسی و حمل‌ونقل" },
                { id: "freight", name: "حمل بار" }
            ],
            other: [
                { id: "other", name: "سایر" }
            ]
        },

        provinces: [
            { id: "p1", name: "زنجان" },
            { id: "p2", name: "تهران" }
        ],

        cities: {
            p1: [
                { id: "c1", name: "زنجان" },
                { id: "c2", name: "ابهر" },
                { id: "c3", name: "خرمدره" }
            ],
            p2: [
                { id: "c4", name: "تهران" },
                { id: "c5", name: "ری" },
                { id: "c6", name: "شهریار" }
            ]
        }
    };

    // =========================================
    // عناصر صفحه
    // =========================================

    const form = document.getElementById("businessCreateForm");

    if (!form) return;

    const categorySelect = document.getElementById("businessCategory");
    const subcategorySelect = document.getElementById("businessSubcategory");
    const provinceSelect = document.getElementById("businessProvince");
    const citySelect = document.getElementById("businessCity");

    const businessModeInputs = form.querySelectorAll(
        'input[name="business_mode"]'
    );

    const addressInput = document.getElementById("businessAddress");

    const logoInput = document.getElementById("businessLogo");
    const imagesInput = document.getElementById("businessImages");

    const feedback = document.getElementById("businessFormFeedback");
    const submitButton = document.getElementById("submitBusiness");

    const submitText = submitButton?.querySelector(".submit-text");
    const submitLoading = submitButton?.querySelector(".submit-loading");

    const accessNotice = document.querySelector(".business-access-notice");

    let isSubmitting = false;

    let selectedLogo = null;
    let selectedImages = [];

    let selectedProvince = null;
    let selectedCity = null;

    // =========================================
    // ابزارهای عمومی
    // =========================================

    function delay(milliseconds) {
        return new Promise(resolve => window.setTimeout(resolve, milliseconds));
    }

    function normalizeDigits(value) {
        const persianDigits = "۰۱۲۳۴۵۶۷۸۹";
        const arabicDigits = "٠١٢٣٤٥٦٧٨٩";

        return String(value).replace(/[۰-۹٠-٩]/g, digit => {
            const persianIndex = persianDigits.indexOf(digit);

            if (persianIndex !== -1) {
                return String(persianIndex);
            }

            return String(arabicDigits.indexOf(digit));
        });
    }

    function showFeedback(message, type = "error") {
        if (!feedback) return;

        feedback.textContent = message;
        feedback.className = `business-form-feedback show ${type}`;

        feedback.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });
    }

    function clearFeedback() {
        if (!feedback) return;

        feedback.textContent = "";
        feedback.className = "business-form-feedback";
    }

    function setFieldError(field, hasError) {
        if (!field) return;

        field.classList.toggle("is-invalid", hasError);

        field.setAttribute(
            "aria-invalid",
            hasError ? "true" : "false"
        );
    }

    function fillSelect(select, items, placeholder) {
        if (!select) return;

        select.replaceChildren();

        const firstOption = document.createElement("option");

        firstOption.value = "";
        firstOption.textContent = placeholder;

        select.appendChild(firstOption);

        items.forEach(item => {
            const option = document.createElement("option");

            option.value = item.id;
            option.textContent = item.name;

            select.appendChild(option);
        });
    }

    function readLocalStorage(key, fallback = null) {
        try {
            const value = localStorage.getItem(key);

            return value === null ? fallback : value;
        } catch (error) {
            console.warn("خواندن اطلاعات ذخیره‌شده ممکن نشد:", error);

            return fallback;
        }
    }

    function readJSON(key, fallback = null) {
        try {
            const value = localStorage.getItem(key);

            return value ? JSON.parse(value) : fallback;
        } catch (error) {
            console.warn("خواندن داده آزمایشی ممکن نشد:", error);

            return fallback;
        }
    }

    // =========================================
    // کنترل دسترسی آزمایشی
    // =========================================

    function getAccessState() {
        const isAuthenticated = readLocalStorage(
            CONFIG.storageKeys.authenticated,
            "false"
        ) === "true";

        const verification = readJSON(
            CONFIG.storageKeys.verification,
            { status: "unverified" }
        );

        const roles = readJSON(
            CONFIG.storageKeys.roles,
            ["user"]
        );

        return {
            isAuthenticated,
            isVerified: verification?.status === "verified",
            hasBusinessRole: Array.isArray(roles) &&
                roles.includes("business")
        };
    }

    function renderAccessState() {
        const access = getAccessState();

        const canSubmit =
            access.isAuthenticated &&
            access.isVerified &&
            access.hasBusinessRole;

        if (accessNotice) {
            let message = "";
            let link = "";

            if (!access.isAuthenticated) {
                message = "برای ثبت کسب‌وکار ابتدا وارد حساب کاربری خود شو.";
                link = '<a href="auth.html">ورود به حساب کاربری</a>';
            } else if (!access.isVerified) {
                message = "برای ثبت کسب‌وکار، ابتدا باید احراز هویت حساب کاربری‌ات تأیید شود.";
                link = '<a href="dashboard.html">رفتن به بخش احراز هویت</a>';
            } else if (!access.hasBusinessRole) {
                message = "برای ثبت کسب‌وکار باید نقش صاحب کسب‌وکار را فعال کنی.";
                link = '<a href="dashboard.html">رفتن به داشبورد و فعال‌سازی نقش</a>';
            } else {
                message = "شرایط آزمایشی ثبت کسب‌وکار برقرار است. اطلاعات پس از ثبت در وضعیت بررسی قرار می‌گیرد.";
            }

            const icon = document.createElement("i");

            icon.className = canSubmit
                ? "bi bi-shield-check"
                : "bi bi-info-circle";

            icon.setAttribute("aria-hidden", "true");

            const content = document.createElement("div");

            const title = document.createElement("strong");

            title.textContent = canSubmit
                ? "دسترسی ثبت کسب‌وکار فعال است"
                : "تکمیل شرایط ثبت کسب‌وکار";

            const paragraph = document.createElement("p");
            paragraph.textContent = message;

            content.append(title, paragraph);

            if (link) {
                const linkContainer = document.createElement("div");

                linkContainer.innerHTML = link;

                content.appendChild(linkContainer);
            }

            accessNotice.replaceChildren(icon, content);

            accessNotice.classList.toggle("access-ready", canSubmit);
        }

        // فرم برای مشاهده و تکمیل اطلاعات همیشه در دسترس است.
        // کنترل مجوز نهایی هنگام ارسال فرم انجام می‌شود؛ در غیر این صورت
        // دکمه‌های تغییر حالت ساعات کاری نیز بی‌دلیل غیرفعال می‌شوند.
        if (submitButton) {
            submitButton.disabled = !canSubmit;
        }

        if (!canSubmit) {
            showFeedback(
                "برای فعال شدن فرم، ورود، احراز هویت تأییدشده و نقش صاحب کسب‌وکار لازم است.",
                "error"
            );
        } else {
            clearFeedback();
        }

        return canSubmit;
    }

    // =========================================
    // دسته‌بندی و زیر‌دسته
    // =========================================

    function loadSubcategories(categoryId) {
        const items = mockData.categories[categoryId] || [];

        fillSelect(
            subcategorySelect,
            items,
            items.length
                ? "انتخاب زیر‌دسته"
                : "زیر‌دسته‌ای برای این گروه ثبت نشده است"
        );

        subcategorySelect.disabled = items.length === 0;

        setFieldError(subcategorySelect, false);
    }

    categorySelect?.addEventListener("change", () => {
        loadSubcategories(categorySelect.value);
        clearFeedback();
    });

    // =========================================
    // استان و شهر
    // =========================================

    async function loadProvinces() {
        if (!provinceSelect) return;

        provinceSelect.disabled = true;

        fillSelect(
            provinceSelect,
            [],
            "در حال دریافت استان‌ها..."
        );

        try {
            await delay(250);

            const provinces = CONFIG.useMockData
                ? mockData.provinces
                : [];

            fillSelect(
                provinceSelect,
                provinces,
                "انتخاب استان"
            );

            provinceSelect.disabled = false;

        } catch (error) {
            fillSelect(
                provinceSelect,
                [],
                "خطا در دریافت استان‌ها"
            );

            showFeedback(
                "دریافت فهرست استان‌ها با مشکل مواجه شد. دوباره صفحه را بارگذاری کن."
            );
        }
    }

    async function loadCities(provinceId) {
        citySelect.disabled = true;

        selectedCity = null;

        fillSelect(
            citySelect,
            [],
            "در حال دریافت شهرها..."
        );

        if (!provinceId) {
            fillSelect(
                citySelect,
                [],
                "ابتدا استان را انتخاب کن"
            );

            return;
        }

        try {
            await delay(200);

            const cities = CONFIG.useMockData
                ? (mockData.cities[provinceId] || [])
                : [];

            fillSelect(
                citySelect,
                cities,
                cities.length
                    ? "انتخاب شهر"
                    : "شهری در داده آزمایشی موجود نیست"
            );

            citySelect.disabled = cities.length === 0;

        } catch (error) {
            fillSelect(
                citySelect,
                [],
                "خطا در دریافت شهرها"
            );

            showFeedback(
                "دریافت شهرهای استان انتخاب‌شده با مشکل مواجه شد."
            );
        }
    }

    provinceSelect?.addEventListener("change", async () => {
        selectedProvince = mockData.provinces.find(
            province => province.id === provinceSelect.value
        ) || null;

        setFieldError(provinceSelect, false);

        selectedCity = null;

        await loadCities(provinceSelect.value);

        clearFeedback();
    });

    citySelect?.addEventListener("change", () => {
        const cities = mockData.cities[provinceSelect.value] || [];

        selectedCity = cities.find(
            city => city.id === citySelect.value
        ) || null;

        setFieldError(citySelect, false);

        clearFeedback();
    });

    // =========================================
    // نوع فعالیت و الزام آدرس
    // =========================================

    function updateAddressRequirement() {
        const selectedMode = form.querySelector(
            'input[name="business_mode"]:checked'
        )?.value;

        const addressIsRequired = [
            "in_person",
            "hybrid"
        ].includes(selectedMode);

        addressInput.required = addressIsRequired;

        const label = form.querySelector(
            'label[for="businessAddress"]'
        );

        const requiredMark = label?.querySelector("span");

        if (label && addressIsRequired && !requiredMark) {
            const mark = document.createElement("span");

            mark.textContent = " *";

            label.appendChild(mark);

        } else if (label && !addressIsRequired && requiredMark) {
            requiredMark.remove();
        }

        if (!addressIsRequired) {
            setFieldError(addressInput, false);
        }
    }

    businessModeInputs.forEach(input => {
        input.addEventListener("change", updateAddressRequirement);
    });

    updateAddressRequirement();

    // =========================================
    // ساعات کاری
    // =========================================

    const fixedHoursMode = document.getElementById("fixedHoursMode");
    const variableHoursModeElement = document.getElementById("variableHoursMode");
    const showVariableHoursButton = document.getElementById("showVariableHours");
    const showFixedHoursButton = document.getElementById("showFixedHours");
    const fixedStartInput = document.getElementById("fixedStartTime");
    const fixedEndInput = document.getElementById("fixedEndTime");

    let workingHoursMode = "fixed";

    const workingDays = [
        { id: "saturday", name: "شنبه" },
        { id: "sunday", name: "یکشنبه" },
        { id: "monday", name: "دوشنبه" },
        { id: "tuesday", name: "سه‌شنبه" },
        { id: "wednesday", name: "چهارشنبه" },
        { id: "thursday", name: "پنجشنبه" },
        { id: "friday", name: "جمعه" }
    ];

    const fixedDayCheckboxes = new Map();
    const variableDayRows = new Map();

    function addWorkingHoursStyles() {
        if (document.getElementById("businessWorkingHoursFixStyles")) return;

        const style = document.createElement("style");
        style.id = "businessWorkingHoursFixStyles";
        style.textContent = `
            .working-hours-error { display: none; margin-top: 8px; color: #c0392b; font-size: 12px; line-height: 1.8; }
            .working-hours-error.show { display: block; }
            .variable-day-status { margin-inline-start: auto; color: #718096; font-size: 10px; }
            .variable-day-row:not(.is-disabled) .variable-day-status { color: #198754; }
            .second-range-toggle { margin-top: 9px; }
            .variable-day-row.is-disabled .second-range-toggle { opacity: .65; }
        `;
        document.head.appendChild(style);
    }

    const fixedWorkingHoursError = createWorkingHoursError(
        fixedHoursMode,
        "fixed-working-hours-error"
    );

    function createWorkingHoursError(parent, className) {
        if (!parent) return null;

        let error = parent.querySelector(`.${className}`);

        if (!error) {
            error = document.createElement("div");
            error.className = `working-hours-error ${className}`;
            error.setAttribute("role", "alert");
            error.setAttribute("aria-live", "polite");
            parent.appendChild(error);
        }

        return error;
    }

    function getTimeInput(row, name) {
        return row.querySelector(`input[name="${name}"]`);
    }

    function initializeWorkingHours() {
        if (
            !fixedHoursMode ||
            !variableHoursModeElement ||
            !showVariableHoursButton ||
            !showFixedHoursButton ||
            !fixedStartInput ||
            !fixedEndInput
        ) {
            console.warn("ساختار HTML ساعات کاری کامل نیست.");
            return;
        }

        addWorkingHoursStyles();

        // دریافت چک‌باکس‌های روزهای حالت ثابت
        fixedHoursMode.querySelectorAll('input[name="fixed_days[]"]').forEach(input => {
            fixedDayCheckboxes.set(input.value, input);
        });

        // آماده‌سازی ردیف‌های ساعات متغیر موجود در HTML
        variableHoursModeElement.querySelectorAll(".variable-day-row").forEach(row => {
            const activeCheckbox = row.querySelector('input[type="checkbox"]');
            if (!activeCheckbox) return;

            const dayIdMatch = activeCheckbox.name.match(/variable_days\[([^\]]+)\]/);
            const dayId = dayIdMatch?.[1];
            if (!dayId) return;

            const timeInputs = row.querySelectorAll('input[type="time"]');
            const firstStart = timeInputs[0];
            const firstEnd = timeInputs[1];
            if (!firstStart || !firstEnd) return;

            // ساخت خطای اختصاصی هر روز
            const error = createWorkingHoursError(row, "variable-day-error");

            const heading = row.querySelector(".variable-day-row-heading");
            let status = row.querySelector(".variable-day-status");
            if (heading && !status) {
                status = document.createElement("span");
                status.className = "variable-day-status";
                heading.appendChild(status);
            }

            // ساخت کنترل افزودن بازه دوم
            const secondRange = document.createElement("div");
            secondRange.className = "variable-day-times variable-second-range";
            secondRange.style.gridTemplateColumns = "minmax(0, 1fr) auto minmax(0, 1fr)";
            secondRange.hidden = true;

            const secondStart = document.createElement("input");
            secondStart.type = "time";
            secondStart.className = "form-control";
            secondStart.name = `variable_days[${dayId}][second_start]`;
            secondStart.setAttribute("aria-label", `شروع بازه دوم ${workingDays.find(day => day.id === dayId)?.name || ""}`);

            const separator = document.createElement("span");
            separator.textContent = "تا";

            const secondEnd = document.createElement("input");
            secondEnd.type = "time";
            secondEnd.className = "form-control";
            secondEnd.name = `variable_days[${dayId}][second_end]`;
            secondEnd.setAttribute("aria-label", `پایان بازه دوم ${workingDays.find(day => day.id === dayId)?.name || ""}`);

            secondRange.append(secondStart, separator, secondEnd);

            const addRangeButton = document.createElement("button");
            addRangeButton.type = "button";
            addRangeButton.className = "second-range-toggle";
            addRangeButton.textContent = "+ افزودن بازه دوم";
            addRangeButton.setAttribute("aria-expanded", "false");

            const firstTimesContainer = firstStart.closest(".variable-day-times") || firstStart.parentElement;
            firstTimesContainer.style.gridTemplateColumns = "minmax(0, 1fr) auto minmax(0, 1fr)";
            firstTimesContainer.insertAdjacentElement("afterend", secondRange);
            secondRange.insertAdjacentElement("afterend", addRangeButton);

            const day = {
                row,
                checkbox: activeCheckbox,
                firstStart,
                firstEnd,
                secondStart,
                secondEnd,
                secondRange,
                addRangeButton,
                error
            };

            variableDayRows.set(dayId, day);

            activeCheckbox.addEventListener("change", () => {
                updateVariableDayState(dayId);
                clearWorkingHoursError(error);
            });

            addRangeButton.addEventListener("click", () => {
                const willShow = secondRange.hidden;
                secondRange.hidden = !willShow;
                addRangeButton.textContent = willShow
                    ? "− حذف بازه دوم"
                    : "+ افزودن بازه دوم";
                addRangeButton.setAttribute("aria-expanded", String(willShow));
                clearWorkingHoursError(error);

                if (willShow) secondStart.focus();
            });

            [firstStart, firstEnd, secondStart, secondEnd].forEach(input => {
                input.addEventListener("input", () => {
                    setFieldError(input, false);
                    clearWorkingHoursError(error);
                });
            });

            updateVariableDayState(dayId);
        });

        showVariableHoursButton.addEventListener("click", () => {
            setWorkingHoursMode("variable");
        });

        showFixedHoursButton.addEventListener("click", () => {
            setWorkingHoursMode("fixed");
        });

        [fixedStartInput, fixedEndInput].forEach(input => {
            input.addEventListener("input", () => {
                setFieldError(input, false);
                clearWorkingHoursError(fixedWorkingHoursError);
            });
        });

        fixedDayCheckboxes.forEach(checkbox => {
            checkbox.addEventListener("change", () => {
                clearWorkingHoursError(fixedWorkingHoursError);
            });
        });

        setWorkingHoursMode("fixed");
    }

    function setWorkingHoursMode(mode) {
        workingHoursMode = mode === "variable" ? "variable" : "fixed";

        const isFixed = workingHoursMode === "fixed";
        fixedHoursMode.hidden = !isFixed;
        variableHoursModeElement.hidden = isFixed;

        showVariableHoursButton.setAttribute("aria-pressed", String(isFixed));
        showFixedHoursButton.setAttribute("aria-pressed", String(!isFixed));

        showVariableHoursButton.classList.toggle("active", isFixed);
        showFixedHoursButton.classList.toggle("active", !isFixed);

        clearAllWorkingHoursErrors();
    }

    function updateVariableDayState(dayId) {
        const day = variableDayRows.get(dayId);
        if (!day) return;

        const isActive = day.checkbox.checked;
        day.row.classList.toggle("is-disabled", !isActive);

        const status = day.row.querySelector(".variable-day-status");
        if (status) status.textContent = isActive ? "فعال" : "تعطیل";

        // ورودی‌ها را disable نمی‌کنیم تا مقدار روز غیرفعال هنگام تغییر حالت حفظ شود.
        day.row.setAttribute("aria-disabled", String(!isActive));
    }

    function clearWorkingHoursError(error) {
        if (!error) return;
        error.textContent = "";
        error.classList.remove("show");
    }

    function showWorkingHoursError(error, message) {
        if (!error) return;
        error.textContent = message;
        error.classList.add("show");
    }

    function clearAllWorkingHoursErrors() {
        clearWorkingHoursError(fixedWorkingHoursError);
        setFieldError(fixedStartInput, false);
        setFieldError(fixedEndInput, false);

        variableDayRows.forEach(day => {
            clearWorkingHoursError(day.error);
            [day.firstStart, day.firstEnd, day.secondStart, day.secondEnd]
                .forEach(input => setFieldError(input, false));
        });
    }

    function isValidTimeOrder(start, end) {
        return Boolean(start && end && start < end);
    }

    function hasAnyValue(...values) {
        return values.some(value => String(value || "").trim() !== "");
    }

    function validateFixedWorkingHours() {
        clearWorkingHoursError(fixedWorkingHoursError);
        setFieldError(fixedStartInput, false);
        setFieldError(fixedEndInput, false);

        const selectedDays = Array.from(fixedDayCheckboxes.entries())
            .filter(([, checkbox]) => checkbox.checked)
            .map(([dayId]) => dayId);

        // بدون انتخاب روز، ساعات کاری مشخص نشده و مقدار null ذخیره می‌شود.
        if (selectedDays.length === 0) {
            return { valid: true, data: null };
        }

        const start = fixedStartInput.value;
        const end = fixedEndInput.value;

        if (!start || !end) {
            if (!start) setFieldError(fixedStartInput, true);
            if (!end) setFieldError(fixedEndInput, true);

            showWorkingHoursError(
                fixedWorkingHoursError,
                "برای روزهای انتخاب‌شده، ساعت شروع و پایان را مشخص کن."
            );

            return {
                valid: false,
                data: null,
                field: !start ? fixedStartInput : fixedEndInput
            };
        }

        if (!isValidTimeOrder(start, end)) {
            setFieldError(fixedStartInput, true);
            setFieldError(fixedEndInput, true);
            showWorkingHoursError(
                fixedWorkingHoursError,
                "ساعت پایان باید بعد از ساعت شروع باشد. عبور از نیمه‌شب در این نسخه پشتیبانی نمی‌شود."
            );
            return { valid: false, data: null, field: fixedEndInput };
        }

        return {
            valid: true,
            data: { mode: "fixed", days: selectedDays, start, end }
        };
    }

    function validateVariableWorkingHours() {
        let firstInvalidField = null;
        let hasInvalidData = false;
        const daysData = {};

        variableDayRows.forEach((day, dayId) => {
            clearWorkingHoursError(day.error);
            [day.firstStart, day.firstEnd, day.secondStart, day.secondEnd]
                .forEach(input => setFieldError(input, false));

            // اطلاعات روز غیرفعال حفظ می‌شود، اما در اعتبارسنجی و ذخیره نمی‌آید.
            if (!day.checkbox.checked) return;

            const firstStart = day.firstStart.value;
            const firstEnd = day.firstEnd.value;
            const secondStart = day.secondStart.value;
            const secondEnd = day.secondEnd.value;

            if (!firstStart || !firstEnd) {
                if (!firstStart) {
                    setFieldError(day.firstStart, true);
                    firstInvalidField ||= day.firstStart;
                }
                if (!firstEnd) {
                    setFieldError(day.firstEnd, true);
                    firstInvalidField ||= day.firstEnd;
                }
                showWorkingHoursError(day.error, "برای روز فعال، ساعت شروع و پایان بازه اول را وارد کن.");
                hasInvalidData = true;
                return;
            }

            if (!isValidTimeOrder(firstStart, firstEnd)) {
                setFieldError(day.firstStart, true);
                setFieldError(day.firstEnd, true);
                firstInvalidField ||= day.firstEnd;
                showWorkingHoursError(day.error, "پایان بازه اول باید بعد از شروع آن باشد.");
                hasInvalidData = true;
                return;
            }

            const dayData = {
                active: true,
                ranges: [{ start: firstStart, end: firstEnd }]
            };

            const secondRangeVisible = !day.secondRange.hidden;
            const secondRangeHasValue = hasAnyValue(secondStart, secondEnd);

            if (secondRangeVisible || secondRangeHasValue) {
                if (!secondStart || !secondEnd) {
                    if (!secondStart) {
                        setFieldError(day.secondStart, true);
                        firstInvalidField ||= day.secondStart;
                    }
                    if (!secondEnd) {
                        setFieldError(day.secondEnd, true);
                        firstInvalidField ||= day.secondEnd;
                    }
                    showWorkingHoursError(day.error, "برای بازه دوم، هر دو ساعت شروع و پایان را وارد کن.");
                    hasInvalidData = true;
                    return;
                }

                if (!isValidTimeOrder(secondStart, secondEnd)) {
                    setFieldError(day.secondStart, true);
                    setFieldError(day.secondEnd, true);
                    firstInvalidField ||= day.secondEnd;
                    showWorkingHoursError(day.error, "پایان بازه دوم باید بعد از شروع آن باشد.");
                    hasInvalidData = true;
                    return;
                }

                if (secondStart <= firstEnd) {
                    setFieldError(day.secondStart, true);
                    firstInvalidField ||= day.secondStart;
                    showWorkingHoursError(day.error, "شروع بازه دوم باید بعد از پایان بازه اول باشد.");
                    hasInvalidData = true;
                    return;
                }

                dayData.ranges.push({ start: secondStart, end: secondEnd });
            }

            daysData[dayId] = dayData;
        });

        if (hasInvalidData) {
            return { valid: false, data: null, field: firstInvalidField };
        }

        if (Object.keys(daysData).length === 0) {
            return { valid: true, data: null };
        }

        return {
            valid: true,
            data: { mode: "variable", days: daysData }
        };
    }

    function getWorkingHoursData() {
        const result = workingHoursMode === "fixed"
            ? validateFixedWorkingHours()
            : validateVariableWorkingHours();

        return result.valid ? result.data : null;
    }

    function validateWorkingHours() {
        const result = workingHoursMode === "fixed"
            ? validateFixedWorkingHours()
            : validateVariableWorkingHours();

        return {
            valid: result.valid,
            field: result.field || null
        };
    }

    function resetWorkingHours() {
        workingHoursMode = "fixed";

        fixedDayCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        fixedStartInput.value = "";
        fixedEndInput.value = "";

        variableDayRows.forEach((day, dayId) => {
            day.checkbox.checked = false;
            day.firstStart.value = "";
            day.firstEnd.value = "";
            day.secondStart.value = "";
            day.secondEnd.value = "";
            day.secondRange.hidden = true;
            day.addRangeButton.textContent = "+ افزودن بازه دوم";
            day.addRangeButton.setAttribute("aria-expanded", "false");
            updateVariableDayState(dayId);
        });

        clearAllWorkingHoursErrors();
        setWorkingHoursMode("fixed");
    }

    initializeWorkingHours();

    // =========================================
    // شمارنده و پاک‌کردن خطاها
    // =========================================

    form.querySelectorAll("input, textarea, select").forEach(field => {
        field.addEventListener("input", () => {
            setFieldError(field, false);
            clearFeedback();
        });

        field.addEventListener("change", () => {
            setFieldError(field, false);
            clearFeedback();
        });
    });

    // =========================================
    // مدیریت فایل‌ها و نمایش نام فایل انتخاب‌شده
    // =========================================

    function createFileInfoElement(input, className) {
        const container = document.createElement("div");

        container.className = className;
        container.setAttribute("aria-live", "polite");

        input?.closest(".business-image-field")?.appendChild(container);

        return container;
    }

    const logoInfo = createFileInfoElement(
        logoInput,
        "business-file-info"
    );

    const imagesInfo = createFileInfoElement(
        imagesInput,
        "business-file-info"
    );

    function createPreviewContainer(input, className) {
        const container = document.createElement("div");

        container.className = className;
        container.setAttribute("aria-live", "polite");

        input?.closest(".business-image-field")?.appendChild(container);

        return container;
    }

    const logoPreview = createPreviewContainer(
        logoInput,
        "business-image-preview logo-image-preview"
    );

    const imagesPreview = createPreviewContainer(
        imagesInput,
        "business-image-preview gallery-image-preview"
    );

    let logoPreviewUrl = null;
    let imagePreviewUrls = [];

    function revokePreviewUrls(urls) {
        urls.forEach(url => URL.revokeObjectURL(url));
    }

    function createPreviewCard(
        file,
        url,
        index,
        onRemove,
        isLogo = false
    ) {
        const card = document.createElement("div");

        card.className = "business-preview-card";

        const image = document.createElement("img");

        image.src = url;

        image.alt = isLogo
            ? `پیش‌نمایش لوگو: ${file.name}`
            : `پیش‌نمایش تصویر ${index + 1}: ${file.name}`;

        image.loading = "lazy";

        card.appendChild(image);

        const details = document.createElement("div");

        details.className = "business-preview-details";

        const fileName = document.createElement("span");

        fileName.className = "business-preview-name";
        fileName.textContent = file.name;
        fileName.title = file.name;

        details.appendChild(fileName);

        const fileSize = document.createElement("small");

        fileSize.textContent =
            `${(file.size / 1024 / 1024).toFixed(2)} مگابایت`;

        details.appendChild(fileSize);

        card.appendChild(details);

        const removeButton = document.createElement("button");

        removeButton.type = "button";
        removeButton.className = "business-preview-remove";

        removeButton.setAttribute(
            "aria-label",
            `حذف ${isLogo ? "لوگو" : "تصویر"} ${file.name}`
        );

        removeButton.innerHTML =
            '<i class="bi bi-x-lg" aria-hidden="true"></i>';

        removeButton.addEventListener("click", onRemove);

        card.appendChild(removeButton);

        return card;
    }

    function renderLogoPreview() {
        if (logoPreviewUrl) {
            URL.revokeObjectURL(logoPreviewUrl);
            logoPreviewUrl = null;
        }

        logoPreview.replaceChildren();

        if (!selectedLogo) return;

        logoPreviewUrl = URL.createObjectURL(selectedLogo);

        const title = createElement(
            "div",
            "business-preview-heading",
            "پیش‌نمایش لوگو"
        );

        logoPreview.appendChild(title);

        logoPreview.appendChild(
            createPreviewCard(
                selectedLogo,
                logoPreviewUrl,
                0,
                () => {
                    selectedLogo = null;
                    logoInput.value = "";

                    renderLogoPreview();

                    renderFileInfo(
                        logoInfo,
                        [],
                        "هنوز لوگویی انتخاب نشده است."
                    );
                },
                true
            )
        );
    }

    function renderImagesPreview() {
        revokePreviewUrls(imagePreviewUrls);

        imagePreviewUrls = [];

        imagesPreview.replaceChildren();

        if (!selectedImages.length) return;

        const title = createElement(
            "div",
            "business-preview-heading",
            `پیش‌نمایش تصاویر (${selectedImages.length} از ${CONFIG.maxImages})`
        );

        imagesPreview.appendChild(title);

        const grid = createElement(
            "div",
            "business-preview-grid"
        );

        selectedImages.forEach((file, index) => {
            const url = URL.createObjectURL(file);

            imagePreviewUrls.push(url);

            grid.appendChild(
                createPreviewCard(
                    file,
                    url,
                    index,
                    () => {
                        selectedImages.splice(index, 1);

                        syncImagesInput();

                        renderFileInfo(
                            imagesInfo,
                            selectedImages,
                            "هنوز تصویری انتخاب نشده است."
                        );

                        renderImagesPreview();
                    }
                )
            );
        });

        imagesPreview.appendChild(grid);
    }

    function syncImagesInput() {
        const transfer = new DataTransfer();

        selectedImages.forEach(file => {
            transfer.items.add(file);
        });

        imagesInput.files = transfer.files;
    }

    function renderFileInfo(container, files, emptyMessage) {
        if (!container) return;

        container.replaceChildren();

        if (!files.length) {
            container.textContent = emptyMessage;

            container.style.color = "#929dad";
            container.style.fontSize = "11px";
            container.style.marginTop = "8px";

            return;
        }

        const list = document.createElement("ul");

        list.style.paddingRight = "18px";
        list.style.margin = "8px 0 0";
        list.style.fontSize = "11px";
        list.style.lineHeight = "2";

        files.forEach(file => {
            const item = document.createElement("li");

            item.textContent =
                `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} مگابایت)`;

            list.appendChild(item);
        });

        container.appendChild(list);
    }

    function validateImage(file, maxSize) {
        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {
            return "فرمت فایل باید JPG، PNG یا WebP باشد.";
        }

        if (file.size > maxSize) {
            return "حجم هر تصویر نباید بیشتر از ۵ مگابایت باشد.";
        }

        return "";
    }

    logoInput?.addEventListener("change", () => {
        selectedLogo = logoInput.files?.[0] || null;

        if (selectedLogo) {
            const error = validateImage(
                selectedLogo,
                CONFIG.maxLogoSize
            );

            if (error) {
                selectedLogo = null;
                logoInput.value = "";

                renderFileInfo(
                    logoInfo,
                    [],
                    error
                );

                showFeedback(error);

                return;
            }
        }

        renderFileInfo(
            logoInfo,
            selectedLogo ? [selectedLogo] : [],
            "هنوز لوگویی انتخاب نشده است."
        );

        renderLogoPreview();

        clearFeedback();
    });

    imagesInput?.addEventListener("change", () => {
        const incomingFiles = Array.from(
            imagesInput.files || []
        );

        const validFiles = [];

        let errorMessage = "";

        incomingFiles.forEach(file => {
            if (validFiles.length >= CONFIG.maxImages) {
                errorMessage = "حداکثر می‌توانی ۵ تصویر انتخاب کنی.";
                return;
            }

            const error = validateImage(
                file,
                CONFIG.maxImageSize
            );

            if (error) {
                errorMessage = error;
                return;
            }

            validFiles.push(file);
        });

        selectedImages = validFiles;

        syncImagesInput();

        renderFileInfo(
            imagesInfo,
            selectedImages,
            "هنوز تصویری انتخاب نشده است."
        );

        renderImagesPreview();

        if (errorMessage) {
            showFeedback(errorMessage);
        } else {
            clearFeedback();
        }
    });

    // =========================================
    // اعتبارسنجی اطلاعات تماس
    // =========================================

    function validatePhoneNumber(value) {
        const normalized = normalizeDigits(value)
            .replace(/[\s-]/g, "");

        return /^09\d{9}$/.test(normalized);
    }

    function validateWebsite(value) {
        if (!value.trim()) return true;

        try {
            const url = new URL(value.trim());

            return [
                "http:",
                "https:"
            ].includes(url.protocol);

        } catch (error) {
            return false;
        }
    }

    // =========================================
    // اعتبارسنجی فرم
    // =========================================

    function validateForm() {
        let firstInvalidField = null;

        const requiredFields = Array.from(
            form.querySelectorAll("[required]")
        );

        requiredFields.forEach(field => {
            let valid = field.checkValidity();

            if (field.id === "businessMobile") {
                valid = validatePhoneNumber(field.value);
            }

            if (field.type === "radio") {
                valid = Boolean(
                    form.querySelector(
                        `input[name="${field.name}"]:checked`
                    )
                );
            }

            setFieldError(field, !valid);

            if (!valid && !firstInvalidField) {
                firstInvalidField = field;
            }
        });

        const mobileInput = document.getElementById(
            "businessMobile"
        );

        if (
            mobileInput &&
            !validatePhoneNumber(mobileInput.value)
        ) {
            setFieldError(mobileInput, true);

            firstInvalidField ||= mobileInput;

            showFeedback(
                "شماره موبایل را به‌صورت صحیح و با ۱۱ رقم وارد کن."
            );
        }

        const websiteInput = document.getElementById(
            "businessWebsite"
        );

        if (
            websiteInput &&
            !validateWebsite(websiteInput.value)
        ) {
            setFieldError(websiteInput, true);

            firstInvalidField ||= websiteInput;

            showFeedback(
                "آدرس وب‌سایت معتبر نیست. آدرس را با https:// یا http:// وارد کن."
            );
        }

        const description = document.getElementById(
            "businessDescription"
        );

        if (
            description &&
            description.value.trim().length < 30
        ) {
            setFieldError(description, true);

            firstInvalidField ||= description;

            showFeedback(
                "توضیحات کامل کسب‌وکار باید حداقل ۳۰ کاراکتر باشد."
            );
        }

        // بررسی استان و شهر

        if (!selectedProvince || !selectedCity) {
            if (!selectedProvince) {
                setFieldError(provinceSelect, true);

                firstInvalidField ||= provinceSelect;
            }

            if (!selectedCity) {
                setFieldError(citySelect, true);

                firstInvalidField ||= citySelect;
            }
        }

        // بررسی ساعات کاری

        const workingHoursValidation = validateWorkingHours();

        if (!workingHoursValidation.valid) {
            firstInvalidField ||= workingHoursValidation.field;

            showFeedback(
                "لطفاً ساعات کاری را بررسی کن. اطلاعات واردشده کامل یا معتبر نیست."
            );
        }

        // انتقال به اولین فیلد نامعتبر

        if (firstInvalidField) {
            if (firstInvalidField.type === "radio") {
                firstInvalidField
                    .closest(".business-mode-group")
                    ?.scrollIntoView({
                        behavior: "smooth",
                        block: "center"
                    });

            } else {
                firstInvalidField.focus({
                    preventScroll: true
                });

                firstInvalidField.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }

            return false;
        }

        return true;
    }

    // =========================================
    // ساخت اطلاعات قابل ذخیره
    // =========================================

    function getSelectedText(select) {
        return select
            ?.selectedOptions?.[0]
            ?.textContent?.trim() || "";
    }

    function buildBusinessData() {
        const formData = new FormData(form);

        const categoryId = categorySelect.value;
        const subcategoryId = subcategorySelect.value;

        const subcategory = (
            mockData.categories[categoryId] || []
        ).find(item => item.id === subcategoryId);

        const workingHours = getWorkingHoursData();

        return {
            id: `MJ-BIZ-${Date.now()}`,

            businessName: String(
                formData.get("business_name") || ""
            ).trim(),

            categoryId,

            categoryName: getSelectedText(categorySelect),

            subcategoryId,

            subcategoryName: subcategory?.name || "",

            shortDescription: String(
                formData.get("short_description") || ""
            ).trim(),

            description: String(
                formData.get("description") || ""
            ).trim(),

            mobile: normalizeDigits(
                String(formData.get("mobile") || "").trim()
            ),

            phone: normalizeDigits(
                String(formData.get("phone") || "").trim()
            ),

            website: String(
                formData.get("website") || ""
            ).trim(),

            instagram: String(
                formData.get("instagram") || ""
            ).trim(),

            telegram: String(
                formData.get("telegram") || ""
            ).trim(),

            businessMode: formData.get("business_mode"),

            provinceId: selectedProvince?.id || "",
            provinceName: selectedProvince?.name || "",

            cityId: selectedCity?.id || "",
            cityName: selectedCity?.name || "",

            neighborhood: String(
                formData.get("neighborhood") || ""
            ).trim(),

            address: String(
                formData.get("address") || ""
            ).trim(),

            // اطلاعات ساختاریافته ساعات کاری

            workingHours,

            logoFileName: selectedLogo?.name || "",

            imageFileNames: selectedImages.map(
                file => file.name
            ),

            status: "pending_review",

            statusLabel: "در انتظار بررسی",

            createdAt: new Date().toISOString()
        };
    }

    // =========================================
    // ذخیره کسب‌وکار
    // =========================================

    async function saveBusiness(data) {
        if (!CONFIG.useMockSubmit) {
            throw new Error(
                "اتصال به سرویس ثبت کسب‌وکار هنوز پیاده‌سازی نشده است."
            );
        }

        await delay(900);

        const businesses = readJSON(
            CONFIG.storageKeys.businesses,
            []
        );

        if (!Array.isArray(businesses)) {
            throw new Error(
                "اطلاعات آزمایشی قبلی قابل خواندن نیست. حافظه آزمایشی را بررسی کن."
            );
        }

        businesses.unshift(data);

        try {
            localStorage.setItem(
                CONFIG.storageKeys.businesses,
                JSON.stringify(businesses)
            );

        } catch (error) {
            throw new Error(
                "ذخیره اطلاعات در مرورگر ممکن نشد. فضای ذخیره‌سازی را بررسی کن."
            );
        }

        return data;
    }

    // =========================================
    // وضعیت دکمه ثبت
    // =========================================

    function setSubmittingState(isLoading) {
        if (!submitButton) return;

        submitButton.disabled = isLoading;

        if (submitText) {
            submitText.hidden = isLoading;
        }

        if (submitLoading) {
            submitLoading.hidden = !isLoading;
        }

        const arrowIcon = submitButton.querySelector(
            ".bi-arrow-left"
        );

        if (arrowIcon) {
            arrowIcon.hidden = isLoading;
        }
    }

    // =========================================
    // ارسال فرم
    // =========================================

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (isSubmitting) return;

        if (!renderAccessState()) {
            showFeedback(
                "شرایط دسترسی برای ثبت کسب‌وکار برقرار نیست."
            );

            return;
        }

        clearFeedback();

        if (!validateForm()) {
            if (!feedback?.classList.contains("show")) {
                showFeedback(
                    "لطفاً فیلدهای مشخص‌شده را بررسی و تکمیل کن."
                );
            }

            return;
        }

        isSubmitting = true;

        setSubmittingState(true);

        try {
            const businessData = buildBusinessData();

            const savedBusiness = await saveBusiness(
                businessData
            );

            showFeedback(
                `اطلاعات کسب‌وکار با موفقیت ثبت آزمایشی شد. کد پیگیری: ${savedBusiness.id} . وضعیت: در انتظار بررسی.`,
                "success"
            );

            // بازنشانی فرم

            form.reset();

            selectedLogo = null;
            selectedImages = [];

            selectedProvince = null;
            selectedCity = null;

            subcategorySelect.disabled = true;

            fillSelect(
                subcategorySelect,
                [],
                "ابتدا دسته‌بندی اصلی را انتخاب کن"
            );

            citySelect.disabled = true;

            fillSelect(
                citySelect,
                [],
                "ابتدا استان را انتخاب کن"
            );

            // بازنشانی ساعات کاری

            resetWorkingHours();

            // بازنشانی تصاویر

            syncImagesInput();

            renderFileInfo(
                logoInfo,
                [],
                "هنوز لوگویی انتخاب نشده است."
            );

            renderFileInfo(
                imagesInfo,
                [],
                "هنوز تصویری انتخاب نشده است."
            );

            renderLogoPreview();
            renderImagesPreview();

            updateAddressRequirement();

            // پاک کردن خطاهای فرم

            form.querySelectorAll(".is-invalid").forEach(field => {
                setFieldError(field, false);
            });

            if (submitButton) {
                submitButton.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }

        } catch (error) {
            console.error(
                "ثبت آزمایشی کسب‌وکار با خطا مواجه شد:",
                error
            );

            showFeedback(
                error.message ||
                "ثبت اطلاعات با مشکل مواجه شد. دوباره تلاش کن."
            );

        } finally {
            isSubmitting = false;

            setSubmittingState(false);
        }
    });

    // =========================================
    // راه‌اندازی اولیه
    // =========================================

    fillSelect(
        subcategorySelect,
        [],
        "ابتدا دسته‌بندی اصلی را انتخاب کن"
    );

    subcategorySelect.disabled = true;

    fillSelect(
        citySelect,
        [],
        "ابتدا استان را انتخاب کن"
    );

    citySelect.disabled = true;

    renderFileInfo(
        logoInfo,
        [],
        "هنوز لوگویی انتخاب نشده است."
    );

    renderFileInfo(
        imagesInfo,
        [],
        "هنوز تصویری انتخاب نشده است."
    );

    renderLogoPreview();
    renderImagesPreview();

    // آماده‌سازی اولیه ساعات کاری

    workingHoursMode = "fixed";

    setWorkingHoursMode("fixed");

    variableDayRows.forEach((day, dayId) => {
        updateVariableDayState(dayId);
    });

    loadProvinces();

    renderAccessState();
});

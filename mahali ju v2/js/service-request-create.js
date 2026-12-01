
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // Configuration
    // =====================================

    const CONFIG = {
        useMockLocations: true,
        useMockSubmit: true,
        provinceEndpoint: "/api/locations/provinces",
        cityEndpoint: "/api/locations/cities",
        neighborhoodEndpoint: "/api/locations/neighborhoods",
        submitEndpoint: "/api/service-requests",
        maxImages: 5,
        maxImageSize: 5 * 1024 * 1024
    };

    // داده‌های زیر صرفاً برای تست رابط کاربری هستند.
    // این اطلاعات فهرست کامل استان‌ها و شهرهای ایران نیستند.
    const mockLocations = {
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
        },

        neighborhoods: {
            c1: [
                { id: "n1", name: "مرکز شهر" },
                { id: "n2", name: "شهرک کارمندان" },
                { id: "n3", name: "گلشهر" }
            ],
            c4: [
                { id: "n4", name: "ونک" },
                { id: "n5", name: "صادقیه" },
                { id: "n6", name: "پونک" }
            ]
        }
    };


    // =====================================
    // DOM Elements
    // =====================================

    const form = document.getElementById("serviceRequestForm");

    const categorySelect = document.getElementById("category");
    const subcategorySelect = document.getElementById("subcategory");

    const titleInput = document.getElementById("requestTitle");
    const descriptionInput = document.getElementById("requestDescription");

    const titleCounter = document.getElementById("titleCounter");
    const descriptionCounter = document.getElementById("descriptionCounter");

    const provinceSelect = document.getElementById("province");
    const citySelect = document.getElementById("city");
    const neighborhoodSelect = document.getElementById("neighborhood");

    const provinceStatus = document.getElementById("provinceStatus");
    const cityStatus = document.getElementById("cityStatus");
    const neighborhoodStatus = document.getElementById("neighborhoodStatus");

    const locationRequiredHint = document.getElementById("locationRequiredHint");

    const imageInput = document.getElementById("requestImages");
    const imagePreviewList = document.getElementById("imagePreviewList");
    const imageUploadBox = document.getElementById("imageUploadBox");
    const imageError = document.getElementById("imageError");

    const budgetInput = document.getElementById("budget");

    const submitButton = document.getElementById("submitRequest");
    const submitText = submitButton.querySelector(".submit-text");
    const submitLoading = submitButton.querySelector(".submit-loading");

    const formFeedback = document.getElementById("formFeedback");

    const locationFields = document.getElementById("locationFields");
    const loginAlert = document.getElementById("loginAlert");
    const loginLink = document.getElementById("loginLink");
    const verificationAlert = document.getElementById("requestVerificationAlert");
    const VERIFICATION_STORAGE_KEY = "mahaliJuVerificationStatus";
    const AUTH_STORAGE_KEY = "mahaliJuDemoAuthenticated";


    // =====================================
    // State
    // =====================================

    let selectedImages = [];
    let isSubmitting = false;

    let currentProvinces = [];
    let currentCities = [];
    let currentNeighborhoods = [];

    let selectedProvince = null;
    let selectedCity = null;
    let selectedNeighborhood = null;


    // =====================================
    // Authentication Demo
    // =====================================

    function isAuthenticated() {
        try {
            return localStorage.getItem(AUTH_STORAGE_KEY) === "true";
        } catch (error) {
            console.warn("خواندن وضعیت ورود آزمایشی ممکن نشد:", error);
            return false;
        }
    }

    function getVerificationState() {
        try {
            const savedState = localStorage.getItem(VERIFICATION_STORAGE_KEY);
            if (!savedState) return { status: "unverified", trackingCode: "" };

            const parsedState = JSON.parse(savedState);
            const allowedStatuses = [
                "unverified",
                "auto_checking",
                "manual_review",
                "verified",
                "needs_correction",
                "rejected"
            ];

            if (!parsedState || !allowedStatuses.includes(parsedState.status)) {
                return { status: "unverified", trackingCode: "" };
            }

            // وضعیت بررسی خودکار موقتی است و پس از بارگذاری مجدد، تأییدشده محسوب نمی‌شود.
            if (parsedState.status === "auto_checking") {
                return { status: "unverified", trackingCode: "" };
            }

            return {
                status: parsedState.status,
                trackingCode: typeof parsedState.trackingCode === "string"
                    ? parsedState.trackingCode
                    : ""
            };
        } catch (error) {
            console.warn("خواندن وضعیت احراز هویت ممکن نشد:", error);
            return { status: "unverified", trackingCode: "" };
        }
    }

    const verificationMessages = {
        unverified: "برای ثبت درخواست خدمات، ابتدا باید احراز هویت خود را از پنل کاربری تکمیل کنی.",
        auto_checking: "اطلاعات هویتی شما در حال بررسی اولیه است. پس از پایان بررسی امکان ثبت درخواست فعال می‌شود.",
        manual_review: "درخواست احراز هویت شما در انتظار بررسی نهایی مدیر است. پس از تأیید می‌توانی درخواست خدمات ثبت کنی.",
        needs_correction: "اطلاعات احراز هویت شما نیازمند اصلاح است. لطفاً وارد پنل کاربری شو و اطلاعات را اصلاح کن.",
        rejected: "درخواست احراز هویت شما تأیید نشده است. برای مشاهده وضعیت و راهنمایی بیشتر به پنل کاربری مراجعه کن."
    };

    function setupAuthentication() {
        if (isAuthenticated()) return;

        loginAlert.hidden = false;

        const returnUrl = encodeURIComponent(
            window.location.pathname + window.location.search
        );

        loginLink.href = `auth.html?return=${returnUrl}`;

        form.querySelectorAll("input, select, textarea, button").forEach(element => {
            element.disabled = true;
        });
    }

    function setupVerificationAccess() {
        const { status } = getVerificationState();
        const isVerified = status === "verified";

        if (verificationAlert) {
            verificationAlert.hidden = isVerified || !isAuthenticated();

            if (!isVerified && isAuthenticated()) {
                const message = verificationMessages[status] || verificationMessages.unverified;
                const messageElement = verificationAlert.querySelector("[data-verification-message]");
                if (messageElement) messageElement.textContent = message;
            }
        }

        if (submitButton) {
            submitButton.disabled = !isVerified || !isAuthenticated();
            submitButton.setAttribute("aria-disabled", String(submitButton.disabled));
        }

        return isVerified;
    }

    setupAuthentication();
    setupVerificationAccess();


    // =====================================
    // General Helpers
    // =====================================

    function showFeedback(message, type = "error") {
        formFeedback.textContent = message;
        formFeedback.className = `form-feedback show ${type}`;
    }

    function hideFeedback() {
        formFeedback.textContent = "";
        formFeedback.className = "form-feedback";
    }

    function setFieldStatus(element, message = "", type = "") {
        element.textContent = message;
        element.className = `field-status ${type}`.trim();
    }

    function setSelectLoading(select, message) {
        select.innerHTML = "";

        const option = document.createElement("option");
        option.value = "";
        option.textContent = message;

        select.appendChild(option);
        select.disabled = true;
    }

    function fillSelect(select, items, placeholder) {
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

    async function delay(ms = 300) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }


    // =====================================
    // Category / Subcategory
    // =====================================

    const subcategories = {
        home: [
            { value: "plumbing", label: "لوله‌کشی و تأسیسات" },
            { value: "electricity", label: "برق‌کاری" },
            { value: "painting", label: "نقاشی ساختمان" },
            { value: "cleaning", label: "نظافت منزل" },
            { value: "cooling", label: "تعمیر کولر و سیستم سرمایشی" }
        ],

        auto: [
            { value: "mechanic", label: "مکانیکی خودرو" },
            { value: "car-electricity", label: "برق خودرو" },
            { value: "car-wash", label: "کارواش و نظافت خودرو" },
            { value: "bodywork", label: "صافکاری و نقاشی" }
        ],

        digital: [
            { value: "computer-repair", label: "تعمیر کامپیوتر و لپ‌تاپ" },
            { value: "website", label: "طراحی سایت" },
            { value: "network", label: "خدمات شبکه" },
            { value: "software", label: "نصب و پشتیبانی نرم‌افزار" }
        ],

        education: [
            { value: "language", label: "آموزش زبان" },
            { value: "school", label: "تدریس دروس مدرسه" },
            { value: "music", label: "آموزش موسیقی" },
            { value: "programming", label: "آموزش برنامه‌نویسی" }
        ],

        beauty: [
            { value: "hair", label: "آرایش و پیرایش" },
            { value: "makeup", label: "میکاپ" },
            { value: "skin", label: "خدمات پوست" }
        ],

        other: [
            { value: "other-service", label: "سایر خدمات" }
        ]
    };

    categorySelect.addEventListener("change", () => {

        const category = categorySelect.value;
        const items = subcategories[category] || [];

        subcategorySelect.innerHTML = '<option value="">انتخاب زیر دسته</option>';

        items.forEach(item => {
            const option = document.createElement("option");

            option.value = item.value;
            option.textContent = item.label;

            subcategorySelect.appendChild(option);
        });

        subcategorySelect.disabled = items.length === 0;

        categorySelect.classList.remove("is-invalid");
        subcategorySelect.classList.remove("is-invalid");
    });


    // =====================================
    // Location API
    // =====================================

    async function requestLocationData(url, mockData) {

        if (CONFIG.useMockLocations) {
            await delay(300);
            return mockData;
        }

        const response = await fetch(url, {
            method: "GET",
            headers: {
                "Accept": "application/json"
            }
        });

        if (!response.ok) {
            throw new Error("دریافت اطلاعات جغرافیایی با خطا مواجه شد.");
        }

        const result = await response.json();

        // قرارداد مورد انتظار API:
        // { success: true, data: [...] }

        if (!result.success || !Array.isArray(result.data)) {
            throw new Error("ساختار اطلاعات دریافتی معتبر نیست.");
        }

        return result.data;
    }


    // دریافت استان‌ها
    async function getProvinces() {

        setSelectLoading(provinceSelect, "در حال دریافت استان‌ها...");
        setFieldStatus(provinceStatus, "در حال دریافت اطلاعات...");

        try {

            const data = await requestLocationData(
                CONFIG.provinceEndpoint,
                mockLocations.provinces
            );

            currentProvinces = data;

            fillSelect(
                provinceSelect,
                data,
                "انتخاب استان"
            );

            setFieldStatus(
                provinceStatus,
                CONFIG.useMockLocations
                    ? "داده‌های نمایش‌داده‌شده آزمایشی هستند."
                    : "استان‌ها دریافت شدند.",
                CONFIG.useMockLocations ? "" : "success"
            );

        } catch (error) {

            setSelectLoading(provinceSelect, "خطا در دریافت استان‌ها");
            setFieldStatus(provinceStatus, error.message, "error");
        }
    }


    // دریافت شهرهای یک استان
    async function getCities(provinceId) {

        currentCities = [];
        currentNeighborhoods = [];

        selectedCity = null;
        selectedNeighborhood = null;

        fillSelect(citySelect, [], "در حال دریافت شهرها...");
        fillSelect(neighborhoodSelect, [], "ابتدا شهر را انتخاب کن");

        setFieldStatus(cityStatus, "در حال دریافت شهرها...");

        const mockData = mockLocations.cities[provinceId] || [];

        const url = `${CONFIG.cityEndpoint}?province_id=${encodeURIComponent(provinceId)}`;

        try {

            const data = await requestLocationData(url, mockData);

            currentCities = data;

            fillSelect(
                citySelect,
                data,
                data.length ? "انتخاب شهر" : "شهری یافت نشد"
            );

            setFieldStatus(
                cityStatus,
                CONFIG.useMockLocations
                    ? "اطلاعات شهرها آزمایشی هستند."
                    : "شهرها دریافت شدند.",
                CONFIG.useMockLocations ? "" : "success"
            );

        } catch (error) {

            setSelectLoading(citySelect, "خطا در دریافت شهرها");
            setFieldStatus(cityStatus, error.message, "error");
        }
    }


    // دریافت محله‌های یک شهر
    async function getNeighborhoods(cityId) {

        currentNeighborhoods = [];
        selectedNeighborhood = null;

        fillSelect(neighborhoodSelect, [], "در حال دریافت محله‌ها...");
        setFieldStatus(neighborhoodStatus, "در حال دریافت محله‌ها...");

        const mockData = mockLocations.neighborhoods[cityId] || [];

        const url = `${CONFIG.neighborhoodEndpoint}?city_id=${encodeURIComponent(cityId)}`;

        try {

            const data = await requestLocationData(url, mockData);

            currentNeighborhoods = data;

            fillSelect(
                neighborhoodSelect,
                data,
                data.length ? "انتخاب محله یا محدوده" : "محله‌ای ثبت نشده است"
            );

            setFieldStatus(
                neighborhoodStatus,
                CONFIG.useMockLocations
                    ? "اطلاعات محله‌ها آزمایشی هستند."
                    : "محله‌ها دریافت شدند.",
                CONFIG.useMockLocations ? "" : "success"
            );

        } catch (error) {

            setSelectLoading(neighborhoodSelect, "خطا در دریافت محله‌ها");
            setFieldStatus(neighborhoodStatus, error.message, "error");
        }
    }


    // بارگذاری اولیه استان‌ها
    getProvinces();


    // انتخاب استان
    provinceSelect.addEventListener("change", async () => {

        selectedProvince = currentProvinces.find(
            item => item.id === provinceSelect.value
        ) || null;

        provinceSelect.classList.remove("is-invalid");

        if (!selectedProvince) {
            setSelectLoading(citySelect, "ابتدا استان را انتخاب کن");
            setSelectLoading(neighborhoodSelect, "ابتدا شهر را انتخاب کن");
            return;
        }

        selectedCity = null;
        selectedNeighborhood = null;

        await getCities(selectedProvince.id);
    });


    // انتخاب شهر
    citySelect.addEventListener("change", async () => {

        selectedCity = currentCities.find(
            item => item.id === citySelect.value
        ) || null;

        citySelect.classList.remove("is-invalid");

        if (!selectedCity) {
            setSelectLoading(neighborhoodSelect, "ابتدا شهر را انتخاب کن");
            return;
        }

        await getNeighborhoods(selectedCity.id);
    });


    // انتخاب محله
    neighborhoodSelect.addEventListener("change", () => {

        selectedNeighborhood = currentNeighborhoods.find(
            item => item.id === neighborhoodSelect.value
        ) || null;

        neighborhoodSelect.classList.remove("is-invalid");
    });


    // =====================================
    // Service Mode
    // =====================================

    function getServiceMode() {
        return form.querySelector(
            'input[name="serviceMode"]:checked'
        )?.value || "in-person";
    }

    function updateLocationRequirement() {

        const mode = getServiceMode();

        const locationIsRequired = mode !== "remote";

        provinceSelect.required = locationIsRequired;
        citySelect.required = locationIsRequired;

        const requiredLabels = document.querySelectorAll(".location-required");

        requiredLabels.forEach(label => {
            label.hidden = !locationIsRequired;
        });

        locationRequiredHint.textContent = locationIsRequired
            ? "برای خدمات حضوری الزامی است."
            : "برای خدمات غیرحضوری اختیاری است.";

        locationFields.classList.toggle(
            "location-optional",
            !locationIsRequired
        );

        if (!locationIsRequired) {
            provinceSelect.classList.remove("is-invalid");
            citySelect.classList.remove("is-invalid");
        }
    }

    form.querySelectorAll('input[name="serviceMode"]').forEach(input => {
        input.addEventListener("change", updateLocationRequirement);
    });

    updateLocationRequirement();


    // =====================================
    // Character Counters
    // =====================================

    function updateCounter(input, counter, max) {
        counter.textContent = `${input.value.length.toLocaleString("fa-IR")} / ${max.toLocaleString("fa-IR")}`;
    }

    titleInput.addEventListener("input", () => {
        updateCounter(titleInput, titleCounter, 100);
        titleInput.classList.remove("is-invalid");
    });

    descriptionInput.addEventListener("input", () => {
        updateCounter(descriptionInput, descriptionCounter, 2000);
        descriptionInput.classList.remove("is-invalid");
    });


    // =====================================
    // Image Management
    // =====================================

    function showImageError(message = "") {
        imageError.textContent = message;
    }

    function renderImages() {

        imagePreviewList.innerHTML = "";

        selectedImages.forEach((file, index) => {

            const previewUrl = URL.createObjectURL(file);

            const wrapper = document.createElement("div");
            wrapper.className = "image-preview-item";

            const image = document.createElement("img");
            image.src = previewUrl;
            image.alt = `تصویر انتخاب‌شده ${index + 1}`;

            image.addEventListener("load", () => {
                URL.revokeObjectURL(previewUrl);
            });

            const removeButton = document.createElement("button");
            removeButton.type = "button";
            removeButton.className = "remove-image-btn";
            removeButton.innerHTML = '<i class="bi bi-x"></i>';
            removeButton.setAttribute("aria-label", "حذف تصویر");

            removeButton.addEventListener("click", () => {
                selectedImages.splice(index, 1);
                renderImages();
                imageInput.value = "";
            });

            wrapper.appendChild(image);
            wrapper.appendChild(removeButton);

            imagePreviewList.appendChild(wrapper);
        });

        imageUploadBox.hidden = selectedImages.length >= CONFIG.maxImages;
    }


    function handleImageFiles(files) {

        showImageError("");

        const incomingFiles = Array.from(files);

        for (const file of incomingFiles) {

            if (!file.type.startsWith("image/")) {
                showImageError("فقط فایل تصویری قابل انتخاب است.");
                continue;
            }

            if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
                showImageError("فرمت تصویر باید JPG، PNG یا WEBP باشد.");
                continue;
            }

            if (file.size > CONFIG.maxImageSize) {
                showImageError("حجم هر تصویر نباید بیشتر از ۵ مگابایت باشد.");
                continue;
            }

            if (selectedImages.length >= CONFIG.maxImages) {
                showImageError("حداکثر می‌تونی ۵ تصویر انتخاب کنی.");
                break;
            }

            selectedImages.push(file);
        }

        renderImages();
    }


    imageInput.addEventListener("change", () => {
        handleImageFiles(imageInput.files);
        imageInput.value = "";
    });


    // Drag and Drop
    imageUploadBox.addEventListener("dragover", event => {
        event.preventDefault();
        imageUploadBox.classList.add("drag-over");
    });

    imageUploadBox.addEventListener("dragleave", () => {
        imageUploadBox.classList.remove("drag-over");
    });

    imageUploadBox.addEventListener("drop", event => {
        event.preventDefault();
        imageUploadBox.classList.remove("drag-over");

        if (event.dataTransfer?.files) {
            handleImageFiles(event.dataTransfer.files);
        }
    });


    // =====================================
    // Budget Formatter
    // =====================================

    budgetInput.addEventListener("input", () => {

        let value = budgetInput.value.replace(/[^\d]/g, "");

        if (value) {
            budgetInput.value = Number(value).toLocaleString("en-US");
        } else {
            budgetInput.value = "";
        }
    });


    function getBudgetValue() {

        const value = budgetInput.value.replace(/[^\d]/g, "");

        if (!value) return null;

        const number = Number(value);

        return Number.isSafeInteger(number) && number >= 0
            ? number
            : null;
    }


    // =====================================
    // Validation
    // =====================================

    function validateForm() {

        let isValid = true;

        form.querySelectorAll(".is-invalid").forEach(element => {
            element.classList.remove("is-invalid");
        });

        hideFeedback();

        function invalidate(element) {
            element.classList.add("is-invalid");
            isValid = false;
        }

        if (!categorySelect.value) {
            invalidate(categorySelect);
        }

        if (!subcategorySelect.value) {
            invalidate(subcategorySelect);
        }

        if (titleInput.value.trim().length < 5) {
            invalidate(titleInput);
        }

        if (descriptionInput.value.trim().length < 20) {
            invalidate(descriptionInput);
        }

        const mode = getServiceMode();

        if (mode !== "remote") {

            if (!provinceSelect.value || !selectedProvince) {
                invalidate(provinceSelect);
            }

            if (!citySelect.value || !selectedCity) {
                invalidate(citySelect);
            }
        }

        const budget = getBudgetValue();

        if (budgetInput.value.trim() && budget === null) {
            invalidate(budgetInput);
        }

        if (!isValid) {
            showFeedback(
                "لطفاً فیلدهای ضروری و اطلاعات مشخص‌شده را بررسی کن."
            );

            const firstInvalid = form.querySelector(".is-invalid");

            if (firstInvalid) {
                firstInvalid.focus();
                firstInvalid.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }
        }

        return isValid;
    }


    // =====================================
    // Build Request Data
    // =====================================

    function getSelectedName(items, id) {
        return items.find(item => item.id === id)?.name || null;
    }

    function buildRequestData() {

        const mode = getServiceMode();

        return {
            category: categorySelect.value,
            subcategory: subcategorySelect.value,

            title: titleInput.value.trim(),
            description: descriptionInput.value.trim(),

            service_mode: mode,

            location: {
                country: "IR",
                province_id: selectedProvince?.id || null,
                province_name: selectedProvince?.name || null,

                city_id: selectedCity?.id || null,
                city_name: selectedCity?.name || null,

                neighborhood_id: selectedNeighborhood?.id || null,
                neighborhood_name: selectedNeighborhood?.name || null,

                address: document.getElementById("address").value.trim() || null
            },

            budget: getBudgetValue(),

            images: selectedImages
        };
    }


    // =====================================
    // Submit State
    // =====================================

    function setSubmitting(state) {

        isSubmitting = state;

        submitButton.disabled = state;

        submitText.hidden = state;
        submitLoading.hidden = !state;
    }


    // =====================================
    // Submit Request
    // =====================================

    async function submitRequest(data) {

        if (CONFIG.useMockSubmit) {

            // شبیه‌سازی ثبت درخواست تا زمان آماده‌شدن بک‌اند
            await delay(1200);

            return {
                success: true,
                message: "درخواست شما با موفقیت ثبت آزمایشی شد.",
                data: {
                    id: "DEMO-" + Date.now()
                }
            };
        }

        const formData = new FormData();

        formData.append("category", data.category);
        formData.append("subcategory", data.subcategory);

        formData.append("title", data.title);
        formData.append("description", data.description);

        formData.append("service_mode", data.service_mode);

        formData.append("location", JSON.stringify(data.location));

        if (data.budget !== null) {
            formData.append("budget", data.budget);
        }

        data.images.forEach(image => {
            formData.append("images[]", image);
        });

        const response = await fetch(CONFIG.submitEndpoint, {
            method: "POST",
            body: formData,
            headers: {
                "Accept": "application/json"
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "ثبت درخواست با خطا مواجه شد."
            );
        }

        return result;
    }


    form.addEventListener("submit", async event => {

        event.preventDefault();

        if (isSubmitting) return;

        if (!isAuthenticated()) {
            loginAlert.hidden = false;
            loginAlert.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
            return;
        }

        if (!setupVerificationAccess()) {
            verificationAlert?.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
            return;
        }

        if (!validateForm()) return;

        setSubmitting(true);

        try {

            const requestData = buildRequestData();

            const result = await submitRequest(requestData);

            showFeedback(
                result.message || "درخواست با موفقیت ثبت شد.",
                "success"
            );

            form.reset();

            selectedImages = [];
            selectedProvince = null;
            selectedCity = null;
            selectedNeighborhood = null;

            renderImages();

            updateCounter(titleInput, titleCounter, 100);
            updateCounter(descriptionInput, descriptionCounter, 2000);

            fillSelect(citySelect, [], "ابتدا استان را انتخاب کن");
            fillSelect(neighborhoodSelect, [], "ابتدا شهر را انتخاب کن");
            setFieldStatus(provinceStatus, "");
            setFieldStatus(cityStatus, "");
            setFieldStatus(neighborhoodStatus, "");
            await getProvinces();

            updateLocationRequirement();

            // بعد از اتصال به بک‌اند می‌توان کاربر را به صفحه جزئیات
            // درخواست ثبت‌شده هدایت کرد.
            console.log("Service request result:", result);

        } catch (error) {

            showFeedback(
                error.message || "مشکلی در ثبت درخواست رخ داد.",
                "error"
            );

        } finally {

            setSubmitting(false);
        }
    });

});

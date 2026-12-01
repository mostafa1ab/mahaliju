/**
 * محلی‌جو | صفحه ثبت پیشنهاد قیمت
 * فایل: js/service-offer-create.js
 *
 * نسخه فعلی برای آزمایش رابط کاربری از داده‌های Mock استفاده می‌کند.
 * پس از آماده‌شدن بک‌اند، بخش دریافت درخواست و ثبت پیشنهاد به API متصل می‌شود.
 */

(() => {
    "use strict";

    const CONFIG = {
        useMockRequest: true,
        useMockSubmit: true,
        requestEndpoint: "/api/service-requests",
        submitEndpoint: "/api/service-offers",
        requestOffersStorageKey: "mahaliJuServiceOffers",
        verificationStorageKey: "mahaliJuVerificationStatus",
        authenticationStorageKey: "mahaliJuDemoAuthenticated"
    };

    // داده‌های نمونه هماهنگ با صفحه جزئیات درخواست خدمات
    const mockRequests = [
        {
            id: 101,
            title: "تعمیر نشتی لوله آب آشپزخانه",
            categoryName: "خدمات منزل",
            subcategoryName: "لوله‌کشی و تأسیسات",
            status: "open",
            statusLabel: "در انتظار پیشنهاد",
            dateLabel: "امروز، ساعت ۱۰:۳۰",
            description: "زیر سینک آشپزخانه نشتی آب وجود دارد و به نظر می‌رسد یکی از اتصالات یا شلنگ‌ها دچار مشکل شده است. لطفاً متخصص برای بررسی و اعلام هزینه مراجعه کند. امکان هماهنگی برای بازدید در ساعات عصر وجود دارد.",
            province: "زنجان",
            city: "زنجان",
            area: "امیرکبیر",
            budget: "توافقی"
        },
        {
            id: 102,
            title: "سرویس و تعمیر کولر گازی",
            categoryName: "خدمات منزل",
            subcategoryName: "سرمایش و گرمایش",
            status: "open",
            statusLabel: "در انتظار پیشنهاد",
            dateLabel: "دیروز، ساعت ۱۶:۴۵",
            description: "کولر گازی سرمای کافی ندارد و نیاز به بررسی و سرویس کامل دارد. لطفاً هزینه تقریبی سرویس و زمان مراجعه را اعلام کنید.",
            province: "تهران",
            city: "تهران",
            area: "صادقیه",
            budget: "۱ تا ۲ میلیون تومان"
        },
        {
            id: 103,
            title: "طراحی سایت فروشگاهی",
            categoryName: "خدمات دیجیتال",
            subcategoryName: "طراحی سایت",
            status: "closed",
            statusLabel: "بسته شده",
            dateLabel: "۲ روز پیش",
            description: "برای فروش محصولات نیاز به طراحی یک وب‌سایت فروشگاهی واکنش‌گرا با پنل مدیریت و درگاه پرداخت دارم. لطفاً نمونه‌کار و هزینه پیشنهادی را ارسال کنید.",
            province: "اصفهان",
            city: "اصفهان",
            area: "مرکز شهر",
            budget: "توافقی"
        }
    ];

    const elements = {
        loginAlert: document.getElementById("offerLoginAlert"),
        verificationAlert: document.getElementById("offerVerificationAlert"),
        verificationMessage: document.getElementById("offerVerificationMessage"),

        requestLoading: document.getElementById("offerRequestLoading"),
        requestError: document.getElementById("offerRequestError"),
        requestErrorMessage: document.getElementById("offerRequestErrorMessage"),
        retryRequest: document.getElementById("retryOfferRequest"),
        requestContent: document.getElementById("offerRequestContent"),

        requestStatus: document.getElementById("offerRequestStatus"),
        requestTitle: document.getElementById("offerRequestTitle"),
        requestDescription: document.getElementById("offerRequestDescription"),
        requestCategory: document.getElementById("offerRequestCategory"),
        requestLocation: document.getElementById("offerRequestLocation"),
        requestBudget: document.getElementById("offerRequestBudget"),
        requestDate: document.getElementById("offerRequestDate"),
        requestDetailLink: document.getElementById("offerRequestDetailLink"),

        form: document.getElementById("serviceOfferForm"),
        priceTypeInputs: document.querySelectorAll('input[name="priceType"]'),
        priceField: document.getElementById("offerPriceField"),
        priceInput: document.getElementById("offerPrice"),
        descriptionInput: document.getElementById("offerDescription"),
        descriptionCounter: document.getElementById("offerDescriptionCounter"),
        timeframeSelect: document.getElementById("offerTimeframe"),
        feedback: document.getElementById("offerFormFeedback"),

        submitButton: document.getElementById("submitOfferButton"),
        submitText: document.querySelector("#submitOfferButton .offer-submit-text"),
        submitLoading: document.querySelector("#submitOfferButton .offer-submit-loading")
    };

    let currentRequest = null;
    let isSubmitting = false;

    function getRequestId() {
        const params = new URLSearchParams(window.location.search);
        return params.get("id");
    }

    function setVisible(element, visible) {
        if (!element) return;

        element.hidden = !visible;
        element.classList.toggle("d-none", !visible);
    }

    function showFeedback(message, type = "error") {
        if (!elements.feedback) return;

        elements.feedback.textContent = message;
        elements.feedback.className = `offer-form-feedback show ${type}`;
    }

    function hideFeedback() {
        if (!elements.feedback) return;

        elements.feedback.textContent = "";
        elements.feedback.className = "offer-form-feedback";
    }

    function delay(milliseconds = 400) {
        return new Promise(resolve => {
            window.setTimeout(resolve, milliseconds);
        });
    }

    function isAuthenticated() {
        try {
            return localStorage.getItem(CONFIG.authenticationStorageKey) === "true";
        } catch (error) {
            console.warn("خواندن وضعیت ورود آزمایشی ممکن نشد:", error);
            return false;
        }
    }

    function getVerificationState() {
        try {
            const savedState = localStorage.getItem(CONFIG.verificationStorageKey);

            if (!savedState) {
                return {
                    status: "unverified",
                    trackingCode: ""
                };
            }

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
                return {
                    status: "unverified",
                    trackingCode: ""
                };
            }

            // بررسی خودکار موقت است و تأیید نهایی محسوب نمی‌شود.
            if (parsedState.status === "auto_checking") {
                return {
                    status: "unverified",
                    trackingCode: ""
                };
            }

            return {
                status: parsedState.status,
                trackingCode: typeof parsedState.trackingCode === "string"
                    ? parsedState.trackingCode
                    : ""
            };
        } catch (error) {
            console.warn("خواندن وضعیت احراز هویت ممکن نشد:", error);

            return {
                status: "unverified",
                trackingCode: ""
            };
        }
    }

    const verificationMessages = {
        unverified: "برای ثبت پیشنهاد قیمت، ابتدا باید احراز هویت خود را از پنل کاربری تکمیل کنی.",
        manual_review: "درخواست احراز هویتت در انتظار بررسی نهایی است. پس از تأیید می‌توانی پیشنهاد ثبت کنی.",
        needs_correction: "اطلاعات احراز هویتت نیازمند اصلاح است. لطفاً وارد پنل کاربری شو.",
        rejected: "درخواست احراز هویتت تأیید نشده است. برای مشاهده وضعیت به پنل کاربری مراجعه کن."
    };

    function setupAccess() {
        const authenticated = isAuthenticated();
        const verificationState = getVerificationState();
        const isVerified = verificationState.status === "verified";

        setVisible(elements.loginAlert, !authenticated);
        setVisible(elements.verificationAlert, authenticated && !isVerified);

        if (authenticated && !isVerified && elements.verificationMessage) {
            elements.verificationMessage.textContent =
                verificationMessages[verificationState.status] ||
                verificationMessages.unverified;
        }

        if (elements.form) {
            elements.form.querySelectorAll("input, textarea, select, button").forEach(element => {
                element.disabled = !authenticated || !isVerified;
            });
        }

        if (elements.submitButton) {
            elements.submitButton.disabled = !authenticated || !isVerified;
            elements.submitButton.setAttribute(
                "aria-disabled",
                String(elements.submitButton.disabled)
            );
        }

        return authenticated && isVerified;
    }

    function setRequestLoading(isLoading) {
        setVisible(elements.requestLoading, isLoading);

        if (isLoading) {
            setVisible(elements.requestError, false);
            setVisible(elements.requestContent, false);
        }
    }

    function showRequestError(message) {
        setRequestLoading(false);
        setVisible(elements.requestContent, false);
        setVisible(elements.requestError, true);

        if (elements.requestErrorMessage) {
            elements.requestErrorMessage.textContent = message;
        }
    }

    function renderRequest(request) {
        currentRequest = request;

        elements.requestTitle.textContent = request.title;
        elements.requestDescription.textContent = request.description;
        elements.requestCategory.textContent =
            `${request.categoryName} / ${request.subcategoryName}`;

        elements.requestLocation.textContent = [
            request.province,
            request.city,
            request.area
        ].filter(Boolean).join("، ");

        elements.requestBudget.textContent = request.budget || "توافقی";
        elements.requestDate.textContent = request.dateLabel || "ثبت‌شده";

        elements.requestStatus.textContent = request.statusLabel || "نامشخص";
        elements.requestStatus.classList.toggle("request-closed-badge", request.status === "closed");

        elements.requestDetailLink.href =
            `service-request-detail.html?id=${encodeURIComponent(request.id)}`;

        setRequestLoading(false);
        setVisible(elements.requestContent, true);

        document.title = `ثبت پیشنهاد برای ${request.title} | محلی‌جو`;

        if (request.status === "closed") {
            showFeedback("این درخواست بسته شده و امکان ثبت پیشنهاد جدید برای آن وجود ندارد.", "error");
            elements.form.querySelectorAll("input, textarea, select, button").forEach(element => {
                element.disabled = true;
            });
        }
    }

    async function fetchRequest(requestId) {
        if (CONFIG.useMockRequest) {
            await delay(450);

            return mockRequests.find(request => String(request.id) === requestId) || null;
        }

        const response = await fetch(
            `${CONFIG.requestEndpoint}/${encodeURIComponent(requestId)}`,
            {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                }
            }
        );

        if (!response.ok) {
            throw new Error("دریافت اطلاعات درخواست با خطا مواجه شد.");
        }

        const result = await response.json();

        if (!result.success || !result.data) {
            throw new Error(result.message || "اطلاعات درخواست معتبر نیست.");
        }

        return result.data;
    }

    async function loadRequest() {
        const requestId = getRequestId();

        setRequestLoading(true);

        if (!requestId || !/^\d+$/.test(requestId)) {
            showRequestError("شناسه درخواست معتبر نیست یا در نشانی صفحه وجود ندارد.");
            return;
        }

        try {
            const request = await fetchRequest(requestId);

            if (!request) {
                showRequestError("درخواست موردنظر پیدا نشد یا ممکن است حذف شده باشد.");
                return;
            }

            renderRequest(request);
        } catch (error) {
            showRequestError(error.message || "مشکلی در دریافت اطلاعات درخواست رخ داد.");
        }
    }

    function getPriceType() {
        return document.querySelector('input[name="priceType"]:checked')?.value || "fixed";
    }

    function updatePriceField() {
        const isFixedPrice = getPriceType() === "fixed";

        setVisible(elements.priceField, isFixedPrice);

        elements.priceInput.required = isFixedPrice;

        if (!isFixedPrice) {
            elements.priceInput.classList.remove("is-invalid");
        }
    }

    function getPriceValue() {
        const normalizedValue = elements.priceInput.value.replace(/[^\d]/g, "");

        if (!normalizedValue) return null;

        const price = Number(normalizedValue);

        if (!Number.isSafeInteger(price) || price <= 0) {
            return null;
        }

        return price;
    }

    function formatPriceInput() {
        const value = elements.priceInput.value.replace(/[^\d]/g, "");

        elements.priceInput.value = value
            ? Number(value).toLocaleString("en-US")
            : "";

        elements.priceInput.classList.remove("is-invalid");
    }

    function updateDescriptionCounter() {
        const currentLength = elements.descriptionInput.value.length;

        elements.descriptionCounter.textContent =
            `${currentLength.toLocaleString("fa-IR")} / ۱۲۰۰`;

        elements.descriptionInput.classList.remove("is-invalid");
    }

    function validateForm() {
        let isValid = true;

        elements.form.querySelectorAll(".is-invalid").forEach(element => {
            element.classList.remove("is-invalid");
        });

        hideFeedback();

        function invalidate(element) {
            if (!element) return;

            element.classList.add("is-invalid");
            isValid = false;
        }

        if (getPriceType() === "fixed" && getPriceValue() === null) {
            invalidate(elements.priceInput);
        }

        if (elements.descriptionInput.value.trim().length < 20) {
            invalidate(elements.descriptionInput);
        }

        if (!elements.timeframeSelect.value) {
            invalidate(elements.timeframeSelect);
        }

        if (!isValid) {
            showFeedback("لطفاً فیلدهای مشخص‌شده را بررسی و تکمیل کن.", "error");

            const firstInvalid = elements.form.querySelector(".is-invalid");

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

    function getTimeframeLabel(value) {
        const labels = {
            today: "امروز",
            tomorrow: "فردا",
            "within-3-days": "تا ۳ روز آینده",
            "within-week": "تا یک هفته آینده",
            coordinate: "با هماهنگی مشتری"
        };

        return labels[value] || "با هماهنگی مشتری";
    }

    function getStoredOffers() {
        try {
            const savedOffers = localStorage.getItem(CONFIG.requestOffersStorageKey);

            if (!savedOffers) return [];

            const parsedOffers = JSON.parse(savedOffers);

            return Array.isArray(parsedOffers) ? parsedOffers : [];
        } catch (error) {
            console.warn("خواندن پیشنهادهای ذخیره‌شده ممکن نشد:", error);
            return [];
        }
    }

    function saveOffer(offer) {
        const offers = getStoredOffers();

        offers.push(offer);

        try {
            localStorage.setItem(
                CONFIG.requestOffersStorageKey,
                JSON.stringify(offers)
            );
        } catch (error) {
            throw new Error("ذخیره آزمایشی پیشنهاد ممکن نشد. فضای ذخیره‌سازی مرورگر را بررسی کن.");
        }
    }

    function buildOfferData() {
        const priceType = getPriceType();
        const price = priceType === "fixed" ? getPriceValue() : null;

        return {
            id: `DEMO-OFFER-${Date.now()}`,
            requestId: Number(currentRequest.id),
            priceType,
            price,
            priceLabel: priceType === "visit"
                ? "پس از بررسی"
                : `${price.toLocaleString("fa-IR")} تومان`,
            description: elements.descriptionInput.value.trim(),
            timeframe: elements.timeframeSelect.value,
            timeframeLabel: getTimeframeLabel(elements.timeframeSelect.value),
            createdAt: new Date().toISOString(),
            dateLabel: new Date().toLocaleDateString("fa-IR"),
            verified: true,
            providerName: "متخصص محلی"
        };
    }

    function setSubmitting(state) {
        isSubmitting = state;

        elements.submitButton.disabled = state;
        elements.submitText.hidden = state;
        elements.submitLoading.hidden = !state;
    }

    async function submitOffer(offerData) {
        if (CONFIG.useMockSubmit) {
            await delay(900);
            saveOffer(offerData);

            return {
                success: true,
                message: "پیشنهادت با موفقیت ثبت آزمایشی شد.",
                data: offerData
            };
        }

        const response = await fetch(CONFIG.submitEndpoint, {
            method: "POST",
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/json"
            },
            body: JSON.stringify(offerData)
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "ثبت پیشنهاد با خطا مواجه شد.");
        }

        return result;
    }

    function bindEvents() {
        elements.retryRequest?.addEventListener("click", loadRequest);

        elements.priceTypeInputs.forEach(input => {
            input.addEventListener("change", updatePriceField);
        });

        elements.priceInput?.addEventListener("input", formatPriceInput);

        elements.descriptionInput?.addEventListener("input", updateDescriptionCounter);

        elements.form?.addEventListener("submit", async event => {
            event.preventDefault();

            if (isSubmitting) return;

            if (!setupAccess()) {
                if (!isAuthenticated()) {
                    elements.loginAlert?.scrollIntoView({
                        behavior: "smooth",
                        block: "center"
                    });
                } else {
                    elements.verificationAlert?.scrollIntoView({
                        behavior: "smooth",
                        block: "center"
                    });
                }

                return;
            }

            if (!currentRequest) {
                showFeedback("اطلاعات درخواست هنوز دریافت نشده است.", "error");
                return;
            }

            if (currentRequest.status !== "open") {
                showFeedback("این درخواست بسته شده و امکان ثبت پیشنهاد جدید وجود ندارد.", "error");
                return;
            }

            if (!validateForm()) return;

            setSubmitting(true);

            try {
                const offerData = buildOfferData();
                const result = await submitOffer(offerData);

                showFeedback(
                    result.message || "پیشنهاد با موفقیت ثبت شد.",
                    "success"
                );

                elements.form.reset();
                elements.priceInput.value = "";
                updatePriceField();
                updateDescriptionCounter();

                // پس از ثبت موفق، فرم برای جلوگیری از ثبت تکراری غیرفعال می‌شود.
                elements.form.querySelectorAll("input, textarea, select").forEach(element => {
                    element.disabled = true;
                });

                elements.submitButton.disabled = true;
                elements.submitText.hidden = false;
                elements.submitLoading.hidden = true;

                console.log("Service offer result:", result);
            } catch (error) {
                showFeedback(
                    error.message || "مشکلی در ثبت پیشنهاد رخ داد.",
                    "error"
                );
            } finally {
                isSubmitting = false;
            }
        });
    }

    function init() {
        if (!elements.form || !elements.submitButton) return;

        setupAccess();
        bindEvents();
        updatePriceField();
        updateDescriptionCounter();
        loadRequest();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init, { once: true });
    } else {
        init();
    }
})();

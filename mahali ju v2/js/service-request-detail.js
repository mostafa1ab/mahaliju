/**
 * محلی‌جو | صفحه جزئیات درخواست خدمات
 * فایل: js/service-request-detail.js
 *
 * این فایل نسخه فرانت‌اند آزمایشی (Mock) است.
 * شناسه درخواست از query string خوانده می‌شود:
 * service-request-detail.html?id=101
 *
 * شناسه‌های مورد انتظار در HTML:
 * #detailLoading
 * #detailError
 * #requestDetailContent
 * #detailCategory
 * #detailTitle
 * #detailStatus
 * #detailDate
 * #detailId
 * #detailDescription
 * #detailLocation
 * #detailBudget
 * #detailOfferCount
 * #detailGallery
 * #offersCount
 * #offersList
 * #offersEmpty
 * #sendOfferButton
 */

(() => {
    "use strict";

    const elements = {
        // شناسه‌ها دقیقاً مطابق HTML فعلی صفحه جزئیات هستند.
        loading: document.querySelector("#detailLoading"),
        error: document.querySelector("#detailError"),
        content: document.querySelector("#requestDetailContent"),

        category: document.querySelector("#detailCategory"),
        title: document.querySelector("#detailTitle"),
        status: document.querySelector("#detailStatus"),
        id: document.querySelector("#detailId"),
        date: document.querySelector("#detailDate"),
        description: document.querySelector("#detailDescription"),

        location: document.querySelector("#detailLocation"),
        budget: document.querySelector("#detailBudget"),
        categoryName: document.querySelector("#detailCategoryName"),
        offerCount: document.querySelector("#detailOfferCount"),

        images: document.querySelector("#detailGallery"),
        offersCount: document.querySelector("#offersCount"),
        offers: document.querySelector("#offersList"),
        offersEmpty: document.querySelector("#offersEmpty"),

        offerGuidance: document.querySelector("#offerGuidance"),
        sendOfferButton: document.querySelector("#sendOfferButton")
    };

    const requests = [
        {
            id: 101,
            title: "تعمیر نشتی لوله آب آشپزخانه",
            category: "home",
            categoryName: "خدمات منزل",
            subcategory: "plumbing",
            subcategoryName: "لوله‌کشی و تأسیسات",
            status: "open",
            statusLabel: "در انتظار پیشنهاد",
            dateLabel: "امروز، ساعت ۱۰:۳۰",
            description: "زیر سینک آشپزخانه نشتی آب وجود دارد و به نظر می‌رسد یکی از اتصالات یا شلنگ‌ها دچار مشکل شده است. لطفاً متخصص برای بررسی و اعلام هزینه مراجعه کند. امکان هماهنگی برای بازدید در ساعات عصر وجود دارد.",
            province: "زنجان",
            city: "زنجان",
            area: "امیرکبیر",
            budget: "توافقی",
            images: [],
            offers: [
                {
                    name: "تأسیسات رضایی",
                    description: "امکان بازدید امروز عصر را دارم. پس از بررسی، هزینه نهایی اعلام می‌شود.",
                    price: "پس از بازدید",
                    date: "امروز، ۱۱:۲۰",
                    verified: true
                },
                {
                    name: "خدمات فنی نوین",
                    description: "در صورت تعویض اتصالات، هزینه قطعه و اجرت جداگانه محاسبه می‌شود.",
                    price: "از ۳۵۰٬۰۰۰ تومان",
                    date: "امروز، ۱۲:۰۵",
                    verified: false
                }
            ]
        },
        {
            id: 102,
            title: "سرویس و تعمیر کولر گازی",
            category: "home",
            categoryName: "خدمات منزل",
            subcategory: "cooling",
            subcategoryName: "سرمایش و گرمایش",
            status: "open",
            statusLabel: "در انتظار پیشنهاد",
            dateLabel: "دیروز، ساعت ۱۶:۴۵",
            description: "کولر گازی سرمای کافی ندارد و نیاز به بررسی و سرویس کامل دارد. لطفاً هزینه تقریبی سرویس و زمان مراجعه را اعلام کنید.",
            province: "تهران",
            city: "تهران",
            area: "صادقیه",
            budget: "۱ تا ۲ میلیون تومان",
            images: [],
            offers: [
                {
                    name: "تکنیکال سرویس",
                    description: "برای بررسی دستگاه و اعلام هزینه دقیق می‌توانم مراجعه کنم.",
                    price: "۱٬۲۰۰٬۰۰۰ تومان",
                    date: "دیروز، ۱۸:۱۰",
                    verified: true
                }
            ]
        },
        {
            id: 103,
            title: "طراحی سایت فروشگاهی",
            category: "digital",
            categoryName: "خدمات دیجیتال",
            subcategory: "web-design",
            subcategoryName: "طراحی سایت",
            status: "closed",
            statusLabel: "بسته شده",
            dateLabel: "۲ روز پیش",
            description: "برای فروش محصولات نیاز به طراحی یک وب‌سایت فروشگاهی واکنش‌گرا با پنل مدیریت و درگاه پرداخت دارم. لطفاً نمونه‌کار و هزینه پیشنهادی را ارسال کنید.",
            province: "اصفهان",
            city: "اصفهان",
            area: "مرکز شهر",
            budget: "توافقی",
            images: [],
            offers: []
        }
    ];

    const fallbackImage = "";

    function getRequestId() {
        const params = new URLSearchParams(window.location.search);
        return params.get("id");
    }

    function setVisible(element, visible) {
        if (!element) return;
        element.classList.toggle("d-none", !visible);
        element.hidden = !visible;
    }

    function setText(element, value, fallback = "ثبت نشده") {
        if (element) element.textContent = value || fallback;
    }

    function formatRequestId(id) {
        return `MJ-${String(id).padStart(6, "0")}`;
    }

    function renderStatus(statusElement, status, label) {
        if (!statusElement) return;

        statusElement.classList.remove(
            "status-open",
            "status-closed",
            "status-in-progress"
        );

        const statusClass = {
            open: "status-open",
            closed: "status-closed",
            in_progress: "status-in-progress"
        }[status] || "status-open";

        statusElement.classList.add(statusClass);

        const dot = document.createElement("span");
        dot.setAttribute("aria-hidden", "true");

        statusElement.replaceChildren(
            dot,
            document.createTextNode(` ${label || "نامشخص"}`)
        );
    }

    function renderImages(images) {
        const gallery = elements.images;
        if (!gallery) return;

        gallery.replaceChildren();

        if (!Array.isArray(images) || images.length === 0) {
            gallery.classList.add("detail-gallery-empty");

            const icon = document.createElement("i");
            icon.className = "bi bi-image";
            icon.setAttribute("aria-hidden", "true");

            const text = document.createElement("span");
            text.textContent = "برای این درخواست تصویری ثبت نشده است.";

            gallery.append(icon, text);
            return;
        }

        gallery.classList.remove("detail-gallery-empty");

        images.forEach((src, index) => {
            const link = document.createElement("a");
            link.href = src;
            link.target = "_blank";
            link.rel = "noopener noreferrer";
            link.className = "detail-gallery-image";
            link.setAttribute("aria-label", `مشاهده تصویر ${index + 1}`);

            const image = document.createElement("img");
            image.src = src;
            image.alt = `تصویر ${index + 1} درخواست`;
            image.loading = "lazy";

            link.appendChild(image);
            gallery.appendChild(link);
        });
    }

    function createOfferCard(offer, index) {
        const article = document.createElement("article");
        article.className = "request-offer-card";

        const header = document.createElement("div");
        header.className = "request-offer-card__header";

        const name = document.createElement("h3");
        name.className = "request-offer-card__name";
        name.textContent = offer.name || `متخصص ${index + 1}`;

        const verification = document.createElement("span");
        verification.className = offer.verified
            ? "request-offer-card__verified"
            : "request-offer-card__unverified";
        verification.textContent = offer.verified ? "هویت تأییدشده" : "تأییدنشده";

        header.append(name, verification);

        const description = document.createElement("p");
        description.className = "request-offer-card__description";
        description.textContent = offer.description || "توضیحی ثبت نشده است.";

        const footer = document.createElement("div");
        footer.className = "request-offer-card__footer";

        const price = document.createElement("strong");
        price.className = "request-offer-card__price";
        price.textContent = offer.price || "قیمت اعلام نشده";

        const date = document.createElement("time");
        date.className = "request-offer-card__date";
        date.textContent = offer.date || "";

        footer.append(price, date);
        article.append(header, description, footer);

        return article;
    }

    function renderOffers(offers) {
        if (!elements.offers) return;

        elements.offers.replaceChildren();

        const hasOffers = Array.isArray(offers) && offers.length > 0;
        setVisible(elements.offersEmpty, !hasOffers);

        if (!hasOffers) return;

        offers.forEach((offer, index) => {
            elements.offers.appendChild(createOfferCard(offer, index));
        });
    }

    function getSubmittedOffers(requestId) {
        const storageKey = "mahaliJuServiceOffers";

        try {
            const savedOffers = localStorage.getItem(storageKey);

            if (!savedOffers) return [];

            const parsedOffers = JSON.parse(savedOffers);

            if (!Array.isArray(parsedOffers)) return [];

            return parsedOffers
                .filter(offer => String(offer.requestId) === String(requestId))
                .map(offer => ({
                    name: offer.providerName || "متخصص محلی",
                    description: offer.description || "توضیحی ثبت نشده است.",
                    price: offer.priceLabel || "قیمت اعلام نشده",
                    date: offer.dateLabel || "",
                    verified: Boolean(offer.verified)
                }));
        } catch (error) {
            console.warn("خواندن پیشنهادهای ثبت‌شده ممکن نشد:", error);
            return [];
        }
    }

    function renderRequest(request) {
        setText(elements.category, request.categoryName);
        setText(elements.title, request.title);
        setText(elements.id, formatRequestId(request.id));
        setText(elements.date, request.dateLabel);
        setText(elements.description, request.description);
        setText(
            elements.categoryName,
            request.subcategoryName || request.categoryName
        );
        setText(
            elements.location,
            [request.province, request.city, request.area]
                .filter(Boolean)
                .join("، ")
        );
        setText(elements.budget, request.budget);

        renderStatus(elements.status, request.status, request.statusLabel);
        renderImages(request.images);

        // پیشنهادهای نمونه و پیشنهادهای ثبت‌شده در صفحه ثبت پیشنهاد را ترکیب می‌کنیم.
        const submittedOffers = getSubmittedOffers(request.id);
        const allOffers = [...request.offers, ...submittedOffers];

        setText(elements.offersCount, `${allOffers.length} پیشنهاد`, "۰ پیشنهاد");
        setText(elements.offerCount, `${allOffers.length} مورد`, "۰ مورد");
        renderOffers(allOffers);

        if (elements.sendOfferButton) {
            elements.sendOfferButton.href =
                `service-offer-create.html?id=${encodeURIComponent(request.id)}`;

            if (request.status === "open") {
                elements.sendOfferButton.hidden = false;
                elements.sendOfferButton.classList.remove("d-none");
                elements.sendOfferButton.innerHTML =
                    'ثبت پیشنهاد قیمت <i class="bi bi-arrow-left"></i>';
            } else {
                elements.sendOfferButton.hidden = true;
                elements.sendOfferButton.classList.add("d-none");
            }
        }

        document.title = `${request.title} | محلی‌جو`;

        setVisible(elements.error, false);
        setVisible(elements.loading, false);
        setVisible(elements.content, true);
    }

    function showError(message = "درخواست موردنظر پیدا نشد یا دریافت اطلاعات آن با مشکل مواجه شد.") {
        setVisible(elements.loading, false);
        setVisible(elements.content, false);
        setVisible(elements.error, true);

        const messageElement = elements.error?.querySelector(
            "[data-request-error-message]"
        );

        if (messageElement) {
            messageElement.textContent = message;
        }
    }

    function loadRequestDetail() {
        const id = getRequestId();

        setVisible(elements.error, false);
        setVisible(elements.content, false);
        setVisible(elements.loading, true);

        if (!id || !/^\d+$/.test(id)) {
            showError("شناسه درخواست معتبر نیست یا در نشانی صفحه وجود ندارد.");
            return;
        }

        // شبیه‌سازی دریافت اطلاعات از API؛ در نسخه PHP به endpoint واقعی متصل می‌شود.
        window.setTimeout(() => {
            const request = requests.find(item => String(item.id) === id);

            if (!request) {
                showError("درخواست موردنظر پیدا نشد یا ممکن است حذف شده باشد.");
                return;
            }

            renderRequest(request);
        }, 450);
    }

    function bindEvents() {
        // در HTML فعلی دکمه retry و back جداگانه‌ای برای این صفحه وجود ندارد.
        // این تابع برای توسعه رویدادهای صفحه در آینده حفظ شده است.
    }

    function init() {
        bindEvents();
        loadRequestDetail();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init, { once: true });
    } else {
        init();
    }
})();

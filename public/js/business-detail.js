
const shareButton = document.getElementById("shareBusiness");

if (shareButton) {
    shareButton.addEventListener("click", async () => {
        const shareData = {
            title: shareButton.dataset.title,
            text: `مشاهده اطلاعات ${shareButton.dataset.title} در محلی‌جو`,
            url: window.location.href
        };

        try {
            if (navigator.share) {
                await navigator.share(shareData);
            } else {
                await navigator.clipboard.writeText(shareData.url);
                alert("لینک صفحه با موفقیت کپی شد.");
            }
        } catch (error) {
            if (error.name !== "AbortError") {
                alert("اشتراک‌گذاری انجام نشد. لطفاً دوباره تلاش کنید.");
            }
        }
    });
}


// گالری تصاویر کسب‌وکار
(() => {
    const gallery = document.getElementById("businessGallery");
    const galleryData = document.getElementById("businessGalleryData");
    const galleryModal = document.getElementById("businessGalleryModal");

    // اگر کسب‌وکار تصویری نداشته باشد، گالری و مودال در صفحه وجود ندارند.
    if (!gallery || !galleryData || !galleryModal) return;

    let galleryImages = [];

    try {
        const parsedImages = JSON.parse(galleryData.textContent || "[]");
        galleryImages = Array.isArray(parsedImages)
            ? parsedImages.filter(image =>
                image && typeof image.src === "string" && image.src.trim() !== ""
            )
            : [];
    } catch (error) {
        console.error("دریافت اطلاعات گالری با خطا مواجه شد:", error);
        return;
    }

    if (galleryImages.length === 0) return;

    const maxVisibleImages = 5;
    const modalImage = document.getElementById("galleryModalImage");
    const counter = document.getElementById("galleryCounter");
    const prevButton = document.getElementById("galleryPrev");
    const nextButton = document.getElementById("galleryNext");

    if (!modalImage || !counter || !prevButton || !nextButton) return;

    let currentIndex = 0;

    function createGallery() {
        gallery.replaceChildren();

        galleryImages.slice(0, maxVisibleImages).forEach((image, index) => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "gallery-image";
            button.dataset.index = String(index);
            button.setAttribute("aria-label", `مشاهده تصویر ${index + 1}`);

            if (index === 0) button.classList.add("gallery-image-main");
            if (index === maxVisibleImages - 1) button.classList.add("gallery-image-last");

            const img = document.createElement("img");
            img.src = image.src;
            img.alt = image.alt || "تصویر کسب‌وکار";
            img.loading = index === 0 ? "eager" : "lazy";
            img.decoding = "async";
            button.appendChild(img);

            if (index === 0) {
                const overlay = document.createElement("span");
                overlay.className = "gallery-image-overlay";
                overlay.textContent = "مشاهده تصویر";
                button.appendChild(overlay);
            }

            if (index === maxVisibleImages - 1 && galleryImages.length > maxVisibleImages) {
                const overlay = document.createElement("span");
                overlay.className = "gallery-more-overlay";

                const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
                icon.setAttribute("width", "26");
                icon.setAttribute("height", "26");
                icon.setAttribute("viewBox", "0 0 24 24");
                icon.setAttribute("fill", "none");
                icon.setAttribute("stroke", "currentColor");
                icon.setAttribute("stroke-width", "2");
                icon.setAttribute("stroke-linecap", "round");
                icon.setAttribute("stroke-linejoin", "round");

                const rect = document.createElementNS("http://www.w3.org/2000/svg", "rect");
                rect.setAttribute("x", "3");
                rect.setAttribute("y", "3");
                rect.setAttribute("width", "18");
                rect.setAttribute("height", "18");
                rect.setAttribute("rx", "3");

                const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
                path.setAttribute("d", "M8 12h8 M12 8v8");
                icon.append(rect, path);

                const label = document.createElement("span");
                label.textContent = "مشاهده همه تصاویر";
                overlay.append(icon, label);
                button.appendChild(overlay);
            }

            gallery.appendChild(button);
        });
    }

    function showGalleryImage(index) {
        currentIndex = (index + galleryImages.length) % galleryImages.length;
        const selectedImage = galleryImages[currentIndex];

        modalImage.style.opacity = "0";
        modalImage.onload = () => { modalImage.style.opacity = "1"; };
        modalImage.onerror = () => {
            modalImage.style.opacity = "1";
            modalImage.alt = "بارگذاری تصویر با خطا مواجه شد";
        };

        modalImage.src = selectedImage.src;
        modalImage.alt = selectedImage.alt || "تصویر کسب‌وکار";
        counter.textContent = `${currentIndex + 1} / ${galleryImages.length}`;
    }

    gallery.addEventListener("click", event => {
        const clickedImage = event.target.closest(".gallery-image");
        if (!clickedImage || !gallery.contains(clickedImage)) return;

        const index = Number(clickedImage.dataset.index);
        if (!Number.isInteger(index) || index < 0 || index >= galleryImages.length) return;

        showGalleryImage(index);
        bootstrap.Modal.getOrCreateInstance(galleryModal).show();
    });

    prevButton.addEventListener("click", () => showGalleryImage(currentIndex - 1));
    nextButton.addEventListener("click", () => showGalleryImage(currentIndex + 1));

    document.addEventListener("keydown", event => {
        if (!galleryModal.classList.contains("show")) return;
        if (event.key === "ArrowRight") showGalleryImage(currentIndex - 1);
        if (event.key === "ArrowLeft") showGalleryImage(currentIndex + 1);
    });

    createGallery();
})();


// نظرات کسب‌وکار
(() => {
    const openReviewForm = document.getElementById("openReviewForm");
    const closeReviewForm = document.getElementById("closeReviewForm");
    const reviewForm = document.getElementById("reviewForm");
    const ratingButtons = document.querySelectorAll("#reviewRatingInput button");
    const selectedRating = document.getElementById("selectedRating");
    const reviewText = document.getElementById("reviewText");
    const reviewFormMessage = document.getElementById("reviewFormMessage");
    const reviewsList = document.getElementById("reviewsList");
    const reviewSort = document.getElementById("reviewSort");
    const showMoreReviews = document.getElementById("showMoreReviews");
    const reviewsLoadMessage = document.getElementById("reviewsLoadMessage");

    if (openReviewForm && reviewForm) {
        openReviewForm.addEventListener("click", () => {
            reviewForm.hidden = false;
            reviewForm.scrollIntoView({ behavior: "smooth", block: "center" });
        });
    }

    if (closeReviewForm && reviewForm) {
        closeReviewForm.addEventListener("click", () => {
            reviewForm.hidden = true;
        });
    }

    if (selectedRating) {
        ratingButtons.forEach(button => {
            button.addEventListener("click", function () {
                const rating = Number(this.dataset.rating);
                selectedRating.value = String(rating);

                ratingButtons.forEach(item => {
                    item.classList.toggle("active", Number(item.dataset.rating) <= rating);
                });
            });
        });
    }

    // مرتب‌سازی در سرور و دیتابیس انجام می‌شود.
    if (reviewSort) {
        reviewSort.addEventListener("change", function () {
            const allowedSorts = ["newest", "highest", "lowest"];
            if (!allowedSorts.includes(this.value)) return;

            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set("review_sort", this.value);
            currentUrl.searchParams.delete("reviews_ajax");
            currentUrl.searchParams.delete("review_offset");
            window.location.assign(currentUrl.toString());
        });
    }

    function createReviewElement(review, index) {
        const article = document.createElement("article");
        article.className = "review-item";
        article.dataset.rating = String(review.rating);

        const user = document.createElement("div");
        user.className = "review-user";

        const avatar = document.createElement("div");
        const avatarClasses = ["", "avatar-blue", "avatar-purple"];
        avatar.className = `review-avatar ${avatarClasses[index % avatarClasses.length]}`.trim();
        avatar.textContent = review.author_initial || "ک";

        const userInfo = document.createElement("div");
        userInfo.className = "review-user-info";

        const name = document.createElement("h4");
        name.textContent = review.author_name || "کاربر محلی‌جو";

        const date = document.createElement("span");
        date.textContent = review.created_at_label || "تاریخ نامشخص";
        userInfo.append(name, date);

        const stars = document.createElement("div");
        stars.className = "review-item-stars";
        stars.setAttribute("aria-label", `${review.rating} از ۵ ستاره`);
        stars.textContent = "★".repeat(review.rating) + "☆".repeat(5 - review.rating);

        user.append(avatar, userInfo, stars);
        article.appendChild(user);

        if (review.comment) {
            const comment = document.createElement("p");
            comment.className = "review-text";
            comment.textContent = review.comment;
            article.appendChild(comment);
        }

        return article;
    }

    // دریافت صفحه بعد با جلوگیری از درخواست تکراری و امکان تلاش مجدد.
    if (showMoreReviews && reviewsList) {
        let isLoadingReviews = false;

        showMoreReviews.addEventListener("click", async () => {
            if (isLoadingReviews || showMoreReviews.hidden) return;

            const offset = Number(showMoreReviews.dataset.loadedCount || 0);
            if (!Number.isInteger(offset) || offset < 0) return;

            isLoadingReviews = true;
            showMoreReviews.disabled = true;
            showMoreReviews.setAttribute("aria-busy", "true");
            showMoreReviews.textContent = "در حال دریافت نظرات...";
            if (reviewsLoadMessage) {
                reviewsLoadMessage.hidden = true;
                reviewsLoadMessage.textContent = "";
            }

            try {
                const requestUrl = new URL(window.location.href);
                requestUrl.searchParams.set("reviews_ajax", "1");
                requestUrl.searchParams.set("review_offset", String(offset));
                requestUrl.searchParams.set("review_sort", reviewSort?.value || "newest");

                const response = await fetch(requestUrl.toString(), {
                    method: "GET",
                    credentials: "same-origin",
                    headers: { "Accept": "application/json" }
                });

                const payload = await response.json();
                if (!response.ok || !payload.success || !Array.isArray(payload.reviews)) {
                    throw new Error(payload.message || "دریافت نظرات با خطا مواجه شد.");
                }

                const currentCount = reviewsList.querySelectorAll(".review-item").length;
                payload.reviews.forEach((review, index) => {
                    reviewsList.appendChild(createReviewElement(review, currentCount + index));
                });

                showMoreReviews.dataset.loadedCount = String(offset + payload.reviews.length);

                if (!payload.has_more) {
                    showMoreReviews.hidden = true;
                } else {
                    showMoreReviews.innerHTML = 'مشاهده نظرات بیشتر <span>←</span>';
                }
            } catch (error) {
                if (reviewsLoadMessage) {
                    reviewsLoadMessage.textContent = "دریافت نظرات انجام نشد. لطفاً دوباره تلاش کنید.";
                    reviewsLoadMessage.hidden = false;
                }
                showMoreReviews.textContent = "تلاش مجدد";
            } finally {
                isLoadingReviews = false;
                showMoreReviews.disabled = false;
                showMoreReviews.removeAttribute("aria-busy");
            }
        });
    }

    // ثبت واقعی نظر در مرحله بعد به بک‌اند متصل خواهد شد.
    if (reviewForm && selectedRating && reviewText && reviewFormMessage) {
        reviewForm.addEventListener("submit", event => {
            event.preventDefault();

            const rating = Number(selectedRating.value);
            const text = reviewText.value.trim();

            if (rating < 1 || rating > 5) {
                reviewFormMessage.textContent = "لطفاً امتیاز خود را انتخاب کنید.";
                return;
            }

            if (text.length < 5) {
                reviewFormMessage.textContent = "متن نظر باید حداقل ۵ کاراکتر باشد.";
                return;
            }

            reviewFormMessage.textContent =
                "نمایش و دریافت نظرات فعال است؛ ثبت واقعی نظر در مرحله بعد پیاده‌سازی می‌شود.";
        });
    }
})();


// Expand/collapse the business description. The toggle remains visible
// regardless of the initial rendered height to avoid browser-dependent hiding.
(() => {
    const description = document.getElementById("businessDescriptionText");
    const toggle = document.getElementById("businessDescriptionToggle");

    if (!description || !toggle) return;

    const toggleLabel = toggle.querySelector(".read-more-text");
    if (!toggleLabel) return;

    // Always show the control; the text itself is visually clamped by CSS.
    toggle.hidden = false;

    toggle.addEventListener("click", () => {
        const expanded = toggle.getAttribute("aria-expanded") === "true";
        description.classList.toggle("is-collapsed", expanded);
        toggle.setAttribute("aria-expanded", String(!expanded));
        toggleLabel.textContent = expanded ? "مشاهده بیشتر" : "نمایش کمتر";
    });
})();


// بارگذاری تدریجی کسب‌وکارهای مشابه
(() => {
    const grid = document.getElementById("similar-businesses-grid");
    if (!grid) return;

    const loading = document.getElementById("similar-businesses-loading");
    const errorBox = document.getElementById("similar-businesses-error");
    const retryButton = document.getElementById("similar-businesses-retry");
    const trigger = document.getElementById("similar-businesses-scroll-trigger");
    const bottom = document.getElementById("similar-businesses-bottom");
    const emptyState = document.getElementById("similar-businesses-empty");

    const apiUrl = grid.dataset.apiUrl;
    const businessBaseUrl = grid.dataset.businessBaseUrl;
    const baseUrl = grid.dataset.baseUrl;
    let loadedCount = Number.parseInt(grid.dataset.initialCount || "0", 10);
    let loadCycles = 0;
    const maxLoadCycles = 5;
    const batchSize = 15;
    let isLoading = false;
    let hasMore = grid.dataset.hasMore === "1";
    let observer = null;

    const setLoading = state => {
        isLoading = state;
        if (loading) loading.hidden = !state;
        if (state && errorBox) errorBox.hidden = true;
        if (retryButton) retryButton.disabled = state;
    };

    const normalizeImageUrl = path => {
        if (!path) return `${baseUrl}assest/banners/baner1.png`;
        if (/^(https?:)?\/\//i.test(path) || path.startsWith("/")) return path;
        return `${baseUrl}${path.replace(/^\/+/, "")}`;
    };

    const createElement = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    };

    const createLocationIcon = () => {
        const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        icon.setAttribute("width", "16");
        icon.setAttribute("height", "16");
        icon.setAttribute("viewBox", "0 0 24 24");
        icon.setAttribute("fill", "none");
        icon.setAttribute("stroke", "currentColor");
        icon.setAttribute("stroke-width", "1.8");
        icon.setAttribute("stroke-linecap", "round");
        icon.setAttribute("stroke-linejoin", "round");
        const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
        path.setAttribute("d", "M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z");
        const circle = document.createElementNS("http://www.w3.org/2000/svg", "circle");
        circle.setAttribute("cx", "12");
        circle.setAttribute("cy", "10");
        circle.setAttribute("r", "2.5");
        icon.append(path, circle);
        return icon;
    };

    const createBusinessCard = business => {
        const article = createElement("article", "similar-business-card");
        const url = `${businessBaseUrl}${encodeURIComponent(String(business.id ?? ""))}`;

        const imageLink = createElement("a", "similar-business-image");
        imageLink.href = url;
        const image = document.createElement("img");
        image.src = normalizeImageUrl(business.image_path);
        image.alt = business.name || "کسب‌وکار محلی";
        image.loading = "lazy";
        image.decoding = "async";
        const category = createElement("span", "similar-business-category", business.category_name || "کسب‌وکار محلی");
        imageLink.append(image, category);

        const content = createElement("div", "similar-business-content");
        const heading = createElement("h3");
        const titleLink = createElement("a", "", business.name || "کسب‌وکار محلی");
        titleLink.href = url;
        heading.appendChild(titleLink);

        const location = createElement("div", "similar-business-location");
        location.append(createLocationIcon());
        const locationParts = [business.parent_location_name, business.location_name].filter(Boolean);
        location.appendChild(createElement("span", "", business.address || [...new Set(locationParts)].join("، ") || "محدوده ثبت نشده"));

        const description = createElement("p", "similar-business-description", business.description || "");
        const footer = createElement("div", "similar-business-footer");
        const rating = createElement("div", "similar-business-rating");
        const ratingCount = Number(business.rating_count || 0);
        if (ratingCount > 0) {
            rating.appendChild(createElement("span", "rating-star", "★"));
            const ratingValue = Number(business.rating_average || 0);
            rating.appendChild(createElement("span", "", Number.isFinite(ratingValue)
                ? ratingValue.toLocaleString("fa-IR", { minimumFractionDigits: 1, maximumFractionDigits: 1 })
                : "۰٫۰"));
        } else {
            rating.appendChild(createElement("span", "", "بدون امتیاز"));
        }

        const detailsLink = createElement("a", "similar-business-link");
        detailsLink.href = url;
        detailsLink.append(document.createTextNode("مشاهده جزئیات"), createElement("span", "", "←"));
        footer.append(rating, detailsLink);
        content.append(heading, location, description, footer);
        article.append(imageLink, content);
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
            const requestUrl = new URL(apiUrl, window.location.origin);
            requestUrl.searchParams.set("similar_ajax", "1");
            requestUrl.searchParams.set("similar_offset", String(loadedCount));

            const response = await fetch(requestUrl.toString(), {
                method: "GET",
                headers: { "Accept": "application/json" },
                credentials: "same-origin"
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const result = await response.json();
            if (!result.success || !Array.isArray(result.businesses)) {
                throw new Error(result.message || "پاسخ نامعتبر از سرور دریافت شد.");
            }

            result.businesses.forEach(business => grid.appendChild(createBusinessCard(business)));
            loadedCount += result.businesses.length;
            loadCycles += 1;
            if (emptyState && loadedCount > 0) emptyState.remove();

            if (result.businesses.length < batchSize || !result.has_more || loadCycles >= maxLoadCycles) {
                finishLoading();
            }
        } catch (error) {
            console.error("Similar businesses loading failed:", error);
            if (errorBox) errorBox.hidden = false;
            if (observer && trigger) observer.unobserve(trigger);
        } finally {
            setLoading(false);
        }
    };

    if (retryButton) {
        retryButton.addEventListener("click", () => {
            if (observer && trigger && hasMore) observer.observe(trigger);
            loadBusinesses();
        });
    }

    if (!hasMore) {
        finishLoading();
        return;
    }

    if ("IntersectionObserver" in window) {
        observer = new IntersectionObserver(entries => {
            if (entries.some(entry => entry.isIntersecting)) loadBusinesses();
        }, { root: null, rootMargin: "250px 0px", threshold: 0 });
        if (trigger) observer.observe(trigger);
    } else {
        window.addEventListener("scroll", () => {
            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 250) {
                loadBusinesses();
            }
        }, { passive: true });
    }
})();

/* Business report dialog: UI only until server-side authentication is available. */
(() => {
    const openButton = document.getElementById("reportBusiness");
    const modal = document.getElementById("businessReportModal");
    if (!openButton || !modal) return;

    const dialog = modal.querySelector(".business-report-dialog");
    const closeButtons = modal.querySelectorAll("[data-report-close]");
    let previousFocus = null;

    const closeModal = () => {
        modal.hidden = true;
        document.body.classList.remove("business-report-open");
        if (previousFocus) previousFocus.focus();
    };

    const openModal = () => {
        previousFocus = document.activeElement;
        modal.hidden = false;
        document.body.classList.add("business-report-open");
        if (dialog) dialog.focus();
    };

    openButton.addEventListener("click", openModal);
    closeButtons.forEach(button => button.addEventListener("click", closeModal));

    document.addEventListener("keydown", event => {
        if (modal.hidden) return;
        if (event.key === "Escape") {
            closeModal();
            return;
        }
        if (event.key === "Tab" && dialog) {
            // تمام کنترل‌های فرم فعلاً غیرفعال‌اند؛ فوکوس بین دکمه بستن و دیالوگ می‌ماند.
            const focusable = dialog.querySelector("button:not(:disabled)");
            if (focusable && event.shiftKey && document.activeElement === focusable) {
                event.preventDefault();
                dialog.focus();
            }
        }
    });
})();


document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    // =========================================
    // اطلاعات آزمایشی کاربر
    // =========================================

    // نقش‌های فعال کاربر در نسخه آزمایشی در localStorage نگهداری می‌شوند.
    const DEMO_ROLES_STORAGE_KEY = "mahaliJuDemoRoles";

    function getSavedDemoRoles() {
        try {
            const savedRoles = JSON.parse(
                localStorage.getItem(DEMO_ROLES_STORAGE_KEY) || '["user"]'
            );

            return Array.isArray(savedRoles) && savedRoles.length
                ? savedRoles
                : ["user"];
        } catch (error) {
            console.warn("بازیابی نقش‌های آزمایشی ممکن نشد:", error);
            return ["user"];
        }
    }

    const user = {
        name: "علی محمدی",
        phone: "09123456789",
        roles: getSavedDemoRoles()
    };

    const roleNames = {
        user: "کاربر عادی",
        specialist: "متخصص خدمات",
        business: "صاحب کسب‌وکار"
    };

    // =========================================
    // عناصر عمومی داشبورد
    // =========================================

    const menuItems = document.querySelectorAll("[data-panel-target]");
    const panels = document.querySelectorAll(".dashboard-panel");

    const sidebar = document.getElementById("dashboardSidebar");
    const openMenuButton = document.getElementById("openDashboardMenu");
    const closeMenuButton = document.getElementById("closeDashboardMenu");
    const logoutLink = document.querySelector(".logout-link");

    const activeRolesPreview = document.getElementById("activeRolesPreview");
    const sidebarUserName = document.getElementById("sidebarUserName");
    const welcomeUserName = document.getElementById("welcomeUserName");

    const offersStat = document.getElementById("offersStat");
    const businessesStat = document.getElementById("businessesStat");

    let notificationTimer = null;

    // =========================================
    // مدیریت سایدبار
    // =========================================

    function openSidebar() {
        if (!sidebar || window.innerWidth >= 992) return;

        sidebar.classList.add("show");
        document.body.classList.add("dashboard-menu-open");

        sidebar.setAttribute("aria-hidden", "false");
        openMenuButton?.setAttribute("aria-expanded", "true");

        closeMenuButton?.focus();
    }

    function closeSidebar(restoreFocus = false) {
        if (!sidebar) return;

        sidebar.classList.remove("show");
        document.body.classList.remove("dashboard-menu-open");

        sidebar.setAttribute(
            "aria-hidden",
            window.innerWidth >= 992 ? "false" : "true"
        );

        openMenuButton?.setAttribute("aria-expanded", "false");

        if (restoreFocus && window.innerWidth < 992) {
            openMenuButton?.focus();
        }
    }

    logoutLink?.addEventListener("click", () => {
        try {
            localStorage.removeItem("mahaliJuDemoAuthenticated");
        } catch (error) {
            console.warn("پاک‌کردن وضعیت ورود آزمایشی ممکن نشد:", error);
        }
    });

    openMenuButton?.addEventListener("click", openSidebar);

    closeMenuButton?.addEventListener("click", () => {
        closeSidebar(true);
    });

    document.addEventListener("keydown", event => {
        if (
            event.key === "Escape" &&
            sidebar?.classList.contains("show")
        ) {
            closeSidebar(true);
        }
    });

    window.addEventListener("resize", () => {
        if (window.innerWidth >= 992) {
            closeSidebar(false);
        } else if (sidebar && !sidebar.classList.contains("show")) {
            sidebar.setAttribute("aria-hidden", "true");
        }
    });

    // =========================================
    // نمایش اعلان
    // =========================================

    function showNotification(message) {
        let notification = document.getElementById("dashboardNotification");

        if (!notification) {
            notification = document.createElement("div");

            notification.id = "dashboardNotification";
            notification.className = "dashboard-notification";

            notification.setAttribute("role", "status");
            notification.setAttribute("aria-live", "polite");

            document.body.appendChild(notification);
        }

        notification.textContent = message;
        notification.classList.add("show");

        window.clearTimeout(notificationTimer);

        notificationTimer = window.setTimeout(() => {
            notification.classList.remove("show");
        }, 3000);
    }

    // =========================================
    // اطلاعات کاربر
    // =========================================

    function renderUserInfo() {
        if (sidebarUserName) {
            sidebarUserName.textContent = user.name;
        }

        if (welcomeUserName) {
            welcomeUserName.textContent = user.name
                .trim()
                .split(/\s+/)[0];
        }

        const profileName = document.getElementById("profileName");

        if (
            profileName &&
            document.activeElement !== profileName
        ) {
            profileName.value = user.name;
        }

        const profilePhone = document.getElementById("profilePhone");

        if (profilePhone) {
            profilePhone.value = user.phone;
        }
    }

    // =========================================
    // مدیریت پنل‌ها
    // =========================================

    function showPanel(panelName) {
        const targetPanel = document.getElementById(
            `panel-${panelName}`
        );

        if (!targetPanel) return;

        panels.forEach(panel => {
            panel.classList.remove("active");
        });

        targetPanel.classList.add("active");

        menuItems.forEach(item => {
            const active = item.dataset.panelTarget === panelName;

            item.classList.toggle("active", active);

            if (item.tagName === "BUTTON") {
                if (active) {
                    item.setAttribute("aria-current", "page");
                } else {
                    item.removeAttribute("aria-current");
                }
            }
        });

        if (window.innerWidth < 992) {
            closeSidebar(false);

            document.querySelector(".dashboard-content")?.scrollIntoView({
                behavior: window.matchMedia(
                    "(prefers-reduced-motion: reduce)"
                ).matches ? "auto" : "smooth",
                block: "start"
            });
        }
    }

    menuItems.forEach(item => {
        item.addEventListener("click", () => {
            if (item.dataset.panelTarget) {
                showPanel(item.dataset.panelTarget);
            }
        });
    });

    // =========================================
    // مدیریت نقش‌های کاربر
    // =========================================

    const hasRole = role => user.roles.includes(role);

    function updateRoleCards() {
        document.querySelectorAll("[data-role-card]").forEach(card => {
            const role = card.dataset.roleCard;
            const active = hasRole(role);

            card.classList.toggle("role-enabled", active);

            const button = card.querySelector("[data-activate-role]");

            if (!button) return;

            button.textContent = active
                ? (role === "user" ? "نقش پیش‌فرض" : "نقش فعال است")
                : "فعال‌سازی نقش";

            button.disabled = active;
        });
    }

    function updateRoleContent() {
        document.querySelectorAll("[data-required-role]").forEach(box => {
            box.hidden = hasRole(box.dataset.requiredRole);
        });

        document.querySelectorAll("[data-role-content]").forEach(content => {
            content.hidden = !hasRole(content.dataset.roleContent);
        });

        if (offersStat) {
            offersStat.textContent = hasRole("specialist") ? "۰" : "—";
        }

        if (businessesStat) {
            businessesStat.textContent = hasRole("business") ? "۰" : "—";
        }
    }

    function renderRoles() {
        if (activeRolesPreview) {
            activeRolesPreview.replaceChildren();

            user.roles.forEach(role => {
                const card = document.createElement("div");
                card.className = "role-preview-card";

                const icon = document.createElement("i");

                const iconClass = {
                    user: "bi-person-circle",
                    specialist: "bi-person-workspace",
                    business: "bi-shop"
                }[role] || "bi-person";

                icon.className = `bi ${iconClass}`;
                icon.setAttribute("aria-hidden", "true");

                const info = document.createElement("div");

                const title = document.createElement("strong");
                title.textContent = roleNames[role] || role;

                const status = document.createElement("span");
                status.textContent = "فعال";

                info.append(title, status);
                card.append(icon, info);

                activeRolesPreview.appendChild(card);
            });
        }

        updateRoleCards();
        updateRoleContent();
    }

    document.querySelectorAll("[data-activate-role]").forEach(button => {
        button.addEventListener("click", () => {
            const role = button.dataset.activateRole;

            if (
                !role ||
                !roleNames[role] ||
                hasRole(role)
            ) {
                return;
            }

            user.roles.push(role);

            try {
                localStorage.setItem(
                    DEMO_ROLES_STORAGE_KEY,
                    JSON.stringify(user.roles)
                );
            } catch (error) {
                console.warn("ذخیره نقش آزمایشی ممکن نشد:", error);
            }

            renderRoles();

            showNotification(
                `نقش ${roleNames[role]} با موفقیت فعال شد.`
            );
        });
    });

    // =========================================
    // ویرایش اطلاعات حساب
    // =========================================

    const profileForm = document.getElementById("profileEditForm");

    profileForm?.addEventListener("submit", async event => {
        event.preventDefault();

        const nameInput = document.getElementById("profileName");
        const nameError = document.getElementById("profileNameError");
        const feedback = document.getElementById("profileFeedback");

        const saveButton = document.getElementById("saveProfileBtn");
        const saveLabel = saveButton?.querySelector(".save-label");
        const saveLoading = saveButton?.querySelector(".save-loading");

        if (
            !nameInput ||
            !nameError ||
            !feedback ||
            !saveButton ||
            !saveLabel ||
            !saveLoading
        ) {
            showNotification("اجزای فرم ویرایش حساب پیدا نشدند.");
            return;
        }

        const name = nameInput.value.trim();

        nameError.textContent = "";
        feedback.textContent = "";
        feedback.className = "profile-feedback";

        if (name.length < 3) {
            nameError.textContent =
                "نام و نام خانوادگی باید حداقل ۳ حرف باشد.";

            nameInput.focus();
            return;
        }

        if (saveButton.disabled) return;

        saveButton.disabled = true;

        saveLabel.hidden = true;
        saveLoading.hidden = false;
        saveLoading.style.display = "inline-flex";

        try {
            await new Promise(resolve => {
                window.setTimeout(resolve, 800);
            });

            user.name = name;

            renderUserInfo();

            feedback.textContent =
                "اطلاعات حساب با موفقیت ذخیره شد.";

            feedback.classList.add("success");

            showNotification("اطلاعات حساب به‌روزرسانی شد.");

        } catch (error) {
            console.error("خطا در ذخیره اطلاعات حساب:", error);

            feedback.textContent =
                "ذخیره اطلاعات با خطا مواجه شد. دوباره تلاش کن.";

            feedback.classList.add("error");

        } finally {
            saveButton.disabled = false;

            saveLabel.hidden = false;
            saveLoading.hidden = true;
            saveLoading.style.display = "";
        }
    });

    // =========================================
    // احراز هویت هویتی
    // =========================================

    const verificationForm = document.getElementById(
        "verificationForm"
    );

    const verificationFirstName = document.getElementById(
        "verificationFirstName"
    );

    const verificationLastName = document.getElementById(
        "verificationLastName"
    );

    const verificationNationalCode = document.getElementById(
        "verificationNationalCode"
    );

    const verificationBirthDate = document.getElementById(
        "verificationBirthDate"
    );

    const verificationBirthDateGregorian = document.getElementById(
        "verificationBirthDateGregorian"
    );

    const verificationFeedback = document.getElementById(
        "verificationFeedback"
    );

    const submitVerificationBtn = document.getElementById(
        "submitVerificationBtn"
    );

    const verificationResult = document.getElementById(
        "verificationResult"
    );

    const verificationStatusBadge = document.getElementById(
        "verificationStatusBadge"
    );

    const verificationStatusTitle = document.getElementById(
        "verificationStatusTitle"
    );

    const verificationStatusDescription = document.getElementById(
        "verificationStatusDescription"
    );

    const verificationStatusIcon = document.getElementById(
        "verificationStatusIcon"
    );

    const verificationStatusMeta = document.getElementById(
        "verificationStatusMeta"
    );

    const verificationTrackingCode = document.getElementById(
        "verificationTrackingCode"
    );

    const overviewVerificationBadge = document.getElementById(
        "overviewVerificationBadge"
    );

    const overviewVerificationTitle = document.getElementById(
        "overviewVerificationTitle"
    );

    const overviewVerificationDescription = document.getElementById(
        "overviewVerificationDescription"
    );

    const overviewVerificationButton = document.getElementById(
        "overviewVerificationButton"
    );

    const VERIFICATION_STORAGE_KEY = "mahaliJuVerificationStatus";

    let verificationStatus = "unverified";
    let verificationTrackingCodeValue = "";
    let verificationBusy = false;
    let verificationValidationStarted = false;

    function getSavedVerificationState() {
        try {
            const savedState = localStorage.getItem(VERIFICATION_STORAGE_KEY);
            if (!savedState) return null;

            const parsedState = JSON.parse(savedState);

            if (
                !parsedState ||
                typeof parsedState.status !== "string" ||
                !Object.prototype.hasOwnProperty.call(
                    verificationStates,
                    parsedState.status
                ) ||
                parsedState.status === "auto_checking"
            ) {
                return null;
            }

            return {
                status: parsedState.status,
                trackingCode: typeof parsedState.trackingCode === "string"
                    ? parsedState.trackingCode
                    : ""
            };
        } catch (error) {
            console.warn("بازیابی وضعیت احراز هویت ممکن نشد:", error);
            return null;
        }
    }

    // =========================================
    // راه‌اندازی تقویم شمسی
    // =========================================

    if (
        window.jalaliDatepicker &&
        verificationBirthDate &&
        verificationBirthDateGregorian
    ) {
        jalaliDatepicker.startWatch({
            selector: "#verificationBirthDate",

            persianDigits: true,

            autoShow: true,
            autoHide: true,
            hideAfterChange: true,

            showTodayBtn: true,
            showEmptyBtn: true,

            position: "auto",
            zIndex: 9999,

            targetValueInput: "#verificationBirthDateGregorian",
            targetValueType: "gregorian"
        });
    }

    // =========================================
    // تبدیل ارقام فارسی به انگلیسی
    // =========================================

    function toEnglishDigits(value) {
        const persianDigits = "۰۱۲۳۴۵۶۷۸۹";
        const arabicDigits = "٠١٢٣٤٥٦٧٨٩";

        return String(value).replace(/[۰-۹٠-٩]/g, digit => {
            let index = persianDigits.indexOf(digit);

            if (index === -1) {
                index = arabicDigits.indexOf(digit);
            }

            return String(index);
        });
    }

    // =========================================
    // اعتبارسنجی کد ملی
    // =========================================

    function isValidNationalCode(code) {
        code = toEnglishDigits(code).replace(/\D/g, "");

        if (!/^\d{10}$/.test(code)) {
            return false;
        }

        if (/^(\d)\1{9}$/.test(code)) {
            return false;
        }

        const checkDigit = Number(code[9]);

        const sum = code
            .slice(0, 9)
            .split("")
            .reduce((total, digit, index) => {
                return total + Number(digit) * (10 - index);
            }, 0);

        const remainder = sum % 11;

        return remainder < 2
            ? checkDigit === remainder
            : checkDigit === 11 - remainder;
    }

    // =========================================
    // بررسی تاریخ تولد میلادی
    // =========================================

    function isValidBirthDate(dateValue) {
        if (!dateValue) return false;

        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateValue);

        if (!match) return false;

        const year = Number(match[1]);
        const month = Number(match[2]);
        const day = Number(match[3]);

        const date = new Date(Date.UTC(year, month - 1, day));

        const isValid =
            date.getUTCFullYear() === year &&
            date.getUTCMonth() === month - 1 &&
            date.getUTCDate() === day;

        if (!isValid) return false;

        const today = new Date();

        const todayUTC = Date.UTC(
            today.getFullYear(),
            today.getMonth(),
            today.getDate()
        );

        return date.getTime() <= todayUTC;
    }

    // =========================================
    // تنظیم وضعیت احراز هویت
    // =========================================

    const verificationStates = {
        unverified: {
            title: "احراز هویت انجام نشده",
            description: "برای استفاده از امکانات نیازمند احراز هویت، اطلاعات هویتی خود را ثبت کن.",
            badge: "احراز هویت نشده",
            badgeClass: "unverified",
            icon: "bi-shield-exclamation",
            overviewDescription: "برای فعال‌سازی امکانات ویژه محلی‌جو، احراز هویت خود را انجام بده.",
            buttonText: "شروع احراز هویت"
        },

        auto_checking: {
            title: "در حال بررسی اطلاعات",
            description: "اطلاعات هویتی شما در حال بررسی اولیه است. لطفاً منتظر بمانید.",
            badge: "در حال بررسی",
            badgeClass: "checking",
            icon: "bi-hourglass-split",
            overviewDescription: "اطلاعات هویتی شما در حال بررسی است.",
            buttonText: "مشاهده وضعیت"
        },

        manual_review: {
            title: "در انتظار بررسی مدیر",
            description: "بررسی اولیه انجام شده و اطلاعات شما برای بررسی نهایی به مدیر ارسال شده است.",
            badge: "در انتظار بررسی",
            badgeClass: "pending",
            icon: "bi-clock-history",
            overviewDescription: "درخواست احراز هویت شما در انتظار بررسی نهایی است.",
            buttonText: "مشاهده وضعیت"
        },

        verified: {
            title: "احراز هویت با موفقیت انجام شد",
            description: "هویت شما تأیید شده است. اکنون می‌توانی از امکانات نیازمند احراز هویت استفاده کنی.",
            badge: "تأیید شده",
            badgeClass: "verified",
            icon: "bi-shield-check",
            overviewDescription: "هویت شما تأیید شده و دسترسی به امکانات ویژه فعال است.",
            buttonText: "مشاهده وضعیت"
        },

        needs_correction: {
            title: "نیازمند اصلاح اطلاعات",
            description: "برخی اطلاعات ارسالی نیاز به اصلاح دارند. لطفاً اطلاعات خود را بررسی و مجدداً ارسال کن.",
            badge: "نیازمند اصلاح",
            badgeClass: "correction",
            icon: "bi-exclamation-circle",
            overviewDescription: "برای تکمیل احراز هویت، اطلاعات خود را اصلاح کن.",
            buttonText: "اصلاح اطلاعات"
        },

        rejected: {
            title: "احراز هویت تأیید نشد",
            description: "درخواست احراز هویت شما تأیید نشده است. برای پیگیری بیشتر با پشتیبانی تماس بگیر.",
            badge: "تأیید نشده",
            badgeClass: "rejected",
            icon: "bi-shield-x",
            overviewDescription: "درخواست احراز هویت شما تأیید نشده است.",
            buttonText: "مشاهده وضعیت"
        }
    };

    function setVerificationStatus(status, trackingCode = "") {
        const state = verificationStates[status];

        if (!state) return;

        verificationStatus = status;
        verificationTrackingCodeValue = trackingCode;

        // وضعیت‌های پایدار ذخیره می‌شوند؛ auto_checking موقتی است.
        if (status !== "auto_checking") {
            try {
                localStorage.setItem(
                    VERIFICATION_STORAGE_KEY,
                    JSON.stringify({ status, trackingCode })
                );
            } catch (error) {
                console.warn("ذخیره وضعیت احراز هویت ممکن نشد:", error);
            }
        }

        if (verificationStatusBadge) {
            verificationStatusBadge.textContent = state.badge;

            verificationStatusBadge.className =
                `verification-status-badge ${state.badgeClass}`;
        }

        if (verificationStatusTitle) {
            verificationStatusTitle.textContent = state.title;
        }

        if (verificationStatusDescription) {
            verificationStatusDescription.textContent =
                state.description;
        }

        if (verificationStatusIcon) {
            verificationStatusIcon.className =
                `bi ${state.icon}`;
        }

        if (overviewVerificationBadge) {
            overviewVerificationBadge.textContent = state.badge;

            overviewVerificationBadge.className =
                `verification-status-badge ${state.badgeClass}`;
        }

        if (overviewVerificationTitle) {
            overviewVerificationTitle.textContent = state.title;
        }

        if (overviewVerificationDescription) {
            overviewVerificationDescription.textContent =
                state.overviewDescription;
        }

        if (overviewVerificationButton) {
            const label = overviewVerificationButton.querySelector(
                ".button-label"
            );

            if (label) {
                label.textContent = state.buttonText;
            } else {
                overviewVerificationButton.textContent =
                    state.buttonText;
            }
        }

        if (verificationResult) {
            verificationResult.hidden = false;
        }

        if (verificationTrackingCode) {
            verificationTrackingCode.textContent = trackingCode
                ? trackingCode
                : "—";
        }

        if (verificationStatusMeta) {
            verificationStatusMeta.hidden = !trackingCode;
        }
    }

    // =========================================
    // رفتن به پنل احراز هویت
    // =========================================

    overviewVerificationButton?.addEventListener("click", () => {
        showPanel("verification");
    });

    // =========================================
    // پیام عمومی فرم
    // =========================================

    function showVerificationFeedback(message, type = "error") {
        if (!verificationFeedback) return;

        verificationFeedback.textContent = message;

        verificationFeedback.className =
            `profile-feedback ${type}`;
    }

    function clearVerificationFeedback() {
        if (!verificationFeedback) return;

        verificationFeedback.textContent = "";
        verificationFeedback.className = "profile-feedback";
    }

    // =========================================
    // تنظیم فیلدها و پیام‌های خطا
    // =========================================

    const verificationFields = [
        {
            input: verificationFirstName,
            errorId: "verificationFirstNameError",

            validate: value => {
                return value.trim().length >= 2
                    ? ""
                    : "لطفاً نام خود را حداقل با ۲ حرف وارد کن.";
            }
        },

        {
            input: verificationLastName,
            errorId: "verificationLastNameError",

            validate: value => {
                return value.trim().length >= 2
                    ? ""
                    : "لطفاً نام خانوادگی را حداقل با ۲ حرف وارد کن.";
            }
        },

        {
            input: verificationNationalCode,
            errorId: "verificationNationalCodeError",

            validate: value => {
                return isValidNationalCode(value)
                    ? ""
                    : "کد ملی واردشده معتبر نیست.";
            }
        },

        {
            input: verificationBirthDate,
            errorId: "verificationBirthDateError",

            validate: value => {
                const gregorianDate =
                    verificationBirthDateGregorian?.value.trim() || "";

                return value.trim() && isValidBirthDate(gregorianDate)
                    ? ""
                    : "لطفاً تاریخ تولد معتبر را انتخاب کن.";
            }
        }
    ];

    // اتصال عناصر خطا به فیلدها
    verificationFields.forEach(field => {
        if (!field.input) return;

        field.errorElement = document.getElementById(field.errorId);

        // در صورت نبودن عنصر خطا، آن را ایجاد کن
        if (!field.errorElement) {
            field.errorElement = document.createElement("small");

            field.errorElement.id = field.errorId;
            field.errorElement.className = "verification-field-error";

            field.input.insertAdjacentElement(
                "afterend",
                field.errorElement
            );
        }
    });

    // =========================================
    // نمایش یا پاک کردن خطای یک فیلد
    // =========================================

    function showFieldError(field, message) {
        if (!field.input || !field.errorElement) return;

        field.input.classList.toggle(
            "is-invalid",
            Boolean(message)
        );

        field.input.setAttribute(
            "aria-invalid",
            message ? "true" : "false"
        );

        field.errorElement.textContent = message;
    }

    // =========================================
    // اعتبارسنجی یک فیلد
    // =========================================

    function validateVerificationField(field) {
        if (!field.input) return true;

        const message = field.validate(field.input.value);

        showFieldError(field, message);

        return !message;
    }

    // =========================================
    // اعتبارسنجی تمام فیلدها
    // =========================================

    function validateAllVerificationFields() {
        let isFormValid = true;
        let firstInvalidField = null;

        verificationFields.forEach(field => {
            const isValid = validateVerificationField(field);

            if (!isValid) {
                isFormValid = false;

                if (!firstInvalidField) {
                    firstInvalidField = field.input;
                }
            }
        });

        if (firstInvalidField) {
            firstInvalidField.focus();
        }

        return isFormValid;
    }

    // =========================================
    // اعتبارسنجی هنگام تایپ و تغییر مقدار
    // =========================================

    verificationFields.forEach(field => {
        if (!field.input) return;

        field.input.addEventListener("input", () => {
            if (!verificationValidationStarted) return;

            validateVerificationField(field);
        });

        field.input.addEventListener("change", () => {
            if (!verificationValidationStarted) return;

            validateVerificationField(field);
        });

        field.input.addEventListener("blur", () => {
            if (!verificationValidationStarted) return;

            validateVerificationField(field);
        });
    });

    // تغییر تاریخ در ورودی مخفی میلادی
    verificationBirthDateGregorian?.addEventListener("change", () => {
        if (!verificationValidationStarted) return;

        const birthDateField = verificationFields.find(
            field => field.input === verificationBirthDate
        );

        if (birthDateField) {
            validateVerificationField(birthDateField);
        }
    });

    // =========================================
    // ارسال فرم احراز هویت
    // =========================================

    verificationForm?.addEventListener("submit", async event => {
        event.preventDefault();

        if (verificationBusy) return;

        clearVerificationFeedback();

        // از این مرحله به بعد خطاها هنگام تایپ نیز بررسی می‌شوند
        verificationValidationStarted = true;

        // بررسی هم‌زمان تمام ورودی‌ها
        const isFormValid = validateAllVerificationFields();

        if (!isFormValid) {
            return;
        }

        const firstName = verificationFirstName.value.trim();
        const lastName = verificationLastName.value.trim();

        const nationalCode = toEnglishDigits(
            verificationNationalCode.value
        ).replace(/\D/g, "");

        const jalaliBirthDate = verificationBirthDate.value.trim();

        const gregorianBirthDate =
            verificationBirthDateGregorian.value.trim();

        // جلوگیری از ارسال تکراری
        verificationBusy = true;

        if (submitVerificationBtn) {
            submitVerificationBtn.disabled = true;

            const label = submitVerificationBtn.querySelector(
                ".verification-submit-label"
            );

            const loading = submitVerificationBtn.querySelector(
                ".verification-submit-loading"
            );

            if (label) label.hidden = true;

            if (loading) {
                loading.hidden = false;
                loading.style.display = "inline-flex";
            }
        }

        try {
            // شبیه‌سازی بررسی خودکار اطلاعات
            setVerificationStatus("auto_checking");

            await new Promise(resolve => {
                window.setTimeout(resolve, 1200);
            });

            // نتیجه آزمایشی بررسی خودکار
            const trackingCode =
                "MJ-DEMO-" +
                Date.now().toString().slice(-8);

            setVerificationStatus(
                "manual_review",
                trackingCode
            );

            showVerificationFeedback(
                "اطلاعات با موفقیت ثبت شد و برای بررسی نهایی ارسال گردید.",
                "success"
            );

            // پاک کردن خطاهای فیلدها
            verificationFields.forEach(field => {
                showFieldError(field, "");
            });

            // پاک کردن اطلاعات حساس از فرم
            verificationNationalCode.value = "";
            verificationBirthDate.value = "";
            verificationBirthDateGregorian.value = "";

            // اجازه اعتبارسنجی مجدد در ارسال بعدی
            verificationValidationStarted = false;

            showNotification(
                "درخواست احراز هویت با موفقیت ثبت شد."
            );

        } catch (error) {
            console.error(
                "خطا در ارسال درخواست احراز هویت:",
                error
            );

            setVerificationStatus("unverified");

            showVerificationFeedback(
                "ثبت درخواست با خطا مواجه شد. لطفاً دوباره تلاش کن.",
                "error"
            );

        } finally {
            verificationBusy = false;

            if (submitVerificationBtn) {
                submitVerificationBtn.disabled = false;

                const label = submitVerificationBtn.querySelector(
                    ".verification-submit-label"
                );

                const loading = submitVerificationBtn.querySelector(
                    ".verification-submit-loading"
                );

                if (label) label.hidden = false;

                if (loading) {
                    loading.hidden = true;
                    loading.style.display = "";
                }
            }
        }
    });

    // =========================================
    // مقداردهی اولیه
    // =========================================

    if (sidebar) {
        sidebar.setAttribute(
            "aria-hidden",
            window.innerWidth >= 992 ? "false" : "true"
        );
    }

    openMenuButton?.setAttribute("aria-expanded", "false");

    renderUserInfo();
    renderRoles();

    if (!document.querySelector(".dashboard-panel.active")) {
        document.getElementById("panel-overview")?.classList.add("active");
    }

    const requestedPanel = new URLSearchParams(window.location.search).get("panel");
    if (requestedPanel === "verification") {
        showPanel("verification");
    }

    const savedVerificationState = getSavedVerificationState();

    setVerificationStatus(
        savedVerificationState?.status || "unverified",
        savedVerificationState?.trackingCode || ""
    );

});

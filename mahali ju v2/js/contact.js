(() => {
    'use strict';

    const form = document.getElementById('contactForm');
    if (!form) return;

    const nameInput = document.getElementById('contactName');
    const phoneInput = document.getElementById('contactPhone');
    const subjectInput = document.getElementById('contactSubject');
    const messageInput = document.getElementById('contactMessage');
    const submitButton = document.getElementById('contactSubmitBtn');
    const submitLabel = submitButton.querySelector('.contact-submit-label');
    const submitArrow = submitButton.querySelector('.contact-submit-arrow');
    const loader = submitButton.querySelector('.contact-submit-loader');
    const statusBox = document.getElementById('contactFormStatus');
    const charCount = document.getElementById('contactCharCount');

    let isSubmitting = false;

    const toEnglishDigits = (value) =>
        value.replace(/[۰-۹]/g, digit => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
             .replace(/[٠-٩]/g, digit => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)));

    const toPersianDigits = (value) =>
        String(value).replace(/\d/g, digit => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);

    function setError(input, errorId, message) {
        const error = document.getElementById(errorId);
        error.textContent = message;
        input.classList.toggle('is-invalid', Boolean(message));
        input.setAttribute('aria-invalid', String(Boolean(message)));
    }

    function clearStatus() {
        statusBox.hidden = true;
        statusBox.textContent = '';
        statusBox.className = 'contact-form-status';
    }

    function showStatus(message, type = 'info') {
        statusBox.textContent = message;
        statusBox.className = `contact-form-status status-${type}`;
        statusBox.hidden = false;
    }

    function setLoading(loading) {
        submitButton.disabled = loading;
        submitLabel.hidden = loading;
        submitArrow.hidden = loading;
        loader.hidden = !loading;
    }

    function validateForm() {
        let valid = true;

        const name = nameInput.value.trim();
        if (name.length < 2) {
            setError(nameInput, 'contactNameError', 'نام و نام خانوادگی را حداقل با دو حرف وارد کنید.');
            valid = false;
        } else {
            setError(nameInput, 'contactNameError', '');
        }

        const phone = toEnglishDigits(phoneInput.value).replace(/\D/g, '');
        phoneInput.value = toPersianDigits(phone);
        if (!/^09\d{9}$/.test(phone)) {
            setError(phoneInput, 'contactPhoneError', 'شماره موبایل معتبر وارد کنید؛ مثال: ۰۹۱۲۱۲۳۴۵۶۷');
            valid = false;
        } else {
            setError(phoneInput, 'contactPhoneError', '');
        }

        if (!subjectInput.value) {
            setError(subjectInput, 'contactSubjectError', 'موضوع پیام را انتخاب کنید.');
            valid = false;
        } else {
            setError(subjectInput, 'contactSubjectError', '');
        }

        const message = messageInput.value.trim();
        if (message.length < 10) {
            setError(messageInput, 'contactMessageError', 'متن پیام باید حداقل ۱۰ کاراکتر باشد.');
            valid = false;
        } else {
            setError(messageInput, 'contactMessageError', '');
        }

        return valid;
    }

    [nameInput, phoneInput, subjectInput, messageInput].forEach((input) => {
        input.addEventListener('input', () => {
            input.classList.remove('is-invalid');
            input.setAttribute('aria-invalid', 'false');
            const error = document.getElementById(`${input.id}Error`);
            if (error) error.textContent = '';
            clearStatus();
        });
        input.addEventListener('change', clearStatus);
    });

    messageInput.addEventListener('input', () => {
        charCount.textContent = toPersianDigits(messageInput.value.length);
    });

    phoneInput.addEventListener('input', () => {
        const digits = toEnglishDigits(phoneInput.value).replace(/\D/g, '').slice(0, 11);
        phoneInput.value = toPersianDigits(digits);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (isSubmitting) return;

        clearStatus();

        if (!validateForm()) {
            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) firstInvalid.focus();
            return;
        }

        /*
         * این صفحه در حال حاضر فقط فرانت‌اند است.
         * پس از پیاده‌سازی بک‌اند PHP، داده‌ها باید با fetch به endpoint تماس ارسال شوند.
         * عمداً پیام موفقیت یا ارسال ساختگی نمایش داده نمی‌شود.
         */
        isSubmitting = true;
        setLoading(true);

        window.setTimeout(() => {
            isSubmitting = false;
            setLoading(false);
            showStatus(
                'فرم از نظر اطلاعات معتبر است، اما هنوز به سامانه ارسال پیام متصل نشده است. پس از راه‌اندازی بک‌اند، ارسال پیام فعال خواهد شد.',
                'info'
            );
        }, 350);
    });
})();

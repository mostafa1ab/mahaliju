/* ========================================
   Mahali Ju - Demo authentication flow
   OTP is logged to the browser console only in this frontend demo.
======================================== */
(() => {
    'use strict';

    const CONFIG = {
        useMockAuth: true,
        otpLength: 6,
        otpExpirySeconds: 5 * 60,
        resendCooldownSeconds: 30,
        maxAttempts: 5,
        mockDelay: 650
    };

    const $ = (selector) => document.querySelector(selector);
    const phoneForm = $('#phoneForm');
    const otpForm = $('#otpForm');
    const profileForm = $('#profileForm');
    const authSuccess = $('#authSuccess');
    const loginModeBtn = $('#loginModeBtn');
    const registerModeBtn = $('#registerModeBtn');
    const phoneInput = $('#phoneNumber');
    const fullNameInput = $('#fullName');
    const otpInput = $('#otpCode');
    const alertBox = $('#authAlert');
    const authSuccessLink = $('#authSuccessLink');
    const AUTH_STORAGE_KEY = 'mahaliJuDemoAuthenticated';

    if (!phoneForm || !otpForm || !profileForm || !authSuccess) return;

    let mode = 'login';
    let currentPhone = '';
    let currentOtp = '';
    let otpExpiresAt = 0;
    let resendAvailableAt = 0;
    let attempts = 0;
    let timerInterval = null;
    let busy = false;

    const toEnglishDigits = (value) => String(value).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
    const toPersianDigits = (value) => String(value).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
    const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));

    function completeDemoLogin() {
        try {
            localStorage.setItem(AUTH_STORAGE_KEY, 'true');
        } catch (error) {
            console.warn('ذخیره وضعیت ورود آزمایشی ممکن نشد:', error);
        }

        const returnUrl = new URLSearchParams(window.location.search).get('return');
        if (authSuccessLink) {
            // فقط مسیرهای داخلی همین سایت پذیرفته می‌شوند.
            authSuccessLink.href = returnUrl && returnUrl.startsWith('/') && !returnUrl.startsWith('//')
                ? returnUrl
                : 'dashboard.html';
        }
    }

    function showAlert(message, type = 'error') {
        alertBox.textContent = message;
        alertBox.className = `auth-alert ${type}`;
        alertBox.hidden = false;
    }

    function clearAlert() {
        alertBox.hidden = true;
        alertBox.textContent = '';
        alertBox.className = 'auth-alert';
    }

    function showStep(step) {
        phoneForm.hidden = step !== 'phone';
        otpForm.hidden = step !== 'otp';
        profileForm.hidden = step !== 'profile';
        authSuccess.hidden = step !== 'success';
        clearAlert();
        if (step === 'phone') phoneInput.focus();
        if (step === 'otp') otpInput.focus();
        if (step === 'profile') $('#verifiedFullName').focus();
    }

    function setMode(nextMode) {
        mode = nextMode;
        const isRegister = mode === 'register';
        loginModeBtn.classList.toggle('active', !isRegister);
        registerModeBtn.classList.toggle('active', isRegister);
        loginModeBtn.setAttribute('aria-selected', String(!isRegister));
        registerModeBtn.setAttribute('aria-selected', String(isRegister));
        $('#nameField').hidden = !isRegister;
        fullNameInput.required = isRegister;
        $('#authTitle').textContent = isRegister ? 'ساخت حساب کاربری' : 'ورود به محلی‌جو';
        $('#authSubtitle').textContent = isRegister ? 'برای ساخت حساب، اطلاعات زیر را وارد کنید.' : 'برای ورود، شماره موبایل خود را وارد کنید.';
        $('#sendCodeBtn .btn-label').textContent = isRegister ? 'دریافت کد و ثبت‌نام' : 'دریافت کد تأیید';
        $('#phoneError').textContent = '';
        $('#nameError').textContent = '';
        clearAlert();
    }

    function normalizePhone(value) {
        let phone = toEnglishDigits(value).replace(/\D/g, '');
        if (phone.startsWith('0098')) phone = `0${phone.slice(4)}`;
        else if (phone.startsWith('98') && phone.length === 12) phone = `0${phone.slice(2)}`;
        return phone;
    }

    function validatePhone() {
        const phone = normalizePhone(phoneInput.value);
        phoneInput.value = toPersianDigits(phone);
        const valid = /^09\d{9}$/.test(phone);
        $('#phoneError').textContent = valid ? '' : 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم داشته باشد.';
        return valid ? phone : null;
    }

    function setButtonLoading(button, loading) {
        button.disabled = loading;
        const label = button.querySelector('.btn-label');
        const loader = button.querySelector('.btn-loading');
        const icon = button.querySelector(':scope > i');
        if (label) label.hidden = loading;
        if (loader) loader.hidden = !loading;
        if (icon) icon.hidden = loading;
    }

    function generateOtp() {
        return String(Math.floor(100000 + Math.random() * 900000));
    }

    function logDemoCode() {
        console.group('%cمحلی‌جو | کد تأیید آزمایشی', 'color:#2563eb;font-weight:bold;font-size:14px');
        console.info(`شماره موبایل: ${currentPhone}`);
        console.info(`کد تأیید آزمایشی: %c${currentOtp}`, 'color:#16a34a;font-size:18px;font-weight:bold;letter-spacing:3px');
        console.info('این کد فقط برای تست فرانت‌اند است و پیامک واقعی ارسال نشده است.');
        console.groupEnd();
    }

    function startCountdown() {
        clearInterval(timerInterval);
        const update = () => {
            const now = Date.now();
            const otpRemaining = Math.max(0, Math.ceil((otpExpiresAt - now) / 1000));
            const resendRemaining = Math.max(0, Math.ceil((resendAvailableAt - now) / 1000));
            const minutes = String(Math.floor(otpRemaining / 60)).padStart(2, '0');
            const seconds = String(otpRemaining % 60).padStart(2, '0');
            $('#otpTimer').textContent = otpRemaining > 0 ? `اعتبار کد: ${toPersianDigits(`${minutes}:${seconds}`)}` : 'کد تأیید منقضی شده است';
            $('#resendCodeBtn').disabled = resendRemaining > 0 || busy;
            $('#resendCodeBtn').textContent = resendRemaining > 0 ? `ارسال مجدد (${toPersianDigits(resendRemaining)} ثانیه)` : 'ارسال مجدد کد';
            if (otpRemaining === 0 && resendRemaining === 0) clearInterval(timerInterval);
        };
        update();
        timerInterval = setInterval(update, 1000);
    }

    async function issueOtp(isResend = false) {
        if (busy) return;
        busy = true;
        const button = isResend ? $('#resendCodeBtn') : $('#sendCodeBtn');
        if (!isResend) setButtonLoading(button, true);
        else button.disabled = true;
        clearAlert();
        try {
            await sleep(CONFIG.mockDelay);
            currentOtp = generateOtp();
            otpExpiresAt = Date.now() + CONFIG.otpExpirySeconds * 1000;
            resendAvailableAt = Date.now() + CONFIG.resendCooldownSeconds * 1000;
            attempts = 0;
            otpInput.value = '';
            $('#otpError').textContent = '';
            $('#maskedPhone').textContent = toPersianDigits(`${currentPhone.slice(0, 4)}***${currentPhone.slice(-4)}`);
            logDemoCode();
            if (!isResend) showStep('otp');
            else showAlert('کد آزمایشی جدید تولید شد. کنسول مرورگر را بررسی کنید.', 'success');
            startCountdown();
        } catch (error) {
            console.error('خطا در تولید کد آزمایشی:', error);
            showAlert('در حال حاضر امکان تولید کد وجود ندارد. دوباره تلاش کنید.');
        } finally {
            busy = false;
            if (!isResend) setButtonLoading(button, false);
            else startCountdown();
        }
    }

    loginModeBtn.addEventListener('click', () => setMode('login'));
    registerModeBtn.addEventListener('click', () => setMode('register'));

    phoneInput.addEventListener('input', () => {
        const cleaned = toEnglishDigits(phoneInput.value).replace(/\D/g, '').slice(0, 11);
        phoneInput.value = toPersianDigits(cleaned);
        $('#phoneError').textContent = '';
    });

    phoneForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        const phone = validatePhone();
        if (!phone) return;
        if (mode === 'register' && fullNameInput.value.trim().length < 2) {
            $('#nameError').textContent = 'لطفاً نام و نام خانوادگی خود را وارد کنید.';
            fullNameInput.focus();
            return;
        }
        currentPhone = phone;
        await issueOtp(false);
    });

    $('#editPhoneBtn').addEventListener('click', () => {
        clearInterval(timerInterval);
        currentOtp = '';
        showStep('phone');
    });

    $('#resendCodeBtn').addEventListener('click', async () => {
        if (Date.now() < resendAvailableAt || busy) return;
        await issueOtp(true);
    });

    otpInput.addEventListener('input', () => {
        otpInput.value = toEnglishDigits(otpInput.value).replace(/\D/g, '').slice(0, CONFIG.otpLength);
        $('#otpError').textContent = '';
    });

    otpForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        const enteredCode = toEnglishDigits(otpInput.value).trim();
        if (Date.now() > otpExpiresAt) {
            $('#otpError').textContent = 'کد تأیید منقضی شده است. کد جدید دریافت کنید.';
            return;
        }
        if (!/^\d{6}$/.test(enteredCode)) {
            $('#otpError').textContent = 'کد تأیید باید ۶ رقم باشد.';
            return;
        }
        if (attempts >= CONFIG.maxAttempts) {
            $('#otpError').textContent = 'تعداد تلاش‌های ناموفق بیش از حد مجاز است. کد جدید دریافت کنید.';
            return;
        }
        busy = true;
        const button = $('#verifyCodeBtn');
        setButtonLoading(button, true);
        await sleep(CONFIG.mockDelay);
        busy = false;
        setButtonLoading(button, false);
        if (enteredCode !== currentOtp) {
            attempts += 1;
            const remaining = CONFIG.maxAttempts - attempts;
            $('#otpError').textContent = remaining > 0 ? `کد واردشده صحیح نیست. ${toPersianDigits(remaining)} فرصت دیگر دارید.` : 'تعداد تلاش‌های ناموفق به پایان رسید. کد جدید دریافت کنید.';
            return;
        }
        clearInterval(timerInterval);
        if (mode === 'register') {
            $('#verifiedFullName').value = fullNameInput.value.trim();
            showStep('profile');
        } else {
            completeDemoLogin();
            $('#successTitle').textContent = 'ورود آزمایشی موفق بود';
            $('#successMessage').textContent = 'شماره موبایل شما در محیط آزمایشی تأیید شد.';
            showStep('success');
        }
    });

    profileForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        const name = $('#verifiedFullName').value.trim();
        if (name.length < 2) {
            $('#verifiedNameError').textContent = 'نام و نام خانوادگی را وارد کنید.';
            return;
        }
        busy = true;
        const button = $('#completeRegisterBtn');
        setButtonLoading(button, true);
        await sleep(CONFIG.mockDelay);
        busy = false;
        setButtonLoading(button, false);
        completeDemoLogin();
        $('#successTitle').textContent = 'ثبت‌نام آزمایشی کامل شد';
        $('#successMessage').textContent = `${name} عزیز، حساب آزمایشی شما با شماره ${toPersianDigits(currentPhone)} ایجاد شد.`;
        showStep('success');
    });

    // This page intentionally runs in demo mode. Real OTP delivery and authentication
    // must be implemented server-side before production deployment.
    if (!CONFIG.useMockAuth) {
        console.warn('حالت احراز هویت واقعی هنوز پیاده‌سازی نشده است.');
    }
})();

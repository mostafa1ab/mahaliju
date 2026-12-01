<main class="error-page">
    <div class="container">
        <section class="error-panel" aria-labelledby="error-title">
            <div class="error-illustration" aria-hidden="true">
                <span class="error-number">404</span>

                <svg class="error-map" viewBox="0 0 320 230" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path class="map-line" d="M28 178C66 139 84 193 125 151C164 111 174 164 211 119C234 91 257 103 292 66" />
                    <path class="map-line map-line-secondary" d="M34 58C75 89 90 34 132 68C165 94 189 39 223 55" />
                    <circle cx="54" cy="178" r="8" class="map-dot" />
                    <circle cx="286" cy="68" r="8" class="map-dot" />
                    <path class="pin-shadow" d="M157 177C157 177 111 127 111 91C111 63 133 41 160 41C187 41 209 63 209 91C209 127 163 177 163 177L160 181L157 177Z" />
                    <circle cx="160" cy="91" r="25" class="pin-center" />
                    <path class="pin-question" d="M151 84C152 77 157 73 164 74C171 75 175 80 174 86C173 92 166 94 162 99V103" />
                    <circle cx="162" cy="113" r="2.8" class="pin-question-dot" />
                    <path class="sparkle" d="M260 143V163M250 153H270M75 34V48M68 41H82" />
                </svg>
            </div>

            <div class="error-content">
                <span class="error-label">خطای ۴۰۴</span>
                <h1 id="error-title">صفحه‌ای که دنبالش هستی پیدا نشد!</h1>
                <p>
                    ممکن است آدرس را اشتباه وارد کرده باشی یا این صفحه حذف شده
                    و آدرس آن تغییر کرده باشد.
                </p>

                <a class="error-home-link" href="<?= htmlspecialchars(Link, ENT_QUOTES, 'UTF-8') ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z" />
                    </svg>
                    بازگشت به صفحه اصلی محلی‌جو
                </a>

                <span class="error-hint">از صفحه اصلی می‌توانی جست‌وجوی کسب‌وکارها را ادامه بدهی.</span>
            </div>
        </section>
    </div>
</main>

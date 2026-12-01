
<!-- Business Listing -->
<section class="business-list-section">

    <div class="container">

        <!-- Section Heading -->
        <div class="business-list-heading">

            <div>
                <h2>همه کسب‌وکارها</h2>
                <p>کسب‌وکار موردنظرتان را پیدا کنید.</p>
            </div>

        </div>


        <!-- Search and Filters -->
        <div class="business-toolbar">

            <form class="business-search" id="businessSearchForm" role="search">

                <i class="bi bi-search"></i>

                <input type="search"
                       id="businessSearchInput"
                       placeholder="نام کسب‌وکار، خدمت یا محدوده موردنظر..."
                       aria-label="جستجو در کسب‌وکارها"
                       maxlength="100">

                <button type="submit">
                    جستجو
                </button>

            </form>


            <div class="business-toolbar-actions">

                <!-- Filter Button -->
                <button class="btn btn-outline-secondary filter-toggle-btn"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#businessFilters"
                        aria-controls="businessFilters">

                    <i class="bi bi-sliders"></i>
                    فیلترها

                </button>


                <!-- Sorting -->
                <div class="business-sort">

                    <label for="businessSort">
                        مرتب‌سازی:
                    </label>

                    <select id="businessSort" class="form-select">

                        <option value="newest">جدیدترین</option>
                        <option value="oldest">قدیمی‌ترین</option>
                        <option value="rating">بالاترین امتیاز</option>

                    </select>

                </div>

            </div>

        </div>


        <!-- Active Filters -->
        <div class="active-filters" id="activeFilters">

                    <span class="active-filters-label">
                        فیلترهای فعال:
                    </span>

            <button type="button" class="filter-chip" id="clearAllFilters">
                حذف همه فیلترها
                <i class="bi bi-x"></i>
            </button>

        </div>


        <!-- Business Cards -->
        <div class="business-grid"
             id="businessGrid"
             data-api-url="<?= htmlspecialchars(URL2 . 'business', ENT_QUOTES, 'UTF-8') ?>"
             data-business-base-url="<?= htmlspecialchars(URL2 . 'business/', ENT_QUOTES, 'UTF-8') ?>"
             data-base-url="<?= htmlspecialchars(URL, ENT_QUOTES, 'UTF-8') ?>"
             data-category-id="<?= isset($_GET['category_id']) && is_scalar($_GET['category_id']) && ctype_digit((string) $_GET['category_id']) && (int) $_GET['category_id'] > 0 ? (int) $_GET['category_id'] : '' ?>">
        </div>

        <!-- نقطه فعال‌سازی بارگذاری دسته بعدی هنگام نزدیک‌شدن به انتهای فهرست -->
        <div class="business-scroll-trigger" id="businessScrollTrigger" aria-hidden="true"></div>

        <div class="business-list-end d-none" id="businessListEnd" role="status">
            همه کسب‌وکارهای این فهرست نمایش داده شدند.
        </div>


        <!-- Loading State -->
        <div class="business-loading d-none" id="businessLoading">

            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">در حال بارگذاری...</span>
            </div>

            <p>در حال دریافت اطلاعات کسب‌وکارها...</p>

        </div>


        <!-- Empty State -->
        <div class="business-empty d-none" id="businessEmpty">

            <i class="bi bi-search"></i>

            <h3>کسب‌وکاری پیدا نشد!</h3>

            <p>
                عبارت جستجو یا فیلترهای انتخاب‌شده را تغییر دهید.
            </p>

        </div>


        <!-- Error State -->
        <div class="business-error d-none" id="businessError">

            <i class="bi bi-exclamation-circle"></i>

            <h3>دریافت اطلاعات با مشکل مواجه شد.</h3>

            <p>لطفاً دوباره تلاش کنید.</p>

            <button class="btn btn-primary" id="retryBusinessLoad">
                تلاش مجدد
            </button>

        </div>




    </div>

</section>
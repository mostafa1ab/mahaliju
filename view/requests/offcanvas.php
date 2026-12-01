<div class="offcanvas offcanvas-end request-filters" tabindex="-1" id="requestFilters" aria-labelledby="requestFiltersTitle">
    <div class="offcanvas-header">
        <div><h5 class="offcanvas-title" id="requestFiltersTitle">فیلتر درخواست‌ها</h5><p>درخواست‌های مرتبط‌تر را پیدا کن.</p></div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="بستن" style="margin-left:0"></button>
    </div>
    <div class="offcanvas-body">
        <div class="request-filter-group">
            <h6>دسته‌بندی خدمات</h6>

            <label for="filterCategory" class="form-label">
                دسته‌بندی اصلی
            </label>

            <select class="form-select" id="filterCategory">
                <option value="">همه دسته‌بندی‌ها</option>
                <option value="home">خدمات ساختمان و منزل</option>
                <option value="auto">خدمات خودرو</option>
                <option value="digital">کامپیوتر و خدمات دیجیتال</option>
                <option value="education">آموزش و تدریس</option>
                <option value="beauty">زیبایی و سلامت</option>
                <option value="other">سایر خدمات</option>
            </select>

            <label for="filterSubcategory" class="form-label mt-3">
                زیر‌دسته‌بندی
            </label>

            <select class="form-select" id="filterSubcategory" disabled>
                <option value="">ابتدا دسته‌بندی اصلی را انتخاب کن</option>
            </select>
        </div>
        <hr>
        <div class="request-filter-group">
            <h6>موقعیت جغرافیایی</h6>
            <label for="filterProvince" class="form-label">استان</label>
            <select class="form-select" id="filterProvince"><option value="">همه استان‌ها</option></select>
            <label for="filterCity" class="form-label mt-3">شهر</label>
            <select class="form-select" id="filterCity" disabled><option value="">همه شهرها</option></select>
        </div>
        <hr>
        <div class="request-filter-group">
            <h6>بودجه درخواست</h6>
            <div class="form-check"><input class="form-check-input" type="radio" name="requestBudget" id="budgetAll" value="" checked><label class="form-check-label" for="budgetAll">همه درخواست‌ها</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="requestBudget" id="budgetHas" value="has"><label class="form-check-label" for="budgetHas">دارای بودجه مشخص</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="requestBudget" id="budgetUnknown" value="unknown"><label class="form-check-label" for="budgetUnknown">توافقی / بدون بودجه</label></div>
        </div>
        <div class="request-filter-actions">
            <button type="button" class="btn btn-primary" id="applyRequestFilters" data-bs-dismiss="offcanvas">اعمال فیلترها</button>
            <button type="button" class="btn btn-outline-secondary" id="resetRequestFilters">پاک کردن فیلترها</button>
        </div>
    </div>
</div>

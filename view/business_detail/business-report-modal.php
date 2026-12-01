<?php
$reportBusinessId = (string) ($business['id'] ?? '');
$reportBusinessName = htmlspecialchars((string) ($business['name'] ?? 'این کسب‌وکار'), ENT_QUOTES, 'UTF-8');
?>
<div class="business-report-modal" id="businessReportModal" hidden>
    <div class="business-report-backdrop" data-report-close></div>
    <section class="business-report-dialog"
             role="dialog"
             aria-modal="true"
             aria-labelledby="businessReportTitle"
             aria-describedby="businessReportDescription"
             tabindex="-1">
        <button type="button" class="business-report-close" aria-label="بستن پنجره" data-report-close>
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>

        <div class="business-report-heading-icon" aria-hidden="true">
            <i class="bi bi-flag"></i>
        </div>
        <h2 id="businessReportTitle">گزارش این کسب‌وکار</h2>
        <p id="businessReportDescription" class="business-report-description">
            اگر اطلاعات این کسب‌وکار نادرست یا فعالیت آن مشکوک است، موضوع را به ما اطلاع دهید.
        </p>
        <p class="business-report-target">
            <i class="bi bi-shop" aria-hidden="true"></i>
            <span><?= $reportBusinessName ?></span>
        </p>

        <form id="businessReportForm" data-business-id="<?= htmlspecialchars($reportBusinessId, ENT_QUOTES, 'UTF-8') ?>">
            <fieldset class="business-report-reasons" disabled>
                <legend>دلیل گزارش را انتخاب کنید</legend>
                <div class="business-report-reasons-grid">
                    <label class="business-report-reason">
                        <input type="radio" name="report_reason" value="incorrect_information">
                        <span class="business-report-reason-card"><i class="bi bi-info-circle"></i><span>اطلاعات نادرست</span></span>
                    </label>
                    <label class="business-report-reason">
                        <input type="radio" name="report_reason" value="invalid_business">
                        <span class="business-report-reason-card"><i class="bi bi-shop-window"></i><span>کسب‌وکار نامعتبر</span></span>
                    </label>
                    <label class="business-report-reason">
                        <input type="radio" name="report_reason" value="wrong_contact">
                        <span class="business-report-reason-card"><i class="bi bi-telephone-x"></i><span>اطلاعات تماس اشتباه</span></span>
                    </label>
                    <label class="business-report-reason">
                        <input type="radio" name="report_reason" value="fraud">
                        <span class="business-report-reason-card"><i class="bi bi-shield-exclamation"></i><span>کلاهبرداری یا سوءاستفاده</span></span>
                    </label>
                    <label class="business-report-reason">
                        <input type="radio" name="report_reason" value="prohibited_content">
                        <span class="business-report-reason-card"><i class="bi bi-exclamation-octagon"></i><span>محتوای غیرمجاز</span></span>
                    </label>
                    <label class="business-report-reason">
                        <input type="radio" name="report_reason" value="other">
                        <span class="business-report-reason-card"><i class="bi bi-three-dots"></i><span>سایر موارد</span></span>
                    </label>
                </div>
            </fieldset>

            <label class="business-report-details-label" for="businessReportDetails">توضیحات تکمیلی <span>(اختیاری)</span></label>
            <textarea id="businessReportDetails" name="details" rows="3" maxlength="1500"
                      placeholder="اگر توضیح بیشتری دارید، اینجا بنویسید..." disabled></textarea>

            <div class="business-report-notice" role="status">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>گزارش‌ها پس از ثبت توسط تیم محلی‌جو بررسی می‌شوند. ثبت گزارش به‌معنای تأیید تخلف نیست.</span>
            </div>
            <div class="business-report-auth-notice">
                <i class="bi bi-lock-fill" aria-hidden="true"></i>
                <span>ثبت گزارش پس از راه‌اندازی ورود و احراز هویت امن کاربران فعال می‌شود.</span>
            </div>
            <button type="submit" class="business-report-submit" disabled>
                <i class="bi bi-send" aria-hidden="true"></i>
                ارسال گزارش
            </button>
        </form>
    </section>
</div>

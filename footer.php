
<footer class="site-footer">

    <!-- Footer Top -->
    <div class="footer-top">
        <div class="container">

            <div class="footer-top-content">

                <!-- معرفی سایت -->
                <div class="footer-intro">

                    <span class="footer-intro-label">
                        راهنمای کسب‌وکارهای محلی
                    </span>

                    <h2>
                        محلی‌جو؛ راهی برای پیدا کردن خدمات و کسب‌وکارهای محلی
                    </h2>

                    <p>
                        در محلی‌جو می‌توانی کسب‌وکارهای شهر خودت را پیدا کنی،
                        با خدمات محلی آشنا شوی و برای انجام کارهایت
                        با متخصصان ارتباط بگیری.
                    </p>

                </div>


                <!-- لوگو -->
                <a href="/" class="footer-main-logo"
                   aria-label="صفحه اصلی محلی‌جو">

                    <img
                        src="<?= URL ?>logo/logo.png"
                        alt="لوگوی محلی‌جو"
                        loading="lazy"
                    >

                </a>

            </div>

        </div>
    </div>


    <!-- Footer Main -->
    <div class="footer-main">
        <div class="container">

            <div class="footer-grid">

                <!-- ستون اول: دسترسی سریع -->
                <nav class="footer-column" aria-label="دسترسی سریع">

                    <h3>دسترسی سریع</h3>

                    <ul>
                        <li>
                            <a href="<?= Link ?>">صفحه اصلی</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>businesses">معرفی کسب‌وکارها</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>categories">دسته‌بندی مشاغل</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>service-requests">درخواست‌های خدمات</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>about">درباره محلی‌جو</a>
                        </li>
                    </ul>

                </nav>


                <!-- ستون دوم: دسته‌بندی‌ها -->
                <nav class="footer-column" aria-label="دسته‌بندی مشاغل">

                    <h3>دسته‌بندی مشاغل</h3>

                    <ul>
                        <li>
                            <a href="<?= Link ?>category/restaurants">رستوران و کافه</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>category/shops">فروشگاه‌ها</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>category/technical-services">خدمات فنی</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>category/beauty">زیبایی و آرایش</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>category/health">پزشکی و سلامت</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>category/education">آموزش</a>
                        </li>
                    </ul>

                </nav>


                <!-- ستون سوم: ویژه کسب‌وکارها -->
                <nav class="footer-column" aria-label="خدمات کسب‌وکارها">

                    <h3>ویژه کسب‌وکارها</h3>

                    <ul>
                        <li>
                            <a href="<?= Link ?>register-business">ثبت کسب‌وکار جدید</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>advertising">تبلیغات در محلی‌جو</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>business-guide">راهنمای معرفی کسب‌وکار</a>
                        </li>

                        <li>
                            <a href="<?= Link ?>service-requests">مشاهده درخواست‌های خدمات</a>
                        </li>
                    </ul>

                </nav>


                <!-- ستون چهارم: ارتباط با ما -->
                <div class="footer-column footer-contact">

                    <h3>ارتباط با محلی‌جو</h3>

                    <p>
                        پیشنهاد، انتقاد یا سوالی داری؟
                        خوشحال می‌شویم با ما در ارتباط باشی.
                    </p>

                    <a href="<?= Link ?>contact" class="footer-contact-link">
                        تماس با ما
                        <span>←</span>
                    </a>

                    <!-- شبکه‌های اجتماعی -->
                    <div class="footer-social">

                        <a href="https://instagram.com/yourpage"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="اینستاگرام محلی‌جو">

                            <i class="bi bi-instagram"></i>

                        </a>

                        <a href="https://t.me/yourpage"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="تلگرام محلی‌جو">

                            <i class="bi bi-telegram"></i>

                        </a>

                    </div>

                </div>

            </div>


            <!-- Footer Bottom -->
            <div class="footer-bottom">

                <div class="footer-copyright">
                    <p>
                        © تمامی حقوق این وب‌سایت برای محلی‌جو محفوظ است.
                    </p>
                </div>

                <nav class="footer-legal" aria-label="لینک‌های حقوقی">

                    <a href="<?= Link ?>terms">قوانین و مقررات</a>

                    <a href="<?= Link ?>privacy">حریم خصوصی</a>

                    <a href="<?= Link ?>contact">پشتیبانی</a>

                </nav>

            </div>

        </div>
    </div>

</footer>


</body>
</html>
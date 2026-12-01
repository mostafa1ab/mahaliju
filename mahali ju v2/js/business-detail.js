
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


//گالری

/* =========================
   Business Gallery
========================= */

const gallery = document.getElementById("businessGallery");

const galleryModal = document.getElementById("businessGalleryModal");

if (gallery && galleryModal) {

    // تمام تصاویر کسب‌وکار
    const galleryImages = [

        {
            src: "assest/images/img1.jpg",
            alt: "فضای داخلی کافه ویونا"
        },

        {
            src: "assest/images/img2.png",
            alt: "محیط کافه ویونا"
        },

        {
            src: "assest/images/img3.jpg",
            alt: "نوشیدنی‌های کافه ویونا"
        },

        {
            src: "assest/images/img4.jpg",
            alt: "فضای نشستن کافه ویونا"
        },

        {
            src: "assest/images/img5.jpg",
            alt: "نمایی از کافه ویونا"
        },

        {
            src: "assest/images/img6.jpg",
            alt: "بخش دیگری از کافه ویونا"
        }

    ];


    const maxVisibleImages = 5;

    const modalImage = document.getElementById("galleryModalImage");
    const counter = document.getElementById("galleryCounter");

    const prevButton = document.getElementById("galleryPrev");
    const nextButton = document.getElementById("galleryNext");

    let currentIndex = 0;


    /* =========================
       Create Gallery Images
    ========================= */

    function createGallery() {

        gallery.innerHTML = "";

        const visibleImages = galleryImages.slice(0, maxVisibleImages);

        visibleImages.forEach((image, index) => {

            const button = document.createElement("button");

            button.type = "button";
            button.className = "gallery-image";

            button.dataset.index = index;

            if (index === 0) {
                button.classList.add("gallery-image-main");
            }

            if (index === maxVisibleImages - 1) {
                button.classList.add("gallery-image-last");
            }

            const img = document.createElement("img");

            img.src = image.src;
            img.alt = image.alt;
            img.loading = index === 0 ? "eager" : "lazy";

            button.appendChild(img);


            // Overlay برای تصویر اول
            if (index === 0) {

                const overlay = document.createElement("span");

                overlay.className = "gallery-image-overlay";
                overlay.textContent = "مشاهده تصویر";

                button.appendChild(overlay);
            }


            // Overlay تصویر پنجم، در صورت وجود تصاویر بیشتر
            if (
                index === maxVisibleImages - 1 &&
                galleryImages.length > maxVisibleImages
            ) {

                const overlay = document.createElement("span");

                overlay.className = "gallery-more-overlay";

                overlay.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="26"
                         height="26"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                        <path d="M8 12h8"></path>
                        <path d="M12 8v8"></path>

                    </svg>

                    <span>مشاهده همه تصاویر</span>
                `;

                button.appendChild(overlay);
            }

            gallery.appendChild(button);

        });

    }


    /* =========================
       Show Modal Image
    ========================= */

    function showGalleryImage(index) {

        if (galleryImages.length === 0) return;

        currentIndex = (index + galleryImages.length) % galleryImages.length;

        const selectedImage = galleryImages[currentIndex];

        modalImage.style.opacity = "0";

        modalImage.onload = () => {
            modalImage.style.opacity = "1";
        };

        modalImage.onerror = () => {
            modalImage.style.opacity = "1";
            modalImage.alt = "بارگذاری تصویر با خطا مواجه شد";
        };

        modalImage.src = selectedImage.src;
        modalImage.alt = selectedImage.alt;

        counter.textContent = `${currentIndex + 1} / ${galleryImages.length}`;
    }


    /* =========================
       Open Gallery Modal
    ========================= */

    gallery.addEventListener("click", function(event) {

        const clickedImage = event.target.closest(".gallery-image");

        if (!clickedImage) return;

        const index = Number(clickedImage.dataset.index);

        showGalleryImage(index);

        const modal = bootstrap.Modal.getOrCreateInstance(galleryModal);

        modal.show();

    });


    /* =========================
       Previous Image
    ========================= */

    prevButton.addEventListener("click", function() {

        showGalleryImage(currentIndex - 1);

    });


    /* =========================
       Next Image
    ========================= */

    nextButton.addEventListener("click", function() {

        showGalleryImage(currentIndex + 1);

    });


    /* =========================
       Keyboard Navigation
    ========================= */

    document.addEventListener("keydown", function(event) {

        if (!galleryModal.classList.contains("show")) return;

        if (event.key === "ArrowRight") {
            showGalleryImage(currentIndex - 1);
        }

        if (event.key === "ArrowLeft") {
            showGalleryImage(currentIndex + 1);
        }

    });


    // ساخت گالری
    createGallery();

}


//comments

/* =========================
   Business Reviews
========================= */

const openReviewForm = document.getElementById("openReviewForm");
const closeReviewForm = document.getElementById("closeReviewForm");
const reviewForm = document.getElementById("reviewForm");

const ratingButtons = document.querySelectorAll(
    "#reviewRatingInput button"
);

const selectedRating = document.getElementById("selectedRating");
const reviewText = document.getElementById("reviewText");

const reviewFormMessage = document.getElementById("reviewFormMessage");

const reviewsList = document.getElementById("reviewsList");
const reviewSort = document.getElementById("reviewSort");
const showMoreReviews = document.getElementById("showMoreReviews");


// Open form
openReviewForm.addEventListener("click", function () {
    reviewForm.hidden = false;
    reviewForm.scrollIntoView({
        behavior: "smooth",
        block: "center"
    });
});


// Close form
closeReviewForm.addEventListener("click", function () {
    reviewForm.hidden = true;
});


// Select rating
ratingButtons.forEach(button => {

    button.addEventListener("click", function () {

        const rating = Number(this.dataset.rating);

        selectedRating.value = rating;

        ratingButtons.forEach(item => {
            item.classList.toggle(
                "active",
                Number(item.dataset.rating) <= rating
            );
        });

    });

});


// Sort reviews
reviewSort.addEventListener("change", function () {

    const reviews = [...reviewsList.querySelectorAll(".review-item")];

    reviews.sort((a, b) => {

        if (this.value === "highest") {
            return Number(b.dataset.rating) - Number(a.dataset.rating);
        }

        if (this.value === "lowest") {
            return Number(a.dataset.rating) - Number(b.dataset.rating);
        }

        return Number(a.dataset.date) - Number(b.dataset.date);

    });

    reviews.forEach(review => {
        reviewsList.appendChild(review);
    });

});


// Show more reviews
const initialReviewCount = 3;
let showAllReviews = false;

function updateReviewVisibility() {

    const reviews = reviewsList.querySelectorAll(".review-item");

    reviews.forEach((review, index) => {
        review.hidden = !showAllReviews && index >= initialReviewCount;
    });

    showMoreReviews.hidden = reviews.length <= initialReviewCount;

    showMoreReviews.innerHTML = showAllReviews
        ? 'نمایش کمتر <span>↑</span>'
        : 'مشاهده همه نظرات <span>←</span>';

}

showMoreReviews.addEventListener("click", function () {

    showAllReviews = !showAllReviews;

    updateReviewVisibility();

});


// Demo form validation
reviewForm.addEventListener("submit", function (event) {

    event.preventDefault();

    const rating = Number(selectedRating.value);
    const text = reviewText.value.trim();

    if (rating === 0) {
        reviewFormMessage.textContent = "لطفاً امتیاز خود را انتخاب کنید.";
        return;
    }

    if (text.length < 5) {
        reviewFormMessage.textContent = "متن نظر باید حداقل ۵ کاراکتر باشد.";
        return;
    }

    reviewFormMessage.textContent =
        "ظاهر فرم آماده است؛ برای ثبت واقعی نظر باید آن را به سرور متصل کنیم.";

});


// Initial state
updateReviewVisibility();




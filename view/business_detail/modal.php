<!-- Gallery Modal -->
<div class="modal fade"
     id="businessGalleryModal"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content gallery-modal-content">

            <!-- Close Button -->
            <button type="button"
                    class="gallery-modal-close"
                    data-bs-dismiss="modal"
                    aria-label="بستن">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="22"
                     height="22"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>

                </svg>

            </button>


            <!-- Image Viewer -->
            <div class="gallery-viewer">

                <!-- Previous -->
                <button type="button"
                        class="gallery-nav gallery-prev"
                        id="galleryPrev"
                        aria-label="تصویر قبلی">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="24"
                         height="24"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="m15 18-6-6 6-6"></path>

                    </svg>

                </button>


                <!-- Main Image -->
                <img src=""
                     alt=""
                     id="galleryModalImage"
                     class="gallery-modal-image">


                <!-- Next -->
                <button type="button"
                        class="gallery-nav gallery-next"
                        id="galleryNext"
                        aria-label="تصویر بعدی">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="24"
                         height="24"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="m9 18 6-6-6-6"></path>

                    </svg>

                </button>

            </div>


            <!-- Image Counter -->
            <div class="gallery-counter" id="galleryCounter">
                1 / 1
            </div>

        </div>

    </div>

</div>
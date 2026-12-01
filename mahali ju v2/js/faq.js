
const questions = document.querySelectorAll(".faq-question");

questions.forEach(function(question) {

    question.addEventListener("click", function() {
        const currentItem = question.parentElement;
        const currentAnswer = currentItem.querySelector(".faq-answer");
        document.querySelectorAll(".faq-item").forEach(function(item) {
            if (item !== currentItem) {
                item.classList.remove("active");
                item.querySelector(".faq-answer").style.maxHeight = null;
            }
        });
        currentItem.classList.toggle("active");
        if (currentItem.classList.contains("active")) {
            currentAnswer.style.maxHeight = currentAnswer.scrollHeight + "px";
        } else {
            currentAnswer.style.maxHeight = null;
        }
    });

});

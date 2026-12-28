
// ===================================
// DEMS - JavaScript
// ===================================

document.addEventListener("DOMContentLoaded", function () {

    // 1. Smooth scrolling for section links
    const sectionLinks = document.querySelectorAll(
        'a[href^="#"]'
    );

    sectionLinks.forEach(function (link) {

        link.addEventListener("click", function (event) {

            const targetId = link.getAttribute("href");

            if (!targetId || targetId === "#") {
                return;
            }

            const targetSection = document.querySelector(targetId);

            if (targetSection) {
                event.preventDefault();

                targetSection.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }
        });

    });

    // 2. Reveal event cards while scrolling
    const eventCards = document.querySelectorAll(".event-card");

    if ("IntersectionObserver" in window) {

        const observer = new IntersectionObserver(
            function (entries, currentObserver) {

                entries.forEach(function (entry) {

                    if (entry.isIntersecting) {
                        entry.target.classList.add("show");
                        currentObserver.unobserve(entry.target);
                    }

                });

            },
            {
                threshold: 0.15
            }
        );

        eventCards.forEach(function (card) {
            observer.observe(card);
        });

    } else {

        eventCards.forEach(function (card) {
            card.classList.add("show");
        });

    }

    // 3. Update footer year automatically
    const copyright = document.querySelector(".copyright");

    if (copyright) {
        const currentYear = new Date().getFullYear();

        copyright.textContent =
            "© " + currentYear +
            " DEMS. All rights reserved.";
    }

});
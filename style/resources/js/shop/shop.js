(function () {
    "use strict";

    const heroCta = document.getElementById("hero-cta");
    const heroFill = document.getElementById("hero-fill");

    if (heroCta && heroFill) {
        heroCta.addEventListener("mouseenter", function () {
            heroFill.style.transition = "transform 0.3s ease-out";
            heroFill.style.transform = "translateY(0)";
        });

        heroCta.addEventListener("mouseleave", function () {
            heroFill.style.transition = "transform 0.3s ease-out";
            heroFill.style.transform = "translateY(-100%)";
        });

        heroFill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (heroFill.style.transform === "translateY(-100%)") {
                heroFill.style.transition = "none";
                heroFill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        heroFill.style.transition = "";
                    });
                });
            }
        });
    }

    const buyBtn = document.getElementById("shop-buy-btn");
    const buyFill = document.getElementById("buy-fill");

    if (buyBtn && buyFill) {
        buyBtn.addEventListener("mouseenter", function () {
            buyFill.style.transition = "transform 0.3s ease-out";
            buyFill.style.transform = "translateY(0)";
        });

        buyBtn.addEventListener("mouseleave", function () {
            buyFill.style.transition = "transform 0.3s ease-out";
            buyFill.style.transform = "translateY(-100%)";
        });

        buyFill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (buyFill.style.transform === "translateY(-100%)") {
                buyFill.style.transition = "none";
                buyFill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        buyFill.style.transition = "";
                    });
                });
            }
        });
    }

    document.querySelectorAll(".category-btn").forEach(function (btn) {
        const fill = btn.querySelector(".category-fill");
        const icon = btn.querySelector("svg");

        if (!fill) return;

        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
            if (icon) icon.style.color = "white";
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
            if (icon) icon.style.color = "";
        });

        fill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (fill.style.transform === "translateY(-100%)") {
                fill.style.transition = "none";
                fill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        fill.style.transition = "";
                    });
                });
            }
        });
    });

    document.querySelectorAll(".cart-animated-btn").forEach(function (btn) {
        const fillWrapper = btn.querySelector(".cart-fill");
        const fill = fillWrapper ? fillWrapper : null;
        const text = btn.querySelector("span:last-child");

        if (!fill || !text) return;

        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
            text.style.color = "white";
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
            text.style.color = "white";
        });

        fill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (fill.style.transform === "translateY(-100%)") {
                fill.style.transition = "none";
                fill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        fill.style.transition = "";
                    });
                });
            }
        });
    });

    document.querySelectorAll(".buy-animated-btn").forEach(function (btn) {
        const fillWrapper = btn.querySelector(".buy-fill");
        const fill = fillWrapper ? fillWrapper : null;
        const text = btn.querySelector("span:last-child");

        if (!fill) return;

        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
            text.style.color = "white";
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
            text.style.color = "white";
        });

        fill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (fill.style.transform === "translateY(-100%)") {
                fill.style.transition = "none";
                fill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        fill.style.transition = "";
                    });
                });
            }
        });
    });

    document.querySelectorAll(".fill-animated-btn").forEach(function (btn) {
        const fill = btn.querySelector(".fill");

        if (!fill) return;

        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
        });

        fill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (fill.style.transform === "translateY(-100%)") {
                fill.style.transition = "none";
                fill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        fill.style.transition = "";
                    });
                });
            }
        });
    });
})();

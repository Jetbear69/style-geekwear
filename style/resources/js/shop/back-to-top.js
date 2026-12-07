(function () {
    "use strict";

    const btn = document.getElementById("shop-back-to-top");
    if (!btn) return;

    btn.addEventListener("click", function () {
        window.scrollTo({ top: 0, behavior: "smooth" });
    });

    function onScroll() {
        if (window.scrollY > 200) {
            btn.classList.remove("opacity-0", "pointer-events-none");
            btn.classList.add("opacity-100");
        } else {
            btn.classList.remove("opacity-100");
            btn.classList.add("opacity-0", "pointer-events-none");
        }
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
})();

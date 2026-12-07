(function () {
    "use strict";

    var modal = document.getElementById("size-guide-modal");
    var scroll =
        modal && modal.querySelector("[data-size-guide-scroll]");
    var accept =
        modal && modal.querySelector("[data-size-guide-accept]");
    var hint =
        modal && modal.querySelector("[data-size-guide-hint]");

    // Igual que los modales legales: hay que leer todo para poder cerrar.
    function updateAccept() {
        if (!accept) {
            return;
        }
        var done =
            !scroll ||
            scroll.scrollHeight -
                scroll.scrollTop -
                scroll.clientHeight <
                24;
        accept.disabled = !done;
        if (hint) {
            hint.textContent = done
                ? "Gracias por leer. Ya puedes cerrar."
                : "Lee hasta el final para cerrar.";
        }
    }

    function openSizeGuide() {
        if (!modal) {
            return;
        }
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        document.body.style.overflow = "hidden";
        if (scroll) {
            scroll.scrollTop = 0;
            updateAccept();
            scroll.onscroll = updateAccept;
        }
    }

    function closeSizeGuide() {
        if (!modal) {
            return;
        }
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.style.overflow = "";
    }

    document.addEventListener("click", function (event) {
        var opener = event.target.closest("[data-open-size-guide]");
        if (opener) {
            event.preventDefault();
            openSizeGuide();
            return;
        }

        // Cerrar con la X, el botón del pie o clic en el fondo oscuro.
        if (
            event.target === modal ||
            event.target.closest("[data-close-size-guide]")
        ) {
            closeSizeGuide();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeSizeGuide();
        }
    });
})();

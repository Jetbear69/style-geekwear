(function () {
    "use strict";

    var form = document.querySelector("[data-checkout-form]");
    if (!form) {
        return;
    }

    var waiting = document.getElementById("checkout-card-waiting");
    var errorBox = document.getElementById("checkout-card-error");
    var pollTimer = null;
    var pollStartedAt = 0;
    var maxWaitMs = 10 * 60 * 1000;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : "";
    }

    function setBusy(busy) {
        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = busy;
            button.setAttribute("aria-busy", busy ? "true" : "false");
        }
    }

    function showError(message, withOrdersLink) {
        if (!errorBox) {
            return;
        }

        errorBox.textContent = message;

        if (withOrdersLink && form.dataset.ordersUrl) {
            var link = document.createElement("a");
            link.href = form.dataset.ordersUrl;
            link.className = "ml-1 font-bold underline";
            link.textContent = "Ir a Mis pedidos";
            errorBox.appendChild(document.createTextNode(" "));
            errorBox.appendChild(link);
        }

        errorBox.classList.remove("hidden");
    }

    function stopPolling() {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function startPolling(statusUrl, resultUrl) {
        if (waiting) {
            waiting.classList.remove("hidden");
        }

        pollStartedAt = Date.now();

        pollTimer = window.setInterval(function () {
            if (Date.now() - pollStartedAt > maxWaitMs) {
                stopPolling();
                if (waiting) {
                    waiting.classList.add("hidden");
                }
                showError("El pago sigue pendiente.", true);
                return;
            }

            fetch(statusUrl, {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            })
                .then(function (response) {
                    return response.ok ? response.json() : null;
                })
                .then(function (data) {
                    if (!data) {
                        return;
                    }

                    if (data.approved) {
                        stopPolling();
                        window.location.assign(resultUrl || data.result_url);
                        return;
                    }

                    if (data.rejected) {
                        stopPolling();
                        if (waiting) {
                            waiting.classList.add("hidden");
                        }
                        showError("Mercado Pago rechazó el pago.", true);
                    }
                })
                .catch(function () {});
        }, 4000);
    }

    form.addEventListener("submit", function (event) {
        if (form.dataset.processing === "1") {
            event.preventDefault();
            return;
        }

        var selected = form.querySelector('input[name="payment"]:checked');

        if (!selected || selected.value !== "card") {
            // Yape, Plin y transferencia: se envían normalmente, pero se
            // bloquea un segundo envío (doble clic) mientras el navegador
            // navega a la confirmación.
            form.dataset.processing = "1";
            setBusy(true);
            return;
        }

        event.preventDefault();
        form.dataset.processing = "1";
        setBusy(true);
        stopPolling();

        if (errorBox) {
            errorBox.classList.add("hidden");
        }
        if (waiting) {
            waiting.classList.add("hidden");
        }

        var paymentWindow = window.open("about:blank", "_blank");

        if (paymentWindow) {
            paymentWindow.document.write(
                '<p style="font-family:sans-serif;padding:24px">Redirigiendo a Mercado Pago...</p>'
            );
        }

        fetch(form.action, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: new FormData(form),
        })
            .then(function (response) {
                return response
                    .json()
                    .catch(function () {
                        return {};
                    })
                    .then(function (data) {
                        if (!response.ok) {
                            throw new Error(data.message || "No se pudo iniciar el pago con Mercado Pago.");
                        }

                        return data;
                    });
            })
            .then(function (data) {
                if (!data.init_point) {
                    throw new Error("Mercado Pago no devolvió la URL de pago.");
                }

                if (paymentWindow) {
                    paymentWindow.location.replace(data.init_point);
                    startPolling(data.status_url, data.result_url);
                    return;
                }

                window.location.assign(data.init_point);
            })
            .catch(function (error) {
                form.dataset.processing = "";
                setBusy(false);

                if (paymentWindow) {
                    paymentWindow.close();
                }

                showError(error.message || "No se pudo iniciar el pago. Inténtalo de nuevo.");
            });
    });
})();

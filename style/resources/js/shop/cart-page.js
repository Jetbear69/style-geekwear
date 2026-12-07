import "./storage.js";

(function () {
    "use strict";

    const store = window.ShopStorage;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : "";
    }

    function money(value) {
        return "S/ " + Number(value || 0).toFixed(2);
    }

    // Efecto fill genérico (igual que Ver catálogo en Inicio).
    function attachFillEffect(btnId, fillId) {
        var btn = document.getElementById(btnId);
        var fill = document.getElementById(fillId);
        if (!btn || !fill) {
            return;
        }
        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
        });
        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
        });
        fill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") {
                return;
            }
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
    }

    attachFillEffect("cart-empty-cta", "cart-empty-fill");
    attachFillEffect("cart-page-checkout", "cart-page-checkout-fill");

    var itemsWrap = document.getElementById("cart-page-items");
    if (!itemsWrap) {
        renderRecents();
        return;
    }

    function refreshTotals() {
        fetch("/carrito/data", {
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
        })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                var subtotalEl = document.getElementById("cart-page-subtotal");
                var discountEl = document.getElementById("cart-page-discount");
                var totalEl = document.getElementById("cart-page-total");
                // El descuento vive en sesión; recargamos el resumen vía página
                // solo si el carrito quedó vacío tras una acción.
                var rows = itemsWrap.querySelectorAll("[data-cart-key]");
                if (rows.length === 0) {
                    window.location.reload();
                    return;
                }
                if (totalEl && typeof data.total !== "undefined") {
                    // Subtotal local = suma de líneas visibles (sin cupón).
                    var subtotal = 0;
                    rows.forEach(function (row) {
                        var line = row.querySelector("[data-line-total]");
                        if (line) {
                            var n =
                                parseFloat(
                                    line.textContent.replace(/[^0-9.]/g, ""),
                                ) || 0;
                            subtotal += n;
                        }
                    });
                    if (subtotalEl) {
                        subtotalEl.textContent = money(subtotal);
                    }
                    // El total con cupón lo recalcula el servidor al recargar.
                    if (window.refreshCart) {
                        window.refreshCart();
                    }
                }
            })
            .catch(function () {});
    }

    function setQty(key, qty) {
        fetch("/carrito/actualizar/" + encodeURIComponent(key), {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: JSON.stringify({ quantity: qty }),
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error("update failed");
                }
                return res.json();
            })
            .then(function () {
                // Recarga para revalidar stock, cupón y totales en servidor.
                window.location.reload();
            })
            .catch(function () {
                window.location.reload();
            });
    }

    itemsWrap.addEventListener("click", function (event) {
        var qtyBtn = event.target.closest(".cart-page-qty");
        if (qtyBtn) {
            var key = qtyBtn.getAttribute("data-key");
            var row = qtyBtn.closest("[data-cart-key]");
            var display = row ? row.querySelector("[data-qty-display]") : null;
            var wrap = qtyBtn.closest("[data-max-stock]");
            var max = wrap
                ? parseInt(wrap.getAttribute("data-max-stock"), 10)
                : 99;
            if (!Number.isFinite(max) || max < 1) {
                max = 99;
            }
            var current = display ? parseInt(display.textContent, 10) : 1;
            if (qtyBtn.getAttribute("data-action") === "increase") {
                current = Math.min(max, current + 1);
            } else {
                current = Math.max(1, current - 1);
            }
            if (display) {
                display.textContent = current;
            }
            setQty(key, current);
            return;
        }

        var removeBtn = event.target.closest(".cart-page-remove");
        if (removeBtn) {
            var removeKey = removeBtn.getAttribute("data-key");
            fetch("/carrito/eliminar/" + encodeURIComponent(removeKey), {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
            })
                .then(function () {
                    window.location.reload();
                })
                .catch(function () {
                    window.location.reload();
                });
        }
    });

    // Modal confirmar vaciado (buena práctica: sin confirm() nativo).
    var modal = document.getElementById("cart-clear-modal");
    var openBtn = document.getElementById("cart-page-clear");
    var cancelBtn = document.getElementById("cart-clear-cancel");
    var confirmBtn = document.getElementById("cart-clear-confirm");

    function openModal() {
        if (!modal) {
            return;
        }
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        document.body.style.overflow = "hidden";
        if (cancelBtn) {
            cancelBtn.focus();
        }
    }

    function closeModal() {
        if (!modal) {
            return;
        }
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.style.overflow = "";
    }

    if (openBtn) {
        openBtn.addEventListener("click", openModal);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener("click", closeModal);
    }
    if (modal) {
        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });
    }
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeModal();
        }
    });
    if (confirmBtn) {
        confirmBtn.addEventListener("click", function () {
            confirmBtn.disabled = true;
            fetch("/carrito/vaciar", {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
            })
                .then(function () {
                    window.location.reload();
                })
                .catch(function () {
                    window.location.reload();
                });
        });
    }

    // Recién vistos (reutiliza localStorage del detalle, misma convención).
    function renderRecents() {
        var section = document.getElementById("recently-viewed-section");
        var grid = document.getElementById("recently-viewed-grid");
        if (!section || !grid) {
            return;
        }
        try {
            var stored = store.readRecents();
            var recents = stored.slice(0, 4);
            if (recents.length === 0) {
                return;
            }
            grid.innerHTML = recents
                .map(function (item) {
                    var image = item.image
                        ? '<img src="' +
                          item.image +
                          '" alt="' +
                          item.name +
                          '" class="h-full w-full object-cover rounded-xl" loading="lazy">'
                        : '<span class="text-xs text-gray-400">Sin imagen</span>';
                    return (
                        '<a href="/productos/' +
                        item.slug +
                        '" class="bg-shop-card rounded-xl shadow-sm overflow-hidden hover:shadow-md transition">' +
                        '<div class="aspect-square bg-white overflow-hidden p-3">' +
                        image +
                        "</div>" +
                        '<div class="p-4">' +
                        '<h3 class="text-sm font-semibold text-shop-dark mb-1 truncate">' +
                        item.name +
                        "</h3>" +
                        '<p class="text-xs text-gray-500 mb-2">' +
                        (item.collection || "General") +
                        "</p>" +
                        '<p class="text-md font-bold text-shop-dark">' +
                        item.price +
                        "</p>" +
                        "</div></a>"
                    );
                })
                .join("");
            section.classList.remove("hidden");
        } catch (e) {
            // ignore storage errors
        }
    }

    renderRecents();
})();

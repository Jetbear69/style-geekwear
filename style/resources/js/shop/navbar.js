import "./storage.js";

(function () {
    "use strict";

    const store = window.ShopStorage;

    const btn = document.getElementById("shop-login-btn");
    const fill = document.getElementById("shop-login-fill");
    const text = document.getElementById("shop-login-text");

    if (btn && fill && text) {
        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
            text.style.color = "white";
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
            text.style.color = "black";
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
    }

    const registerBtn = document.getElementById("shop-register-btn");
    const registerFill = document.getElementById("shop-register-fill");
    const registerText = document.getElementById("shop-register-text");

    if (registerBtn && registerFill && registerText) {
        registerBtn.addEventListener("mouseenter", function () {
            registerFill.style.transition = "transform 0.3s ease-out";
            registerFill.style.transform = "translateY(0)";
            registerText.style.color = "white";
        });

        registerBtn.addEventListener("mouseleave", function () {
            registerFill.style.transition = "transform 0.3s ease-out";
            registerFill.style.transform = "translateY(-100%)";
            registerText.style.color = "white";
        });

        registerFill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") return;
            if (registerFill.style.transform === "translateY(-100%)") {
                registerFill.style.transition = "none";
                registerFill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        registerFill.style.transition = "";
                    });
                });
            }
        });
    }

    const cartToggle = document.getElementById("cart-toggle");
    const cartDropdown = document.getElementById("cart-dropdown");
    const cartBadge = document.getElementById("cart-badge");

    if (cartToggle && cartDropdown) {
        cartToggle.addEventListener("click", function (e) {
            e.preventDefault();
            const isOpen = !cartDropdown.classList.contains("hidden");
            if (isOpen) {
                cartDropdown.classList.add("hidden");
            } else {
                cartDropdown.classList.remove("hidden");
                loadCart();
            }
        });

        const cartClose = document.getElementById("cart-close");
        if (cartClose) {
            cartClose.addEventListener("click", function () {
                cartDropdown.classList.add("hidden");
            });
        }

        document.addEventListener("click", function (e) {
            if (
                !cartToggle.contains(e.target) &&
                !cartDropdown.contains(e.target)
            ) {
                cartDropdown.classList.add("hidden");
            }
        });
    }

    function stockAlert(stock, quantity, minimumStock) {
        if (stock === null || typeof stock === "undefined") {
            return "";
        }

        var available = Math.max(0, Number(stock) - (Number(quantity) || 0));
        var minimum = Math.max(0, Number(minimumStock) || 0);
        var color =
            available <= 0
                ? "text-red-600"
                : available <= minimum
                  ? "text-amber-500"
                  : "text-emerald-600";

        return (
            ' <span class="ml-1 font-semibold ' +
            color +
            '">· Stock disponible: ' +
            available +
            "</span>"
        );
    }

    async function loadCart() {
        const cartItems = document.getElementById("cart-items");
        const cartFooter = document.getElementById("cart-footer");
        const cartTotal = document.getElementById("cart-total");

        if (!cartItems) return;

        try {
            const res = await fetch("/carrito/data", {
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
            });

            if (!res.ok) throw new Error("Failed");

            const data = await res.json();
            const items = data.items || [];
            const total = data.total || 0;

            if (cartBadge) {
                const count = items.reduce(
                    (sum, item) => sum + item.quantity,
                    0,
                );
                cartBadge.textContent = count;
                cartBadge.classList.toggle("hidden", count === 0);
            }

            if (items.length === 0) {
                cartItems.innerHTML =
                    '<p class="text-sm text-gray-500 text-center py-4">Tu carrito está vacío</p>';
                if (cartFooter) cartFooter.classList.add("hidden");
                return;
            }

            cartItems.innerHTML = items
                .map(function (item) {
                    return (
                        '<div class="flex items-start gap-3">' +
                        '<div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center shrink-0">' +
                        (item.image
                            ? '<img src="' +
                              item.image +
                              '" alt="' +
                              item.name +
                              '" class="w-full h-full object-cover rounded-lg">'
                            : '<span class="text-gray-400 text-xs">Sin imagen</span>') +
                        "</div>" +
                        '<div class="flex-1 min-w-0">' +
                        '<div class="flex items-center justify-between">' +
                        '<p class="text-xs font-medium text-shop-dark truncate">' +
                        item.name +
                        "</p>" +
                        '<span class="text-xs font-semibold text-shop-dark ml-2">S/ ' +
                        (item.price * item.quantity).toFixed(2) +
                        "</span>" +
                        "</div>" +
                        '<p class="text-[11px] text-gray-500 mt-0.5">Talla: <span class="font-semibold text-shop-dark">' +
                        (item.size_name || "—") +
                        "</span>" +
                        stockAlert(
                            item.stock,
                            item.quantity,
                            item.minimum_stock,
                        ) +
                        "</p>" +
                        '<div class="flex items-center justify-between mt-1.5">' +
                        '<div class="inline-flex items-center rounded-full border border-slate-200" data-max-stock="' +
                        (item.stock ?? 99) +
                        '">' +
                        '<button class="cart-qty-btn flex h-7 w-7 items-center justify-center rounded-l-full text-shop-dark transition hover:bg-slate-50" data-action="decrease" data-key="' +
                        item.key +
                        '" aria-label="Disminuir cantidad">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">' +
                        '<path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" />' +
                        "</svg>" +
                        "</button>" +
                        '<span class="flex h-7 w-8 items-center justify-center text-xs font-bold text-shop-dark">' +
                        item.quantity +
                        "</span>" +
                        '<button class="cart-qty-btn flex h-7 w-7 items-center justify-center rounded-r-full text-shop-dark transition hover:bg-slate-50" data-action="increase" data-key="' +
                        item.key +
                        '" aria-label="Aumentar cantidad">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">' +
                        '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />' +
                        "</svg>" +
                        "</button>" +
                        "</div>" +
                        '<button class="cart-remove-btn inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-red-400 hover:text-red-500" data-key="' +
                        item.key +
                        '" aria-label="Eliminar ' +
                        item.name +
                        '">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">' +
                        '<path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />' +
                        "</svg>" +
                        "</button>" +
                        "</div>" +
                        "</div>" +
                        "</div>"
                    );
                })
                .join("");

            if (cartFooter) {
                cartFooter.classList.remove("hidden");
                if (cartTotal) cartTotal.textContent = "S/ " + total.toFixed(2);
            }

            attachCartActions();
        } catch (e) {
            cartItems.innerHTML =
                '<p class="text-sm text-gray-500 text-center py-4">No se pudo cargar el carrito</p>';
        }
    }

    function attachCartActions() {
        document.querySelectorAll(".cart-qty-btn").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const key = btn.dataset.key;
                const action = btn.dataset.action;
                const qtySpan = btn.parentElement.querySelector("span");
                if (!qtySpan) return;

                let qty = parseInt(qtySpan.textContent, 10);
                const wrap = btn.closest("[data-max-stock]");
                let max = wrap
                    ? parseInt(wrap.getAttribute("data-max-stock"), 10)
                    : 99;
                if (!Number.isFinite(max) || max < 1) max = 99;
                if (action === "increase") qty = Math.min(max, qty + 1);
                if (action === "decrease") qty = Math.max(1, qty - 1);

                updateCartItem(key, qty);
            });
        });

        document.querySelectorAll(".cart-remove-btn").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const key = btn.dataset.key;
                removeCartItem(key);
            });
        });
    }

    async function updateCartItem(key, quantity) {
        try {
            const res = await fetch("/carrito/actualizar/" + key, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
                body: JSON.stringify({ quantity: quantity }),
            });

            if (!res.ok) throw new Error("Failed");
            loadCart();
            reloadCheckoutIfNeeded();
        } catch (e) {
            console.error(e);
        }
    }

    async function removeCartItem(key) {
        try {
            const res = await fetch("/carrito/eliminar/" + key, {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
            });

            if (!res.ok) throw new Error("Failed");
            loadCart();
            reloadCheckoutIfNeeded();
        } catch (e) {
            console.error(e);
        }
    }

    async function clearCart() {
        try {
            const res = await fetch("/carrito/vaciar", {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
            });

            if (!res.ok) throw new Error("Failed");
            loadCart();
            reloadCheckoutIfNeeded();
        } catch (e) {
            console.error(e);
        }
    }

    function reloadCheckoutIfNeeded() {
        if (window.location.pathname.replace(/\/+$/, "") === "/carrito/checkout") {
            window.location.reload();
        }
    }

    window.refreshCart = function () {
        loadCart();
    };

    async function updateCartBadgeOnly() {
        const cartBadge = document.getElementById("cart-badge");
        if (!cartBadge) return;

        try {
            const res = await fetch("/carrito/data", {
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
            });

            if (!res.ok) return;
            const data = await res.json();
            const count = (data.items || []).reduce(function (sum, item) {
                return sum + item.quantity;
            }, 0);
            cartBadge.textContent = count;
            cartBadge.classList.toggle("hidden", count === 0);
        } catch (e) {
            // ignore
        }
    }

    updateCartBadgeOnly();

    document.addEventListener("submit", function (e) {
        const form = e.target.closest(".cart-add-form");
        if (!form) return;

        e.preventDefault();

        const btn = form.querySelector("button[type='submit']");
        const label = btn
            ? btn.querySelector("span.relative.z-10:last-of-type")
            : null;
        const originalText = label ? label.textContent : "";
        if (btn) {
            btn.disabled = true;
        }
        if (label) {
            label.textContent = "Agregando...";
        }

        const formData = new FormData(form);
        fetch(form.action, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
            },
            body: formData,
        })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                if (data.success) {
                    updateCartBadgeOnly();
                    // En la página Carrito el listado lo renderiza el servidor:
                    // recarga para mostrar el producto agregado con stock y totales.
                    if (data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }
                    const path = window.location.pathname.replace(/\/+$/, "");
                    if (
                        document.getElementById("cart-page-items") ||
                        path === "/carrito" ||
                        path === "/carrito/checkout"
                    ) {
                        window.location.reload();
                        return;
                    }
                }
            })
            .catch(function () {})
            .finally(function () {
                if (btn) {
                    btn.disabled = false;
                }
                if (label) {
                    label.textContent = originalText;
                }
            });
    });

    // Navegación de cards por delegación (funciona con cards inyectadas por JS).
    // Solo se ignoran controles reales: tallas, corazón, formularios y enlaces.
    document.addEventListener("click", function (e) {
        if (e.target.closest(".card-size-btn, .card-wishlist-btn, form, a")) {
            return;
        }
        const clickable = e.target.closest(
            ".product-card-image, .product-card-info",
        );
        if (!clickable) {
            return;
        }
        // Los botones de talla/agregar ya salieron arriba; aquí solo navega
        // imagen, título y zonas sin control interactivo.
        if (e.target.closest("button")) {
            return;
        }
        const card = clickable.closest(".product-card");
        const slug = card && card.dataset.productSlug;
        if (slug) {
            window.location.href = "/productos/" + slug;
        }
    });

    // Favoritos en cards: misma llave que el detalle (style-wishlist-{id}).
    function renderCardHeart(btn, active) {
        btn.setAttribute("aria-pressed", active ? "true" : "false");
        const icon = btn.querySelector("svg");
        if (icon) {
            icon.style.fill = active ? "#A855F7" : "none";
            icon.style.color = active ? "#A855F7" : "";
        }
    }

    function cardProductData(card, productId) {
        return {
            id: String(productId),
            name: card.dataset.productName || "",
            slug: card.dataset.productSlug || "",
            price: card.dataset.productPrice || "",
            image: card.dataset.productImage || "",
            collection: card.dataset.productCollection || "General",
        };
    }

    function syncCardHearts() {
        document.querySelectorAll(".card-wishlist-btn").forEach(function (btn) {
            const id = btn.getAttribute("data-product-id");
            let active = false;
            try {
                active = store.isWishlisted(id);
            } catch (err) {
                active = false;
            }
            renderCardHeart(btn, active);
        });
    }

    syncCardHearts();

    document.addEventListener("click", function (e) {
        const heart = e.target.closest(".card-wishlist-btn");
        if (!heart) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        const id = heart.getAttribute("data-product-id");
        let active = heart.getAttribute("aria-pressed") !== "true";
        try {
            if (active) {
                store.setWishlisted(id, true);
                // Guarda el objeto para Favoritos (igual que Recién vistos).
                const card = heart.closest(".product-card");
                if (card) {
                    const data = cardProductData(card, id);
                    const recents = store.readRecents();
                    const exists = recents.some(function (item) {
                        return String(item.id) === String(id);
                    });
                    if (!exists) {
                        recents.unshift(data);
                        store.writeRecents(recents.slice(0, 12));
                    }
                }
            } else {
                store.setWishlisted(id, false);
            }
        } catch (err) {
            // ignore storage errors
        }
        renderCardHeart(heart, active);
        // Sincroniza el corazón del detalle si es el mismo producto.
        const gallery = document.getElementById("gallery-wishlist");
        if (
            gallery &&
            String(gallery.getAttribute("data-product-id")) === String(id)
        ) {
            gallery.setAttribute("aria-pressed", active ? "true" : "false");
            const icon = gallery.querySelector("svg");
            if (icon) {
                icon.style.fill = active ? "#A855F7" : "none";
                icon.style.color = active ? "#A855F7" : "";
            }
        }
    });

    // Tallas en card: selección visual + hidden del form (buena práctica:
    // exige talla con stock, sin recargar ni ir al detalle).
    document.querySelectorAll(".product-card").forEach(function (card) {
        const buttons = card.querySelectorAll(".card-size-btn");
        const input = card.querySelector(".card-size-input");
        const hint = card.querySelector(".card-size-hint");
        if (!buttons.length || !input) {
            return;
        }

        function select(btn, silent) {
            buttons.forEach(function (other) {
                const active = other === btn;
                other.setAttribute("aria-pressed", active ? "true" : "false");
                other.classList.toggle("bg-shop-dark", active);
                other.classList.toggle("text-white", active);
                other.classList.toggle("border-shop-dark", active);
                other.classList.toggle("border-slate-200", !active);
                other.classList.toggle("text-slate-600", !active);
            });
            input.value = btn ? btn.dataset.sizeId : "";
            if (hint) {
                hint.classList.toggle("hidden", !!btn || !!silent);
            }
        }

        // Preselección por defecto: la primera talla con stock (viene marcada en Blade).
        var preset =
            card.querySelector('.card-size-btn[aria-pressed="true"]') ||
            buttons[0];
        if (preset) {
            select(preset, true);
        }

        buttons.forEach(function (btn) {
            btn.addEventListener("click", function (e) {
                e.stopPropagation();
                select(btn);
            });
        });

        const form = card.querySelector(".cart-add-form");
        if (form) {
            form.addEventListener("submit", function (e) {
                if (!input.value) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (hint) {
                        hint.classList.remove("hidden");
                    }
                    const first = buttons[0];
                    if (first) {
                        first.focus();
                    }
                }
            });
        }
    });

    // Fill botones "Agregar al carrito" de las cards (mismo efecto Inicio).
    document
        .querySelectorAll(".product-card .card-add-fill")
        .forEach(function (fill) {
            const btn = fill.closest("button");
            if (!btn) {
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
        });

    function attachFillEffect(btnId, fillId, textId, leaveColor) {
        const btn = document.getElementById(btnId);
        const fill = document.getElementById(fillId);
        const text = document.getElementById(textId);

        if (!btn || !fill || !text) return;

        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
            text.style.color = "white";
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
            text.style.color = leaveColor;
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
    }

    // Ver carrito = Iniciar sesión (blanco/morado, texto vuelve a negro).
    attachFillEffect(
        "cart-view-btn",
        "cart-view-fill",
        "cart-view-text",
        "black",
    );
    // Ir al checkout = Registrarse (negro/teal, texto queda blanco).
    attachFillEffect(
        "cart-checkout-btn",
        "cart-checkout-fill",
        "cart-checkout-text",
        "white",
    );
})();

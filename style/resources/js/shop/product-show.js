import "./storage.js";

(function () {
    "use strict";

    const store = window.ShopStorage;

    // Tabs: Descripción / Detalles / Cuidados
    const tabBtns = document.querySelectorAll(".tab-btn");
    const tabPanels = document.querySelectorAll(".tab-panel");

    if (tabBtns.length > 0 && tabPanels.length > 0) {
        tabBtns.forEach(function (btn) {
            btn.addEventListener("click", function () {
                var target = btn.getAttribute("data-tab");

                tabBtns.forEach(function (b) {
                    b.classList.remove(
                        "border-teal-500",
                        "text-teal-600",
                        "font-semibold",
                    );
                    b.classList.add("text-gray-500", "font-medium");
                    b.classList.remove("border-b-2");
                });

                btn.classList.add(
                    "border-teal-500",
                    "text-teal-600",
                    "font-semibold",
                    "border-b-2",
                );
                btn.classList.remove("text-gray-500", "font-medium");

                tabPanels.forEach(function (panel) {
                    if (panel.getAttribute("data-panel") === target) {
                        panel.classList.remove("hidden");
                    } else {
                        panel.classList.add("hidden");
                    }
                });
            });
        });
    }

    // Product detail state: size stock, color, quantity
    var detail = document.getElementById("product-detail");
    var qtyDisplay = document.getElementById("qty-display");
    var qtyDecrease = document.getElementById("qty-decrease");
    var qtyIncrease = document.getElementById("qty-increase");
    var qty = 1;
    var maxStock = detail
        ? parseInt(detail.getAttribute("data-max-stock") || "1", 10)
        : 1;
    if (!Number.isFinite(maxStock) || maxStock < 1) {
        maxStock = 1;
    }
    var currentStock = maxStock;
    var minStock = detail
        ? parseInt(detail.getAttribute("data-min-stock") || "0", 10)
        : 0;
    if (!Number.isFinite(minStock) || minStock < 0) {
        minStock = 0;
    }

    function sizeInput() {
        return document.getElementById("product-size-input");
    }

    function qtyInput() {
        return document.getElementById("product-qty-input");
    }

    function buyNowSizeInput() {
        return document.querySelector(".buy-now-size-input");
    }

    function buyNowQtyInput() {
        return document.querySelector(".buy-now-qty-input");
    }

    function stockMessage() {
        return document.getElementById("size-stock-message");
    }

    function stickySizeInputs() {
        return document.querySelectorAll(".sticky-size-input");
    }

    function stickyQtyInputs() {
        return document.querySelectorAll(".sticky-qty-input");
    }

    function stickySizeLabel() {
        return document.getElementById("sticky-size-label");
    }

    function stickyQtyDisplay() {
        return document.getElementById("sticky-qty-display");
    }

    // Muestra el stock real de la talla seleccionada (no el restante):
    // verde sobre el mínimo, amarillo al llegar al mínimo, rojo en 0.
    function updateStockMessage() {
        var el = stockMessage();
        if (!el) {
            return;
        }
        var input = sizeInput();
        if (!input || !input.value) {
            el.textContent = "";
            return;
        }
        var available = Math.max(0, currentStock);
        el.textContent = "Stock disponible para esta talla: " + available;
        el.classList.remove(
            "text-gray-500",
            "text-emerald-600",
            "text-amber-500",
            "text-red-600",
        );
        if (available <= 0) {
            el.classList.add("text-red-600");
        } else if (available <= minStock) {
            el.classList.add("text-amber-500");
        } else {
            el.classList.add("text-emerald-600");
        }
    }

    function renderQty() {
        if (!Number.isFinite(qty)) {
            qty = 1;
        }
        qty = Math.floor(qty);
        if (qty > maxStock) {
            qty = maxStock;
        }
        if (qty < 1) {
            qty = 1;
        }
        if (qtyDisplay) {
            qtyDisplay.textContent = qty;
        }
        if (qtyInput()) {
            qtyInput().value = qty;
        }
        if (buyNowQtyInput()) {
            buyNowQtyInput().value = qty;
        }
        stickyQtyInputs().forEach(function (input) {
            input.value = qty;
        });
        if (stickyQtyDisplay()) {
            stickyQtyDisplay().textContent = qty;
        }
        if (qtyIncrease) {
            qtyIncrease.disabled = qty >= maxStock;
            qtyIncrease.classList.toggle("opacity-40", qty >= maxStock);
        }
        var stickyIncrease = document.getElementById("sticky-qty-increase");
        if (stickyIncrease) {
            stickyIncrease.disabled = qty >= maxStock;
            stickyIncrease.classList.toggle("opacity-40", qty >= maxStock);
        }
        updateStockMessage();
    }

    if (qtyDecrease) {
        qtyDecrease.addEventListener("click", function () {
            if (qty > 1) {
                qty = qty - 1;
                renderQty();
            }
        });
    }

    if (qtyIncrease) {
        qtyIncrease.addEventListener("click", function () {
            if (qty < maxStock) {
                qty = qty + 1;
                renderQty();
            }
        });
    }

    var stickyDecrease = document.getElementById("sticky-qty-decrease");
    var stickyIncrease = document.getElementById("sticky-qty-increase");

    if (stickyDecrease) {
        stickyDecrease.addEventListener("click", function () {
            if (qty > 1) {
                qty = qty - 1;
                renderQty();
            }
        });
    }

    if (stickyIncrease) {
        stickyIncrease.addEventListener("click", function () {
            if (qty < maxStock) {
                qty = qty + 1;
                renderQty();
            }
        });
    }

    renderQty();

    // Gallery: thumbnails, navigation arrows, zoom
    var mainImage = document.getElementById("product-main-image");
    var thumbnails = document.querySelectorAll(".thumbnail-btn");
    var galleryPrev = document.getElementById("gallery-prev");
    var galleryNext = document.getElementById("gallery-next");
    var galleryZoom = document.getElementById("gallery-zoom");
    var currentIndex = 0;
    var imageSources = [];

    thumbnails.forEach(function (thumb, index) {
        imageSources.push(thumb.getAttribute("data-src"));

        thumb.addEventListener("click", function () {
            currentIndex = index;
            updateMainImage();
            updateThumbnailActive();
        });
    });

    function updateMainImage() {
        if (mainImage && imageSources[currentIndex]) {
            mainImage.src = imageSources[currentIndex];
        }
    }

    function updateThumbnailActive() {
        thumbnails.forEach(function (thumb, index) {
            if (index === currentIndex) {
                thumb.classList.add("border-teal-500");
                thumb.classList.remove("border-transparent");
            } else {
                thumb.classList.remove("border-teal-500");
                thumb.classList.add("border-transparent");
            }
        });
    }

    if (galleryPrev && imageSources.length > 1) {
        galleryPrev.addEventListener("click", function () {
            currentIndex =
                (currentIndex - 1 + imageSources.length) % imageSources.length;
            updateMainImage();
            updateThumbnailActive();
        });
    }

    if (galleryNext && imageSources.length > 1) {
        galleryNext.addEventListener("click", function () {
            currentIndex = (currentIndex + 1) % imageSources.length;
            updateMainImage();
            updateThumbnailActive();
        });
    }

    if (galleryZoom && mainImage) {
        galleryZoom.addEventListener("click", function () {
            var src = mainImage.src;
            if (src) {
                window.open(src, "_blank");
            }
        });
    }

    // Recently viewed: last 4 products in localStorage
    var detail = document.getElementById("product-detail");
    var recentSection = document.getElementById("recently-viewed-section");
    var recentGrid = document.getElementById("recently-viewed-grid");

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    if (detail && recentSection && recentGrid) {
        try {
            var current = {
                id: detail.getAttribute("data-product-id"),
                name: detail.getAttribute("data-product-name"),
                slug: detail.getAttribute("data-product-slug"),
                price: detail.getAttribute("data-product-price"),
                image: detail.getAttribute("data-product-image"),
                collection:
                    detail.getAttribute("data-product-collection") || "General",
            };
            var stored = store.readRecents();
            var filtered = stored.filter(function (item) {
                return String(item.id) !== String(current.id);
            });
            filtered.unshift(current);
            var recents = filtered.slice(0, 5);
            store.writeRecents(recents);

            var others = recents
                .filter(function (item) {
                    return String(item.id) !== String(current.id);
                })
                .slice(0, 4);

            if (others.length > 0) {
                recentGrid.innerHTML = others
                    .map(function (item) {
                        var image = item.image
                            ? '<img src="' +
                              escapeHtml(item.image) +
                              '" alt="' +
                              escapeHtml(item.name) +
                              '" class="h-full w-full object-cover rounded-xl" loading="lazy">'
                            : '<span class="text-xs text-gray-400">Sin imagen</span>';
                        return (
                            '<a href="/productos/' +
                            escapeHtml(item.slug) +
                            '" class="bg-shop-card rounded-xl shadow-sm overflow-hidden hover:shadow-md transition">' +
                            '<div class="aspect-square bg-white overflow-hidden p-3">' +
                            image +
                            "</div>" +
                            '<div class="p-4">' +
                            '<h3 class="text-sm font-semibold text-shop-dark mb-1 truncate">' +
                            escapeHtml(item.name) +
                            "</h3>" +
                            '<p class="text-xs text-gray-500 mb-2">' +
                            escapeHtml(item.collection) +
                            "</p>" +
                            '<p class="text-md font-bold text-shop-dark">' +
                            escapeHtml(item.price) +
                            "</p>" +
                            "</div></a>"
                        );
                    })
                    .join("");
                recentSection.classList.remove("hidden");
            }
        } catch (e) {
            // ignore storage errors
        }
    }

    // Wishlist button: visual toggle persisted per product
    var wishlistBtn = document.getElementById("gallery-wishlist");
    if (wishlistBtn) {
        var wishlistProductId =
            wishlistBtn.getAttribute("data-product-id") || "product";
        var wishlistIcon = wishlistBtn.querySelector("svg");

        function renderWishlist(active) {
            wishlistBtn.setAttribute("aria-pressed", active ? "true" : "false");
            if (wishlistIcon) {
                wishlistIcon.style.fill = active ? "#A855F7" : "none";
                wishlistIcon.style.color = active ? "#A855F7" : "";
            }
        }

        try {
            renderWishlist(store.isWishlisted(wishlistProductId));
        } catch (e) {
            renderWishlist(false);
        }

        wishlistBtn.addEventListener("click", function () {
            var active = wishlistBtn.getAttribute("aria-pressed") !== "true";
            try {
                if (active) {
                    store.setWishlisted(wishlistProductId, true);
                    // Guarda el objeto para la sección Favoritos de Mi cuenta.
                    var detail = document.getElementById("product-detail");
                    if (detail) {
                        var fav = {
                            id: detail.getAttribute("data-product-id"),
                            name: detail.getAttribute("data-product-name"),
                            slug: detail.getAttribute("data-product-slug"),
                            price: detail.getAttribute("data-product-price"),
                            image: detail.getAttribute("data-product-image"),
                            collection:
                                detail.getAttribute(
                                    "data-product-collection",
                                ) || "General",
                        };
                        var stored = store.readRecents();
                        var exists = stored.some(function (item) {
                            return String(item.id) === String(fav.id);
                        });
                        if (!exists) {
                            stored.unshift(fav);
                            store.writeRecents(stored.slice(0, 12));
                        }
                    }
                } else {
                    store.setWishlisted(wishlistProductId, false);
                }
            } catch (e) {
                // ignore storage errors
            }
            renderWishlist(active);
        });
    }

    // Size selector: single selection with real stock
    var sizeBtns = document.querySelectorAll(".size-btn");

    function applySizeSelection(btn) {
        var stock = parseInt(btn.getAttribute("data-stock") || "0", 10);
        if (!Number.isFinite(stock) || stock < 0) {
            stock = 0;
        }
        var sizeId = btn.getAttribute("data-size-id") || "";

        sizeBtns.forEach(function (b) {
            b.classList.remove("border-black", "bg-black", "text-white");
            b.classList.add("border-gray-800", "bg-white", "text-gray-800");
        });

        btn.classList.add("border-black", "bg-black", "text-white");
        btn.classList.remove("border-gray-800", "bg-white", "text-gray-800");

        currentStock = stock;
        minStock = parseInt(btn.getAttribute("data-min-stock") || "0", 10);
        if (!Number.isFinite(minStock) || minStock < 0) {
            minStock = 0;
        }
        maxStock = Math.max(1, stock);
        qty = 1;
        renderQty();

        if (sizeInput()) {
            sizeInput().value = sizeId;
        }
        if (buyNowSizeInput()) {
            buyNowSizeInput().value = sizeId;
        }
        stickySizeInputs().forEach(function (input) {
            input.value = sizeId;
        });
        if (stickySizeLabel()) {
            stickySizeLabel().textContent =
                "Talla " + (btn.textContent || "").trim();
        }
        if (stock > 0) {
            updateStockMessage();
        } else if (stockMessage()) {
            stockMessage().textContent =
                "Esta talla no tiene stock disponible.";
            stockMessage().classList.remove(
                "text-gray-500",
                "text-emerald-600",
                "text-amber-500",
            );
            stockMessage().classList.add("text-red-600");
        }
    }

    sizeBtns.forEach(function (btn) {
        btn.addEventListener("click", function () {
            if (btn.disabled) {
                return;
            }
            applySizeSelection(btn);
        });
    });

    // Color selector: visual selection only
    var colorBtns = document.querySelectorAll(".color-btn");

    colorBtns.forEach(function (btn) {
        btn.addEventListener("click", function () {
            var selected = btn.getAttribute("data-color") || "";
            var label = btn
                .closest("div")
                ?.parentElement?.querySelector("p span");

            colorBtns.forEach(function (b) {
                b.classList.remove("border-teal-500");
                b.classList.add("border-gray-300");
                b.setAttribute("aria-pressed", "false");
                b.innerHTML = "";
            });

            btn.classList.add("border-teal-500");
            btn.classList.remove("border-gray-300");
            btn.setAttribute("aria-pressed", "true");
            btn.innerHTML =
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-4 w-4 ' +
                (selected === "Blanco" ? "text-gray-700" : "text-white") +
                '"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>';

            if (label) {
                label.textContent = selected;
            }
        });
    });

    var initialSizeBtn = Array.prototype.find.call(sizeBtns, function (btn) {
        return !btn.disabled;
    });
    if (initialSizeBtn) {
        applySizeSelection(initialSizeBtn);
    }

    // Purchase buttons: circular slide-up fill, same pattern as navbar buttons
    var fillBtns = document.querySelectorAll(".product-fill-btn");

    fillBtns.forEach(function (btn) {
        var fill = btn.querySelector(".product-fill-circle");
        var content = btn.querySelectorAll(".relative.z-10");
        if (!fill) {
            return;
        }

        btn.dataset.baseColor = btn.classList.contains("bg-white")
            ? "black"
            : "white";
        content.forEach(function (el) {
            el.style.color = btn.dataset.baseColor;
        });

        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
            content.forEach(function (el) {
                el.style.color = "white";
            });
        });

        btn.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
            content.forEach(function (el) {
                el.style.color = btn.dataset.baseColor;
            });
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

    // Sticky purchase bar: show only after main purchase buttons leave the viewport
    var stickyBar = document.getElementById("product-sticky-bar");
    var purchaseBlock = document.getElementById("product-add-form");
    var backTopBtn = document.getElementById("shop-back-to-top");

    if (stickyBar && purchaseBlock && "IntersectionObserver" in window) {
        var stickyObserver = new IntersectionObserver(
            function (entries) {
                var visible = entries[0] && entries[0].isIntersecting;
                stickyBar.classList.toggle("hidden", !!visible);
                stickyBar.classList.toggle("flex", !visible);
                requestAnimationFrame(function () {
                    stickyBar.classList.toggle("opacity-0", !!visible);
                    stickyBar.classList.toggle("translate-y-4", !!visible);
                });
                // Evita que "volver arriba" choque con la barra flotante de compra.
                if (backTopBtn) {
                    backTopBtn.classList.toggle("bottom-32", !visible);
                    backTopBtn.classList.toggle("sm:bottom-6", !visible);
                    backTopBtn.classList.toggle("bottom-6", !!visible);
                }
            },
            { threshold: 0 },
        );
        stickyObserver.observe(purchaseBlock);
    }
})();

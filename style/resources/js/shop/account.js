import "./storage.js";

(function () {
    "use strict";

    const store = window.ShopStorage;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : "";
    }

    function escapeHtml(value) {
        return String(value == null ? "" : value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    // Toast discreto de éxito (reemplaza la caja global de avisos).
    (function initToast() {
        var toast = document.querySelector("[data-shop-toast]");
        if (!toast) {
            return;
        }
        requestAnimationFrame(function () {
            toast.classList.remove("translate-x-4", "opacity-0");
            toast.classList.add("translate-x-0", "opacity-100");
        });
        setTimeout(function () {
            toast.classList.add("translate-x-4", "opacity-0");
            toast.classList.remove("translate-x-0", "opacity-100");
            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 5000);
    })();

    // Confirmación de eliminación de dirección (mismo estilo que cancelar pedido).
    (function initAddressDelete() {
        var modal = document.getElementById("address-delete-modal");
        var form = document.getElementById("address-delete-form");
        var label = document.getElementById("address-delete-label");
        if (!modal || !form) {
            return;
        }
        var confirmBtn = modal.querySelector("[data-address-delete-confirm]");

        function close() {
            modal.classList.add("hidden");
            modal.classList.remove("flex");
        }

        document
            .querySelectorAll("[data-address-delete]")
            .forEach(function (btn) {
                btn.addEventListener("click", function () {
                    form.action = btn.getAttribute("data-address-delete");
                    if (label) {
                        label.textContent =
                            btn.getAttribute("data-address-label") || "";
                    }
                    modal.classList.remove("hidden");
                    modal.classList.add("flex");
                });
            });

        modal
            .querySelectorAll("[data-address-delete-close]")
            .forEach(function (btn) {
                btn.addEventListener("click", close);
            });
        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                close();
            }
        });
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                close();
            }
        });
        if (confirmBtn) {
            confirmBtn.addEventListener("click", function () {
                form.submit();
            });
        }
    })();

    var modal = document.getElementById("account-order-modal");
    if (!modal) {
        // Sin modal no hay detalle ni cancelación en esta página.
        initLocalSections();
        return;
    }

    var body = document.getElementById("account-order-body");
    var loading = document.getElementById("account-order-loading");
    var errorBox = document.getElementById("account-order-error");
    var cancelModal = document.getElementById("account-cancel-modal");
    var cancelNumber = document.getElementById("account-cancel-number");
    var cancelConfirm = document.getElementById("account-cancel-confirm");
    var cancelError = document.getElementById("account-cancel-error");
    var pendingCancelId = null;

    function openModal() {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        document.body.style.overflow = "hidden";
    }

    function closeModal() {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.style.overflow = "";
    }

    function openCancel(id, number) {
        pendingCancelId = id;
        if (cancelNumber) {
            cancelNumber.textContent = number || "#" + id;
        }
        if (cancelConfirm) {
            cancelConfirm.disabled = false;
            cancelConfirm.textContent = "Sí, cancelar";
        }
        if (cancelError) {
            cancelError.textContent = "";
            cancelError.classList.add("hidden");
        }
        cancelModal.classList.remove("hidden");
        cancelModal.classList.add("flex");
    }

    function closeCancel() {
        pendingCancelId = null;
        cancelModal.classList.add("hidden");
        cancelModal.classList.remove("flex");
    }

    modal
        .querySelectorAll("[data-account-modal-close]")
        .forEach(function (btn) {
            btn.addEventListener("click", closeModal);
        });
    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });
    cancelModal
        .querySelectorAll("[data-account-cancel-close]")
        .forEach(function (btn) {
            btn.addEventListener("click", closeCancel);
        });
    cancelModal.addEventListener("click", function (event) {
        if (event.target === cancelModal) {
            closeCancel();
        }
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeModal();
            closeCancel();
        }
    });

    if (cancelConfirm) {
        cancelConfirm.addEventListener("click", function () {
            if (!pendingCancelId) {
                return;
            }
            cancelConfirm.disabled = true;
            cancelConfirm.textContent = "Cancelando...";
            fetch("/cuenta/pedidos/" + pendingCancelId + "/cancelar", {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
            })
                .then(function (res) {
                    return res
                        .json()
                        .catch(function () {
                            return {};
                        })
                        .then(function (data) {
                            return { ok: res.ok, status: res.status, data: data };
                        });
                })
                .then(function (result) {
                    if (!result.ok) {
                        throw new Error(
                            result.data.message ||
                                (result.status === 419
                                    ? "Tu sesión expiró. Recarga la página e inténtalo de nuevo."
                                    : "No se pudo cancelar (HTTP " +
                                      result.status +
                                      ")."),
                        );
                    }
                    closeCancel();
                    closeModal();
                    window.location.reload();
                })
                .catch(function (err) {
                    cancelConfirm.disabled = false;
                    cancelConfirm.textContent = "Sí, cancelar";
                    if (cancelError) {
                        cancelError.textContent =
                            err.message || "No se pudo cancelar el pedido.";
                        cancelError.classList.remove("hidden");
                    }
                });
        });
    }

    function showError(message) {
        loading.classList.add("hidden");
        body.classList.add("hidden");
        errorBox.textContent = message;
        errorBox.classList.remove("hidden");
    }

    function renderTimeline(timeline, cancelled) {
        var list = document.getElementById("account-order-timeline");
        list.innerHTML = timeline
            .map(function (step, index) {
                var isLast = index === timeline.length - 1;
                var dot = step.done
                    ? '<span class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-500 text-white"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>'
                    : '<span class="flex h-6 w-6 items-center justify-center rounded-full border-2 border-slate-200 bg-white"></span>';
                var line = isLast
                    ? ""
                    : '<span class="absolute left-3 top-6 h-[calc(100%-1.5rem)] w-px ' +
                      (step.done ? "bg-teal-500" : "bg-slate-200") +
                      '" aria-hidden="true"></span>';
                return (
                    '<li class="relative flex gap-3 pb-5">' +
                    line +
                    '<div class="relative shrink-0">' +
                    dot +
                    "</div>" +
                    '<div class="min-w-0 pt-0.5">' +
                    '<p class="text-xs font-bold ' +
                    (step.done ? "text-shop-dark" : "text-slate-400") +
                    '">' +
                    escapeHtml(step.label) +
                    "</p>" +
                    '<p class="text-[11px] ' +
                    (step.done ? "text-slate-500" : "text-slate-400") +
                    '">' +
                    (step.date
                        ? escapeHtml(step.date)
                        : cancelled
                          ? "No aplica"
                          : "Pendiente") +
                    "</p>" +
                    "</div></li>"
                );
            })
            .join("");
    }

    function loadDetail(id) {
        openModal();
        loading.classList.remove("hidden");
        body.classList.add("hidden");
        errorBox.classList.add("hidden");

        fetch("/cuenta/pedidos/" + id + "/detalle", {
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error("No se pudo cargar el pedido.");
                }
                return res.json();
            })
            .then(function (data) {
                loading.classList.add("hidden");
                body.classList.remove("hidden");

                document.getElementById("account-order-title").textContent =
                    "Pedido " + data.order_number;
                document.getElementById("account-order-date").textContent =
                    data.created_at || "";

                var status = document.getElementById("account-order-status");
                status.textContent = data.status_label;
                status.className =
                    "inline-flex rounded-full px-3 py-1 text-[11px] font-bold " +
                    (data.status_color || "bg-gray-100 text-gray-700");

                var pay = document.getElementById("account-order-payment");
                if (data.payment) {
                    pay.textContent = data.payment.status_label;
                    pay.className =
                        "inline-flex rounded-full px-3 py-1 text-[11px] font-bold " +
                        data.payment.status_color;
                } else {
                    pay.textContent = "Sin pago registrado";
                    pay.className =
                        "inline-flex rounded-full px-3 py-1 text-[11px] font-bold bg-gray-100 text-gray-700";
                }

                document.getElementById("account-order-total").textContent =
                    "S/ " + Number(data.total || 0).toFixed(2);

                renderTimeline(data.timeline || [], data.cancelled);

                document.getElementById("account-order-items").innerHTML = (
                    data.items || []
                )
                    .map(function (item) {
                        var image = item.image_url
                            ? '<img src="' +
                              escapeHtml(item.image_url) +
                              '" alt="' +
                              escapeHtml(item.product_name) +
                              '" class="h-12 w-12 rounded-xl object-cover ring-1 ring-slate-100" loading="lazy">'
                            : '<span class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-50 text-[10px] text-slate-400">Sin imagen</span>';
                        return (
                            '<li class="flex items-center gap-3 rounded-xl border border-slate-100 p-2.5">' +
                            image +
                            '<span class="min-w-0 flex-1">' +
                            '<span class="block truncate text-xs font-bold text-shop-dark">' +
                            escapeHtml(item.product_name) +
                            "</span>" +
                            '<span class="block text-[11px] text-slate-500">Talla: ' +
                            escapeHtml(item.size_name || "—") +
                            " · x" +
                            item.quantity +
                            "</span>" +
                            "</span>" +
                            '<span class="text-right text-xs font-bold text-shop-dark">S/ ' +
                            Number(item.subtotal).toFixed(2) +
                            "</span>" +
                            "</li>"
                        );
                    })
                    .join("");

                var addr = document.getElementById("account-order-address");
                if (data.address) {
                    addr.innerHTML =
                        escapeHtml(data.address.recipient_name || "") +
                        " · " +
                        escapeHtml(data.address.phone || "") +
                        "<br>" +
                        escapeHtml(data.address.address_line || "") +
                        (data.address.district
                            ? ", " + escapeHtml(data.address.district)
                            : "") +
                        (data.address.reference
                            ? "<br>Ref: " + escapeHtml(data.address.reference)
                            : "");
                } else {
                    addr.textContent = "Dirección histórica no disponible.";
                }

                var payInfo = document.getElementById(
                    "account-order-payment-info",
                );
                payInfo.textContent = data.payment
                    ? data.payment.method_label +
                      " · " +
                      data.payment.status_label +
                      (data.payment.paid_at ? " · " + data.payment.paid_at : "")
                    : "Pago pendiente de registro.";

                var shipInfo = document.getElementById(
                    "account-order-shipment-info",
                );
                if (
                    data.shipment &&
                    (data.shipment.courier_name ||
                        data.shipment.carrier_tracking)
                ) {
                    shipInfo.textContent =
                        "Courier: " +
                        (data.shipment.courier_name || "—") +
                        " · Seguimiento: " +
                        (data.shipment.carrier_tracking || "—");
                } else {
                    shipInfo.textContent =
                        "Envío: " + (data.shipping_type_label || "—");
                }

                var notes = document.getElementById("account-order-notes");
                if (data.notes) {
                    notes.textContent = "Nota: " + data.notes;
                    notes.classList.remove("hidden");
                } else {
                    notes.classList.add("hidden");
                }

                var actions = document.getElementById("account-order-actions");
                actions.innerHTML = "";
                if (data.can_retry && data.retry_url) {
                    var retryForm = document.createElement("form");
                    retryForm.method = "POST";
                    retryForm.action = data.retry_url;
                    retryForm.target = "_blank";
                    var retryToken = document.createElement("input");
                    retryToken.type = "hidden";
                    retryToken.name = "_token";
                    retryToken.value = csrfToken();
                    retryForm.appendChild(retryToken);
                    var retryBtn = document.createElement("button");
                    retryBtn.type = "submit";
                    retryBtn.className =
                        "inline-flex items-center gap-1.5 rounded-3xl border border-purple-200 px-5 py-2.5 text-xs font-bold text-purple-700 transition hover:bg-purple-50";
                    retryBtn.textContent = "Pagar ahora";
                    retryForm.appendChild(retryBtn);
                    actions.appendChild(retryForm);
                }
                if (data.can_cancel) {
                    var cancelBtn = document.createElement("button");
                    cancelBtn.type = "button";
                    cancelBtn.className =
                        "inline-flex items-center gap-1.5 rounded-3xl border border-red-200 px-5 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-50";
                    cancelBtn.textContent = "Cancelar pedido";
                    cancelBtn.addEventListener("click", function () {
                        openCancel(data.id, data.order_number);
                    });
                    actions.appendChild(cancelBtn);
                } else if (data.cancel_hint) {
                    var hint = document.createElement("p");
                    hint.className = "text-[11px] text-slate-400";
                    hint.textContent = data.cancel_hint;
                    actions.appendChild(hint);
                }
                var support = document.createElement("a");
                support.href = "/contacto";
                support.className =
                    "inline-flex items-center gap-1.5 rounded-3xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-shop-dark transition hover:border-purple-500 hover:text-purple-600";
                support.textContent = "Contactar soporte";

                // Fila propia para que el botón quede debajo del aviso o de
                // los botones de acción, nunca al costado del texto.
                var supportRow = document.createElement("div");
                supportRow.className = "mt-1 w-full";
                supportRow.appendChild(support);
                actions.appendChild(supportRow);
            })
            .catch(function (err) {
                showError(err.message || "No se pudo cargar el pedido.");
            });
    }

    document.querySelectorAll("[data-order-detail]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            loadDetail(btn.getAttribute("data-order-detail"));
        });
    });

    document.querySelectorAll("[data-order-cancel]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            openCancel(
                btn.getAttribute("data-order-cancel"),
                btn.getAttribute("data-order-number"),
            );
        });
    });

    initLocalSections();

    // Recién vistos y favoritos: cada cuenta tiene sus propias llaves.
    function initLocalSections() {
        renderLocalGrid("account-recent-grid", "account-recent-empty", 8, false);
        renderLocalGrid(
            "account-favorites-grid",
            "account-favorites-empty",
            12,
            true,
        );
    }

    function renderLocalGrid(gridId, emptyId, limit, isFavorites) {
        var grid = document.getElementById(gridId);
        if (!grid) {
            return;
        }
        var empty = document.getElementById(emptyId);
        var items = [];
        try {
            var recents = store.readRecents();

            if (isFavorites) {
                // Favoritos: el detalle guarda por id; resolvemos contra recientes conocidos.
                var ids = store.wishlistIds();
                items = recents
                    .filter(function (item) {
                        return ids.indexOf(String(item.id)) !== -1;
                    })
                    .slice(0, limit);
            } else {
                items = recents.slice(0, limit);
            }
        } catch (e) {
            items = [];
        }

        if (!items.length) {
            if (empty) {
                empty.classList.remove("hidden");
            }
            return;
        }
        if (empty) {
            empty.classList.add("hidden");
        }
        grid.innerHTML = items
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
                    escapeHtml(item.collection || "General") +
                    "</p>" +
                    '<p class="text-md font-bold text-shop-dark">' +
                    escapeHtml(item.price) +
                    "</p>" +
                    "</div></a>"
                );
            })
            .join("");
    }
})();

(function () {
    "use strict";

    var section = document.getElementById("profile-form");
    if (!section) {
        return;
    }

    var form = section.querySelector("form");
    var firstName = document.getElementById("cfg-first");
    var lastName = document.getElementById("cfg-last");
    var phone = document.getElementById("cfg-phone");
    var dni = document.getElementById("cfg-dni");

    if (!form || !firstName || !lastName || !phone || !dni) {
        return;
    }

    function keepNameCharacters(input) {
        input.value = input.value.replace(/[^\p{L}\s'.-]/gu, "");
    }

    function keepPhoneCharacters(input) {
        input.value = input.value.replace(/[^0-9+\s()-]/g, "");
    }

    function keepDniDigits(input) {
        input.value = input.value.replace(/\D/g, "").slice(0, 8);
    }

    firstName.addEventListener("input", function () {
        keepNameCharacters(firstName);
        firstName.setCustomValidity("");
    });

    lastName.addEventListener("input", function () {
        keepNameCharacters(lastName);
        lastName.setCustomValidity("");
    });

    phone.addEventListener("input", function () {
        keepPhoneCharacters(phone);
        phone.setCustomValidity("");
    });

    dni.addEventListener("input", function () {
        keepDniDigits(dni);
        dni.setCustomValidity("");
    });

    form.addEventListener("submit", function (event) {
        keepNameCharacters(firstName);
        keepNameCharacters(lastName);
        keepPhoneCharacters(phone);
        keepDniDigits(dni);

        firstName.value = firstName.value.trim();
        lastName.value = lastName.value.trim();
        phone.value = phone.value.trim();

        [firstName, lastName].forEach(function (input) {
            input.setCustomValidity(
                /\p{L}/u.test(input.value) ? "" : "Ingresa un nombre válido."
            );
        });

        var digits = phone.value.replace(/\D/g, "");
        phone.setCustomValidity(
            digits.length === 0 || (digits.length >= 6 && digits.length <= 15)
                ? ""
                : "El teléfono debe tener entre 6 y 15 dígitos."
        );

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });
})();

import Alpine from "alpinejs";
import collapse from "@alpinejs/collapse";
import { createIcons, icons } from "lucide";
import { regInventoryStore } from "./inventory-reg";
import "./inventory-edit";

Alpine.plugin(collapse);

window.Alpine = Alpine;

// ── Wrapper para usar un store como x-data ──
// `x-data="$store.algo"` hace que Alpine defina sus magics ($nextTick, $el…)
// directamente sobre el objeto del store. Si el componente se vuelve a montar
// (paginación o navegación SPA), Alpine intenta redefinirlos y lanza:
//   TypeError: Cannot redefine property: $nextTick
// Este wrapper crea un objeto nuevo por componente que delega lecturas y
// escrituras al store, manteniendo la reactividad y evitando el choque.
window.storeRef = function (store) {
    return new Proxy(
        {},
        {
            get: (target, prop) =>
                prop in store ? store[prop] : Reflect.get(target, prop),
            set: (target, prop, value) => {
                if (prop in store) store[prop] = value;
                else Reflect.set(target, prop, value);
                return true;
            },
            has: (target, prop) =>
                prop in store || Reflect.has(target, prop),
            ownKeys: (target) =>
                Array.from(
                    new Set([...Reflect.ownKeys(store), ...Reflect.ownKeys(target)]),
                ),
            getOwnPropertyDescriptor: (target, prop) =>
                Object.getOwnPropertyDescriptor(target, prop) ??
                (prop in store
                    ? {
                          value: store[prop],
                          writable: true,
                          enumerable: true,
                          configurable: true,
                      }
                    : undefined),
        },
    );
};

// Register Alpine stores once globally within alpine:init event
let storesRegistered = false;
document.addEventListener("alpine:init", () => {
    if (!storesRegistered) {
        Alpine.store("regInventory", regInventoryStore);
        storesRegistered = true;
    }
});

// ── Confirmación global con diseño del proyecto (esquina inferior derecha) ──
// Muestra una tarjeta con Aceptar/Cancelar. Si no se hace clic, no pasa nada.
// Al aceptar muestra loading de espera hasta que la promesa resuelve.
window.showConfirm = function ({
    title = "¿Confirmar acción?",
    message = "",
    acceptLabel = "Aceptar",
    cancelLabel = "Cancelar",
    onAccept = null,
} = {}) {
    const existing = document.getElementById("app-confirm");
    if (existing) existing.remove();

    return new Promise((resolve) => {
        let settled = false;
        let rafId = null;
        const box = document.createElement("div");
        box.id = "app-confirm";
        box.className =
            "fixed bottom-4 right-4 z-[10002] w-[320px] bg-white rounded-2xl border border-[#E5E7EB] shadow-lg p-4 transition-all duration-300";
        box.style.opacity = "0";
        box.style.transform = "translateY(8px)";
        box.innerHTML = `
            <p class="text-xs font-semibold text-[#111827] mb-1">${title}</p>
            ${message ? `<p class="text-[11px] text-gray-500 mb-3">${message}</p>` : ""}
            <div data-confirm-track style="height:4px;background:#F3F4F6;border-radius:9999px;overflow:hidden;margin-bottom:12px;">
                <div data-confirm-bar style="height:100%;width:100%;background:#A78BFA;border-radius:9999px;"></div>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button type="button" data-confirm-cancel class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition">Cancel</button>
                <button type="button" data-confirm-accept class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-2"><span>${acceptLabel}</span></button>
            </div>`;
        // Aplicar etiquetas personalizadas
        box.querySelector("[data-confirm-cancel]").textContent = cancelLabel;
        document.body.appendChild(box);

        requestAnimationFrame(() => {
            box.style.opacity = "1";
            box.style.transform = "translateY(0)";
        });

        const stopBar = () => {
            if (rafId) cancelAnimationFrame(rafId);
            rafId = null;
        };

        const done = (value) => {
            if (settled) return;
            settled = true;
            stopBar();
            clearTimeout(autoClose);
            box.style.opacity = "0";
            box.style.transform = "translateY(8px)";
            setTimeout(() => box.remove(), 200);
            resolve(value);
        };

        // Barra de descarga: inicia llena (100%) y baja hasta 0% en 10s.
        // Color igual al scrollbar del modal (#A78BFA).
        const bar = box.querySelector("[data-confirm-bar]");
        if (bar) {
            const start = performance.now();
            const duration = 10000;
            const tick = (now) => {
                if (settled) return;
                const p = Math.min((now - start) / duration, 1);
                bar.style.width = ((1 - p) * 100).toFixed(1) + "%";
                if (p < 1) {
                    rafId = requestAnimationFrame(tick);
                }
            };
            rafId = requestAnimationFrame(tick);
        }

        // Sin interacción en 10 segundos: el aviso desaparece solo.
        const autoClose = setTimeout(() => done(false), 10000);

        box.querySelector("[data-confirm-cancel]").addEventListener(
            "click",
            () => done(false),
        );
        box.querySelector("[data-confirm-accept]").addEventListener(
            "click",
            (e) => {
                const btn = e.currentTarget;
                const cancelBtn = box.querySelector("[data-confirm-cancel]");

                // Se ejecuta dentro del clic para que el navegador permita
                // abrir una pestaña (p. ej. WhatsApp) sin bloquearla.
                try {
                    if (typeof onAccept === "function") onAccept();
                } catch (error) {
                    console.warn("[showConfirm] onAccept:", error);
                }

                btn.disabled = true;
                if (cancelBtn) cancelBtn.disabled = true;
                btn.classList.add("opacity-70", "cursor-wait");
                btn.innerHTML = `<span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span><span>Procesando...</span>`;
                // Al aceptar: se detiene la descarga y la barra vuelve a
                // llenarse como espera hasta que hideConfirm() la cierre.
                stopBar();
                if (bar) {
                    bar.style.width = "0%";
                    void bar.offsetWidth;
                    const start = performance.now();
                    const duration = 10000;
                    const load = (now) => {
                        const p = Math.min((now - start) / duration, 1);
                        bar.style.width = (p * 100).toFixed(1) + "%";
                        if (p < 1 && document.body.contains(bar)) {
                            rafId = requestAnimationFrame(load);
                        }
                    };
                    rafId = requestAnimationFrame(load);
                }
                // No se cierra aquí: queda visible con espera hasta que
                // la operación termine y el llamador invoque hideConfirm().
                settled = true;
                clearTimeout(autoClose);
                resolve(true);
            },
        );
    });
};

// ── Cierra la confirmación global (tras terminar la operación) ──
window.hideConfirm = function () {
    const box = document.getElementById("app-confirm");
    if (!box) return;
    box.style.opacity = "0";
    box.style.transform = "translateY(8px)";
    setTimeout(() => box.remove(), 200);
};

// ── Aviso informativo global (esquina inferior derecha, con icono info) ──
// Se cierra solo a los 10 segundos, con barra de descarga #A78BFA.
window.showInfo = function ({ title = "Información", message = "" } = {}) {
    const existing = document.getElementById("app-info");
    if (existing) existing.remove();

    const box = document.createElement("div");
    box.id = "app-info";
    box.className =
        "fixed bottom-4 right-4 z-[10002] w-[320px] bg-white rounded-2xl border border-[#E5E7EB] shadow-lg p-4 transition-all duration-300";
    box.style.opacity = "0";
    box.style.transform = "translateY(8px)";
    box.innerHTML = `
        <div class="flex items-start gap-2.5 mb-3">
            <span class="w-7 h-7 rounded-full bg-[#F5F3FF] text-[#7C3AED] flex items-center justify-center shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-[#111827] mb-0.5">${title}</p>
                ${message ? `<p class="text-[11px] text-gray-500 leading-relaxed">${message}</p>` : ""}
            </div>
        </div>
        <div style="height:4px;background:#F3F4F6;border-radius:9999px;overflow:hidden;">
            <div data-info-bar style="height:100%;width:100%;background:#A78BFA;border-radius:9999px;"></div>
        </div>`;
    document.body.appendChild(box);

    requestAnimationFrame(() => {
        box.style.opacity = "1";
        box.style.transform = "translateY(0)";
    });

    let settled = false;
    const close = () => {
        if (settled) return;
        settled = true;
        if (rafId) cancelAnimationFrame(rafId);
        clearTimeout(autoClose);
        box.style.opacity = "0";
        box.style.transform = "translateY(8px)";
        setTimeout(() => box.remove(), 200);
    };

    // Barra de descarga: 100% → 0% en 10 segundos.
    const bar = box.querySelector("[data-info-bar]");
    const start = performance.now();
    const duration = 10000;
    let rafId = null;
    const tick = (now) => {
        if (settled) return;
        const p = Math.min((now - start) / duration, 1);
        if (bar) bar.style.width = ((1 - p) * 100).toFixed(1) + "%";
        if (p < 1) {
            rafId = requestAnimationFrame(tick);
        }
    };
    rafId = requestAnimationFrame(tick);

    const autoClose = setTimeout(close, 10000);
    box.addEventListener("click", close);
};

// ── Toast global ──
window.showToast = function (message, type = "success") {
    const existing = document.getElementById("app-toast");
    if (existing) existing.remove();

    const colors =
        type === "success"
            ? "bg-emerald-50 text-emerald-700 border-emerald-200"
            : "bg-red-50 text-red-700 border-red-200";

    const icon =
        type === "success"
            ? `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>`
            : `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>`;

    const toast = document.createElement("div");
    toast.id = "app-toast";
    toast.className = `fixed top-4 right-4 z-[10001] flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-medium shadow-lg ${colors} transition-all duration-300`;
    toast.innerHTML = `${icon} ${message}`;
    toast.style.opacity = "0";
    toast.style.transform = "translateY(-8px)";
    document.body.appendChild(toast);

    requestAnimationFrame(() => {
        toast.style.opacity = "1";
        toast.style.transform = "translateY(0)";
    });

    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.transform = "translateY(-8px)";
        setTimeout(() => toast.remove(), 300);
    }, 3000);
};

// ── Inicializar Alpine/icons en HTML insertado por AJAX ──
// innerHTML no ejecuta la inicialización de Alpine. Sin esto, los modales
// y botones con @click del contenido nuevo quedan inertes hasta refrescar.
window.initAdminTree = function (root) {
    if (!root || !window.Alpine) return;

    // Alpine marca con _x_marker cada nodo que ya inicializó. Volver a
    // inicializar un nodo montado lanza "Cannot redefine property: $nextTick"
    // y, al abortar el recorrido, los @click insertados quedan inertes.
    // Por eso solo inicializamos los nodos nuevos y aislamos los errores.
    const initNode = (node) => {
        if (!node || node.nodeType !== 1) return;

        if (node._x_marker) {
            // Nodo ya montado: procesar únicamente sus descendientes nuevos.
            Array.from(node.children).forEach(initNode);
            return;
        }

        try {
            window.Alpine.initTree(node);
        } catch (e) {
            console.warn("[initAdminTree] Alpine:", e);
            // Si un subárbol falla, sigue con el resto para no dejar
            // botones y modales sin inicializar.
            Array.from(node.children).forEach(initNode);
        }
    };

    initNode(root);

    try {
        createIcons({ icons });
    } catch (e) {
        console.warn("[initAdminTree] icons:", e);
    }
};

// ── Refresh page content (AJAX, sin parpadeo) ──
// Actualiza solo la tabla principal y el badge de notificaciones.
// NO recarga navbar ni sidebar para evitar parpadeo.
window.refreshPageContent = async function () {
    try {
        // 1. Actualizar badge de notificaciones vía AJAX
        refreshNotificationBadge();

        // 2. Fetch la página actual
        const res = await fetch(window.location.href, {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "text/html",
            },
        });

        if (!res.ok) return;

        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, "text/html");

        // Buscar la tabla de datos en la respuesta y reemplazarla
        const newTable = doc.querySelector("table");
        const currentMain = document.getElementById("app-main-content");

        if (newTable && currentMain) {
            const currentTable = currentMain.querySelector("table");
            if (currentTable) {
                // Reemplazar solo el contenedor de la tabla
                const newWrapper =
                    newTable.closest(".bg-white") || newTable.parentElement;
                const currentWrapper =
                    currentTable.closest(".bg-white") ||
                    currentTable.parentElement;

                if (newWrapper && currentWrapper) {
                    currentWrapper.innerHTML = newWrapper.innerHTML;
                    window.initAdminTree(currentWrapper);
                }
            }

            // Actualizar paginación si existe
            const pagNew = doc.querySelector("[x-ref]");
            const pagCurrent = currentMain.querySelector("[x-ref]");
            if (pagNew && pagCurrent && pagNew !== newTable?.parentElement) {
                pagCurrent.innerHTML = pagNew.innerHTML;
            }
        }
    } catch (e) {
        console.warn(
            "[refreshPageContent] AJAX failed, falling back to reload:",
            e,
        );
        window.location.reload();
    }
};

// ── Actualizar badge de notificaciones vía AJAX ──
window.refreshNotificationBadge = async function () {
    try {
        const res = await fetch("/admin/api/notifications/count", {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        });

        if (!res.ok) return;

        const data = await res.json();
        const count = data.count || 0;

        // Actualizar Alpine store del notificationBell
        if (typeof Alpine !== "undefined") {
            // Buscar el componente Alpine del bell y actualizar su count
            const bellEl = document.querySelector(
                '[x-data="notificationBell"]',
            );
            if (bellEl && bellEl._x_dataStack) {
                const bellData = bellEl._x_dataStack[0];
                if (bellData) {
                    bellData.count = count;
                    bellData.fetched = false; // Forzar refetch del dropdown la próxima vez
                }
            }
        }
    } catch (e) {
        console.warn("[refreshNotificationBadge] Error:", e);
    }
};

import "./dashboard";
import "./inventory";
import "./navigation";
import "./notifications";
import "./orders";
import "./settings";
import "./system-status";

Alpine.start();
createIcons({ icons });

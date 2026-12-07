/**
 * SPA-like navigation for Style
 *
 * Intercepts sidebar/navbar link clicks and fetches pages via AJAX.
 * Only the <main> content is swapped — sidebar and navbar stay untouched.
 * Falls back to full page navigation for non-HTML or error responses.
 */
(function () {
    "use strict";

    // ── State ──
    let currentUrl = window.location.href;
    let isNavigating = false;

    // ── DOM helpers ──
    const mainContent = () => document.getElementById("app-main-content");

    function showLoading() {
        const el = mainContent();
        if (!el) return;
        el.style.opacity = "0.4";
        el.style.transition = "opacity 0.15s";
        el.style.pointerEvents = "none";
    }

    function hideLoading() {
        const el = mainContent();
        if (!el) return;
        el.style.opacity = "1";
        el.style.pointerEvents = "";
    }

    /**
     * Notify the sidebar of a route change via CustomEvent.
     * The sidebar listens for @spa-navigate.window and calls initSidebar(path)
     * which updates both currentPath (for active highlighting) and
     * openSection (for section expansion) via Alpine reactivity.
     */
    function updateSidebarActiveState(pathname) {
        window.dispatchEvent(
            new CustomEvent("spa-navigate", {
                detail: { path: pathname },
            }),
        );
    }

    // ── Core navigation ──
    async function navigateTo(url, pushState = true) {
        if (isNavigating) return;

        // Normalize URLs for comparison. On browser back/forward the
        // location has already changed, so only compare on new navigations.
        if (pushState) {
            try {
                const a = new URL(url, window.location.origin);
                const b = new URL(window.location.href);
                if (a.pathname + a.search === b.pathname + b.search) return;
            } catch {
                return;
            }
        }

        isNavigating = true;
        showLoading();

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: "text/html",
                    "X-Spa-Navigation": "1",
                },
                credentials: "same-origin",
            });

            if (!response.ok) {
                window.location.href = url;
                return;
            }

            const contentType = response.headers.get("content-type") || "";
            if (!contentType.includes("text/html")) {
                window.location.href = url;
                return;
            }

            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, "text/html");
            const newMain = doc.getElementById("app-main-content");

            if (!newMain) {
                window.location.href = url;
                return;
            }

            // Replace content
            const current = mainContent();
            if (current) {
                current.innerHTML = newMain.innerHTML;
                // Los <script> no se ejecutan con innerHTML: re-crearlos para
                // que las páginas (p.ej. Inventario) puedan setear window.*
                executeScripts(current);
                // Actualizar variables globales para inventario
                updateGlobalVariables(current);
            }

            // Dispatch event for pages that need to re-initialize (e.g. charts)
            window.dispatchEvent(new CustomEvent("spa-content-ready"));

            // Update URL
            if (pushState) {
                history.pushState({}, "", url);
            }

            const newUrl = new URL(url, window.location.origin);
            currentUrl = newUrl.href;

            // Update page title
            const newTitle = doc.querySelector("title");
            if (newTitle) document.title = newTitle.textContent;

            hideLoading();

            // Re-initialize Alpine.js components en el nuevo contenido
            reinitAlpine();

            // Update sidebar active link highlighting + expanded section
            updateSidebarActiveState(newUrl.pathname);
        } catch (error) {
            console.error("SPA navigation failed:", error);
            window.location.href = url;
        } finally {
            isNavigating = false;
        }
    }

    // ── Ejecutar <script> del contenido intercambiado ──
    // innerHTML no ejecuta <script>; los re-creamos para que corran.
    function executeScripts(container) {
        if (!container) return;
        container.querySelectorAll("script").forEach((oldScript) => {
            const newScript = document.createElement("script");
            Array.from(oldScript.attributes).forEach((attr) => {
                newScript.setAttribute(attr.name, attr.value);
            });
            if (!oldScript.src) {
                newScript.textContent = oldScript.textContent;
            }
            oldScript.replaceWith(newScript);
        });
    }

    // ── Actualizar variables globales para inventario ──
    function updateGlobalVariables(container) {
        if (!container) return;
        // Buscar scripts que definen window.*Data
        container.querySelectorAll("script").forEach((script) => {
            const content = script.textContent;
            if (
                content.includes("window.categoriesData") ||
                content.includes("window.collectionsData") ||
                content.includes("window.colorsData") ||
                content.includes("window.sizesData")
            ) {
                // Ejecutar el script en el contexto global de forma segura
                try {
                    const func = new Function(content);
                    func();
                } catch (e) {
                    console.warn(
                        "[navigation] Error updating global variables:",
                        e,
                    );
                }
            }
        });
    }

    // ── Re-initialize Alpine.js components ──
    // El contenido insertado con innerHTML no siempre alcanza a ser
    // inicializado por el observer de Alpine (los modales quedan con
    // x-cloak y sus @click sin efecto). Inicializamos explícitamente el
    // árbol recién insertado; initAdminTree ignora errores de doble init.
    function reinitAlpine() {
        const current = mainContent();
        if (current && typeof window.initAdminTree === "function") {
            window.initAdminTree(current);
        }
    }

    // ── Link click interception ──
    document.addEventListener("click", function (e) {
        const link = e.target.closest("a[href]");
        if (!link) return;

        const href = link.getAttribute("href");
        if (!href) return;

        // Skip download links (e.g. CSV/Excel exports via blob URLs)
        if (link.hasAttribute("download")) return;

        // Skip non-navigation links
        if (
            href === "#" ||
            href.startsWith("javascript:") ||
            href.startsWith("mailto:") ||
            href.startsWith("tel:")
        )
            return;

        // Skip external links
        let targetUrl;
        try {
            targetUrl = new URL(href, window.location.origin);
            if (targetUrl.origin !== window.location.origin) return;
        } catch {
            return;
        }

        // Another handler (e.g. pagination AJAX) already handled this link
        if (e.defaultPrevented) return;

        // Skip modifier key clicks (open in new tab, etc.)
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        // Skip hash-only changes on same page
        const current = new URL(window.location.href);
        if (
            targetUrl.pathname === current.pathname &&
            targetUrl.search === current.search &&
            targetUrl.hash
        ) {
            return;
        }

        e.preventDefault();

        navigateTo(targetUrl.href);
    });

    // ── Browser back/forward ──
    window.addEventListener("popstate", function () {
        const newUrl = window.location.href;
        if (newUrl !== currentUrl) {
            navigateTo(newUrl, false);
        }
    });

    // ── Profile form AJAX submission ──
    function initProfileForms() {
        // Profile info form
        const profileForm = document.getElementById("profile-update-form");
        if (profileForm) {
            profileForm.addEventListener("submit", function (e) {
                e.preventDefault();
                submitProfileForm(profileForm);
            });
        }

        // Password form (use stable id)
        const passwordForm = document.getElementById("password-change-form");
        if (passwordForm) {
            passwordForm.addEventListener("submit", function (e) {
                e.preventDefault();
                submitPasswordForm(passwordForm);
            });
        }
    }

    async function submitProfileForm(form) {
        const button = document.getElementById("profile-submit-button");
        if (button) {
            button.disabled = true;
            button.textContent = "Guardando...";
        }

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: "POST",
                headers: {
                    "X-Spa-Navigation": "1",
                    Accept: "text/html",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
                body: formData,
                credentials: "same-origin",
            });

            if (response.redirected) {
                const redirectUrl = response.url;
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, "text/html");
                const newMain = doc.getElementById("app-main-content");

                if (newMain) {
                    const current = mainContent();
                    if (current) current.innerHTML = newMain.innerHTML;
                    currentUrl = redirectUrl;
                    history.pushState({}, "", redirectUrl);
                    reinitAlpine();
                    initProfileForms();
                    syncNavbarAvatars(newMain);
                }

                showProfileFlash("Perfil actualizado correctamente", "success");
            } else {
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, "text/html");
                const newMain = doc.getElementById("app-main-content");

                if (newMain) {
                    const current = mainContent();
                    if (current) current.innerHTML = newMain.innerHTML;
                    reinitAlpine();
                    initProfileForms();
                    syncNavbarAvatars(newMain);
                } else {
                    // Fallback: middleware may have wrapped extracted content
                    const wrapped = doc.querySelector(
                        "[id='app-main-content']",
                    );
                    if (wrapped) syncNavbarAvatars(wrapped);
                }

                showProfileFlash("Perfil actualizado correctamente", "success");
            }
        } catch (error) {
            console.error("Profile form error:", error);
            form.submit();
        } finally {
            if (button) {
                button.disabled = false;
                button.textContent = "Guardar cambios";
            }
        }
    }

    function syncNavbarAvatars(profileContent) {
        const profileAvatar = profileContent.querySelector("#avatar-preview");
        if (!profileAvatar) return;

        const avatarUrl = profileAvatar.getAttribute("src");
        if (!avatarUrl) return;

        [
            document.getElementById("navbar-user-avatar"),
            document.getElementById("navbar-user-avatar-dropdown"),
        ].forEach((avatar) => {
            if (!avatar) return;
            avatar.src = avatarUrl;
            avatar.onerror = function () {
                this.src = "/images/default-avatar.jpg?v=" + Date.now();
            };
        });
    }

    async function submitPasswordForm(form) {
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn?.textContent;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = "Guardando...";
        }

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: "POST",
                headers: {
                    "X-Spa-Navigation": "1",
                    Accept: "text/html",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
                body: formData,
                credentials: "same-origin",
            });

            if (response.redirected) {
                const redirectUrl = response.url;
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, "text/html");
                const newMain = doc.getElementById("app-main-content");

                if (newMain) {
                    const current = mainContent();
                    if (current) current.innerHTML = newMain.innerHTML;
                    currentUrl = redirectUrl;
                    history.pushState({}, "", redirectUrl);
                    reinitAlpine();
                    initProfileForms();
                }

                showProfileFlash(
                    "Contraseña actualizada correctamente",
                    "success",
                );
            } else if (response.status === 422) {
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, "text/html");
                const newMain = doc.getElementById("app-main-content");

                if (newMain) {
                    const current = mainContent();
                    if (current) current.innerHTML = newMain.innerHTML;
                    reinitAlpine();
                    initProfileForms();
                }
            }
        } catch (error) {
            console.error("Password form error:", error);
            form.submit();
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }
    }

    // ── Flash message helper ──
    function showProfileFlash(message, type = "success") {
        const existing = document.getElementById("spa-flash-message");
        if (existing) existing.remove();

        const colors =
            type === "success"
                ? "bg-emerald-50 text-emerald-700 border-emerald-200"
                : "bg-red-50 text-red-700 border-red-200";

        const container = mainContent();
        if (!container) return;

        const flash = document.createElement("div");
        flash.id = "spa-flash-message";
        flash.className = `fixed top-4 right-4 z-[10001] px-4 py-2.5 rounded-xl border text-xs font-medium shadow-lg ${colors} transition-all duration-300`;
        flash.textContent = message;
        flash.style.opacity = "0";
        flash.style.transform = "translateY(-8px)";
        document.body.appendChild(flash);

        requestAnimationFrame(() => {
            flash.style.opacity = "1";
            flash.style.transform = "translateY(0)";
        });

        setTimeout(() => {
            flash.style.opacity = "0";
            flash.style.transform = "translateY(-8px)";
            setTimeout(() => flash.remove(), 300);
        }, 3000);
    }

    // ── Initialize ──
    document.addEventListener("DOMContentLoaded", function () {
        initProfileForms();
    });

    if (typeof Alpine !== "undefined") {
        initProfileForms();
    }
})();

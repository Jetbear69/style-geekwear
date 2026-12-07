/**
 * notifications.js
 *
 * Maneja el badge de notificaciones y el dropdown en el navbar.
 * Carga el conteo de no leídas al iniciar y lo actualiza cada 60s.
 * Al abrir el dropdown, carga las notificaciones vía AJAX.
 * Al hacer click en una notificación, la marca como leída y redirige.
 */

document.addEventListener("alpine:init", () => {
    Alpine.data("notificationBell", () => ({
        // ── State ──
        open: false,
        count: 0,
        notifications: [],
        loading: false,
        fetched: false,

        // ── Init ──
        init() {
            this.fetchCount();

            // Actualizar conteo cada 60 segundos
            setInterval(() => this.fetchCount(), 60000);
        },

        // ── Fetch badge count ──
        async fetchCount() {
            try {
                const res = await fetch("/admin/api/notifications/count", {
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        Accept: "application/json",
                    },
                });

                if (res.ok) {
                    const data = await res.json();
                    this.count = data.count || 0;
                }
            } catch (e) {
                console.error("[notifications] Error fetching count:", e);
            }
        },

        // ── Fetch notifications list ──
        async fetchNotifications() {
            if (this.fetched) return;

            this.loading = true;

            try {
                const res = await fetch("/admin/api/notifications", {
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        Accept: "application/json",
                    },
                });

                if (res.ok) {
                    const data = await res.json();
                    this.notifications = data.notifications || [];
                    this.fetched = true;
                }
            } catch (e) {
                console.error("[notifications] Error fetching list:", e);
            } finally {
                this.loading = false;
            }
        },

        // ── Toggle dropdown ──
        async toggle() {
            this.open = !this.open;

            if (this.open) {
                this.fetched = false;
                await this.fetchNotifications();
            }
        },

        // ── Click on notification → mark as read + redirect ──
        async clickNotification(notification) {
            try {
                const res = await fetch(
                    `/admin/api/notifications/${notification.id}/click`,
                    {
                        method: "POST",
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            Accept: "application/json",
                            "X-CSRF-TOKEN":
                                document.querySelector(
                                    'meta[name="csrf-token"]',
                                )?.content || "",
                        },
                    },
                );

                if (res.ok) {
                    const data = await res.json();

                    // Actualizar estado local (solo read_at, NO decrementar count)
                    // El count solo baja cuando la notificación se resuelve vía evaluate()
                    notification.read_at = new Date().toISOString();

                    // Cerrar dropdown
                    this.open = false;

                    // Navegar a la URL
                    if (data.url) {
                        const targetUrl = new URL(
                            data.url,
                            window.location.origin,
                        );

                        // Si la URL tiene open_edit y ya estamos en inventario,
                        // abrir el modal directamente sin navegar
                        const editId = targetUrl.searchParams.get("open_edit");
                        if (
                            editId &&
                            window.location.pathname === targetUrl.pathname
                        ) {
                            // Ya estamos en inventario → abrir modal directamente
                            if (
                                typeof Alpine !== "undefined" &&
                                Alpine.store("editInventory")
                            ) {
                                Alpine.store("editInventory").openModal({
                                    id: parseInt(editId),
                                });
                                // Limpiar el parámetro de la URL
                                window.history.replaceState(
                                    {},
                                    "",
                                    targetUrl.pathname,
                                );
                            }
                            return;
                        }

                        window.location.href = data.url;
                    }
                }
            } catch (e) {
                console.error(
                    "[notifications] Error clicking notification:",
                    e,
                );
            }
        },

        // ── Helpers ──
        getNotificationIconColor(type) {
            switch (type) {
                case "OUT_OF_STOCK":
                case "PAYMENT_PENDING_URGENT":
                    return "text-red-500";
                case "LOW_STOCK":
                case "PAYMENT_PENDING":
                    return "text-amber-500";
                default:
                    return "text-gray-400";
            }
        },

        getNotificationBorderClass(type) {
            switch (type) {
                case "OUT_OF_STOCK":
                case "PAYMENT_PENDING_URGENT":
                    return "border-l-red-400";
                case "LOW_STOCK":
                case "PAYMENT_PENDING":
                    return "border-l-amber-400";
                default:
                    return "border-l-gray-300";
            }
        },
    }));
});

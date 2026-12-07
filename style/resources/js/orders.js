document.addEventListener("alpine:init", () => {
    Alpine.data("ordersTable", () => ({
        open: false,
        orderId: null,
        cancelReason: "",
        init() {
            document.addEventListener("open-order-cancel", (e) => {
                this.orderId = e.detail?.id;
                this.cancelReason = "";
                this.open = true;
            });
        },
        closeModal() {
            this.open = false;
            this.orderId = null;
            this.cancelReason = "";
        },
        async confirmCancel() {
            if (!this.orderId) return;
            try {
                const response = await fetch(
                    `/admin/orders/${this.orderId}/cancel`,
                    {
                        method: "POST",
                        headers: {
                            Accept: "application/json",
                            "Content-Type": "application/json",
                            "X-Requested-With": "XMLHttpRequest",
                            "X-CSRF-TOKEN":
                                document.querySelector("meta[name=csrf-token]")
                                    ?.content || "",
                        },
                        credentials: "same-origin",
                        body: JSON.stringify({ reason: this.cancelReason }),
                    },
                );
                const data = await response.json();
                if (data.success) {
                    this.closeModal();
                    window.dispatchEvent(new CustomEvent("order-created"));
                    showToast("El pedido fue cancelado correctamente", "error");
                } else {
                    showToast(data.message || "Error al cancelar el pedido.", "error");
                }
            } catch (error) {
                showToast(error.message || "Error al cancelar el pedido.", "error");
            }
        },
    }));
    Alpine.data("newOrderModal", (config = {}) => ({
        open: false,
        submitting: false,
        productsSearchUrl: config.searchUrl || "",
        form: {
            customer_name: "",
            dni: "",
            phone: "",
            email: "",
            origin: "Manual",
            type: "Venta",
            order_number: "",
            address: "",
            district: "",
            attention: "Cliente Demo",
            payment_status: "Pagado",
            payment_method: "",
            note: "",
            shipping_type: "Express",
            shipping_cost: "0.00",
            date: "",
        },
        items: [],
        serviceItems: [],
        errors: {},
        // Cliente search
        customerSearchQuery: "",
        customerSearchResults: [],
        customerSearchOpen: false,
        selectedCustomerId: null,
        customerSearchDebounce: null,
        // Producto search
        productSearchQuery: "",
        productSearchResults: [],
        productSearchOpen: false,
        productSearchDebounce: null,
        productSearchItemIndex: null,

        init() {
            this.resetForm();
        },

        initSearchRoutes(url) {
            if (url) {
                this.productsSearchUrl = url;
            }
        },

        resetForm() {
            this.form = {
                customer_name: "",
                dni: "",
                phone: "",
                email: "",
                origin: "Manual",
                type: "Venta",
                order_number: "",
                address: "",
                district: "",
                attention: "Cliente Demo",
                payment_status: "Pagado",
                payment_method: "",
                note: "",
                shipping_type: "Express",
                shipping_cost: "0.00",
                date: new Date().toLocaleString("es-PE", {
                    day: "2-digit",
                    month: "2-digit",
                    year: "numeric",
                    hour: "2-digit",
                    minute: "2-digit",
                }),
            };
            this.items = [];
            this.serviceItems = [];
            this.errors = {};
            this.customerSearchQuery = "";
            this.customerSearchResults = [];
            this.customerSearchOpen = false;
            this.selectedCustomerId = null;
            this.productSearchQuery = "";
            this.productSearchResults = [];
            this.productSearchOpen = false;
            this.productSearchItemIndex = null;
            this.addItem();
            this.addServiceItem();
        },

        async fetchNextOrderNumber() {
            try {
                const response = await fetch("/admin/orders/next-number", {
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        Accept: "application/json",
                    },
                    credentials: "same-origin",
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                if (data.order_number) {
                    this.form.order_number = data.order_number;
                }
            } catch (error) {
                console.warn(
                    "[newOrder] No se pudo cargar el correlativo:",
                    error,
                );
            }
        },

        openModal() {
            this.initSearchRoutes(this.productsSearchUrl);
            this.resetForm();
            this.fetchNextOrderNumber();
            this.open = true;
            document.body.style.overflow = "hidden";
        },

        closeModal() {
            this.open = false;
            document.body.style.overflow = "";
        },

        addItem() {
            this.items.push({
                product_name: "",
                product_id: null,
                size: "",
                quantity: "",
                unit_price: 0,
                subtotal: 0,
                product_selected: false,
                searchQuery: "",
                searchResults: [],
                searchOpen: false,
                availableSizes: [],
            });
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        addServiceItem() {
            this.serviceItems.push({
                service_type: "",
                description: "",
                price: 0,
                subtotal: 0,
            });
        },

        removeServiceItem(index) {
            if (this.serviceItems.length > 1) {
                this.serviceItems.splice(index, 1);
            }
        },

        get subTotal() {
            if (this.form.type === "Venta") {
                return this.items.reduce(
                    (sum, item) =>
                        sum + (parseInt(item.quantity) || 0) * item.unit_price,
                    0,
                );
            } else {
                return this.serviceItems.reduce(
                    (sum, item) => sum + item.price,
                    0,
                );
            }
        },

        get grandTotal() {
            return this.subTotal + (parseFloat(this.form.shipping_cost) || 0);
        },

        // Buscar clientes
        async searchCustomers(query) {
            if (!query || query.length < 2) {
                this.customerSearchResults = [];
                this.customerSearchOpen = false;
                return;
            }

            clearTimeout(this.customerSearchDebounce);
            this.customerSearchDebounce = setTimeout(async () => {
                try {
                    const response = await fetch(
                        `/admin/customers/search?q=${encodeURIComponent(query)}`,
                        {
                            headers: {
                                "X-Requested-With": "XMLHttpRequest",
                                Accept: "application/json",
                            },
                            credentials: "same-origin",
                        },
                    );

                    if (!response.ok) return;

                    const data = await response.json();
                    this.customerSearchResults = data.customers || [];
                    this.customerSearchOpen =
                        this.customerSearchResults.length > 0;
                } catch (e) {
                    console.warn("[searchCustomers] Error:", e);
                }
            }, 200);
        },

        selectCustomer(customer) {
            this.form.customer_name = customer.full_name;
            this.form.dni = customer.dni || "";
            this.form.phone = customer.phone || "";
            this.form.email = customer.email || "";
            // Pedidos creados desde el panel siempre son Manual (STORE).
            this.form.origin = "Manual";
            this.selectedCustomerId = customer.id;
            this.customerSearchQuery = customer.full_name;
            this.customerSearchResults = [];
            this.customerSearchOpen = false;
        },

        onCustomerInput(value) {
            this.customerSearchQuery = value;
            this.searchCustomers(value);
            if (!value.trim()) {
                this.selectedCustomerId = null;
                this.form.dni = "";
                this.form.phone = "";
                this.form.email = "";
                this.form.origin = "Manual";
            }
        },

        onCustomerBlur() {
            setTimeout(() => {
                this.customerSearchOpen = false;
            }, 200);
        },

        onCustomerKeydown(event) {
            if (
                event.key === "Enter" &&
                this.customerSearchResults.length > 0
            ) {
                event.preventDefault();
                this.selectCustomer(this.customerSearchResults[0]);
            }
            if (event.key === "Escape") {
                this.customerSearchOpen = false;
            }
        },

        // Buscar productos
        async searchProducts(query, itemIndex) {
            console.log(
                "[searchProducts] Called with:",
                query,
                "index:",
                itemIndex,
                "URL:",
                this.productsSearchUrl,
            );
            if (!query || query.length < 2) {
                this.productSearchResults = [];
                this.productSearchOpen = false;
                console.log("[searchProducts] Query too short, returning");
                return;
            }

            clearTimeout(this.productSearchDebounce);
            this.productSearchDebounce = setTimeout(async () => {
                try {
                    console.log(
                        "[searchProducts] Fetching from:",
                        `${this.productsSearchUrl}?q=${encodeURIComponent(query)}`,
                    );
                    const response = await fetch(
                        `${this.productsSearchUrl}?q=${encodeURIComponent(query)}`,
                        {
                            headers: {
                                "X-Requested-With": "XMLHttpRequest",
                                Accept: "application/json",
                            },
                            credentials: "same-origin",
                        },
                    );

                    console.log(
                        "[searchProducts] Response status:",
                        response.status,
                    );
                    if (!response.ok) {
                        console.log("[searchProducts] Response not OK");
                        return;
                    }

                    const data = await response.json();
                    console.log("[searchProducts] Response data:", data);
                    this.productSearchResults = data.products || [];
                    this.productSearchOpen =
                        this.productSearchResults.length > 0;
                    console.log(
                        "[searchProducts] Results:",
                        this.productSearchResults.length,
                        "Open:",
                        this.productSearchOpen,
                    );
                } catch (e) {
                    console.error("[searchProducts] Error:", e);
                }
            }, 200);
        },

        selectProduct(product, itemIndex) {
            this.items[itemIndex].product_name = product.name;
            this.items[itemIndex].product_id = product.id;
            this.items[itemIndex].unit_price = product.price || 0;
            this.items[itemIndex].size = "";
            this.items[itemIndex].product_selected = true;
            this.items[itemIndex].searchQuery = product.name;
            this.items[itemIndex].availableSizes = product.sizes || []; // Guardar tallas disponibles
            this.productSearchQuery = product.name;
            this.productSearchResults = [];
            this.productSearchOpen = false;
        },

        onProductInput(value, itemIndex) {
            console.log(
                "[onProductInput] Called with:",
                value,
                "index:",
                itemIndex,
            );
            this.items[itemIndex].searchQuery = value;
            this.productSearchQuery = value;
            this.productSearchItemIndex = itemIndex;
            this.searchProducts(value, itemIndex);
            if (!value.trim()) {
                this.items[itemIndex].product_selected = false;
                this.items[itemIndex].product_id = null;
                this.items[itemIndex].size = "";
                this.items[itemIndex].unit_price = 0;
                this.items[itemIndex].product_name = "";
            }
        },

        onProductBlur(itemIndex) {
            setTimeout(() => {
                this.productSearchOpen = false;
            }, 200);
        },

        onProductKeydown(event, itemIndex) {
            if (event.key === "Enter" && this.productSearchResults.length > 0) {
                event.preventDefault();
                this.selectProduct(this.productSearchResults[0], itemIndex);
            }
            if (event.key === "Escape") {
                this.productSearchOpen = false;
            }
        },

        submit() {
            // Validar campos obligatorios
            if (!this.selectedCustomerId) {
                showToast("Selecciona un cliente", "error");
                return;
            }
            if (!this.form.type) {
                showToast("Selecciona el tipo de pedido", "error");
                return;
            }
            if (!this.form.address.trim()) {
                showToast("Ingresa la dirección de entrega", "error");
                return;
            }
            if (!this.form.payment_method) {
                showToast("Selecciona el método de pago", "error");
                return;
            }
            if (!this.form.shipping_type) {
                showToast("Selecciona el tipo de envío", "error");
                return;
            }
            if (this.form.shipping_type) {
                const cost = parseFloat(this.form.shipping_cost);
                if (isNaN(cost) || cost < 0) {
                    showToast("Ingresa un costo de envío válido", "error");
                    return;
                }
            }

            // Validar items si es Venta
            if (this.form.type === "Venta") {
                const validItems = this.items.filter(
                    (item) => item.product_id && item.quantity > 0,
                );
                if (validItems.length === 0) {
                    showToast("Agrega al menos un producto con cantidad", "error");
                    return;
                }
                for (const item of validItems) {
                    if (!item.size) {
                        showToast("Selecciona la talla para todos los productos", "error");
                        return;
                    }
                }
            }

            // Preparar datos como JSON
            const items =
                this.form.type === "Venta"
                    ? this.items
                          .filter(
                              (i) =>
                                  i.product_id &&
                                  (parseInt(i.quantity) || 0) > 0,
                          )
                          .map((i) => ({
                              product_id: i.product_id,
                              quantity: parseInt(i.quantity) || 0,
                              unit_price: i.unit_price,
                              size: i.size,
                          }))
                    : this.serviceItems
                          .filter((i) => i.service_type && i.price > 0)
                          .map((i) => ({
                              service_type: i.service_type,
                              description: i.description,
                              price: i.price,
                          }));

            const payload = {
                _token:
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                customer_id: this.selectedCustomerId,
                address: this.form.address,
                phone: this.form.phone || "",
                district: this.form.district || "",
                note: this.form.note || "",
                type: this.form.type,
                attention: this.form.attention,
                origin: this.form.origin,
                payment_status: this.form.payment_status,
                payment_method: this.form.payment_method,
                shipping_type:
                    this.form.shipping_type === "Courier"
                        ? "COURIER"
                        : "EXPRESS",
                shipping_cost: parseFloat(this.form.shipping_cost) || 0,
                items: items,
            };

            this.submitting = true;

            fetch("/admin/orders", {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify(payload),
            })
                .then(async (response) => {
                    const contentType =
                        response.headers.get("content-type") || "";
                    const text = await response.text();

                    if (
                        !response.ok ||
                        !contentType.includes("application/json")
                    ) {
                        let message = "Error al crear el pedido.";
                        try {
                            const data = JSON.parse(text);
                            message = data.message || message;
                        } catch {
                            message = text || message;
                        }
                        throw new Error(message);
                    }

                    return JSON.parse(text);
                })
                .then(async (data) => {
                    if (data.success) {
                        this.closeModal();
                        window.dispatchEvent(new CustomEvent("order-created"));
                        showToast("Pedido creado correctamente", "success");
                    } else {
                        throw new Error(
                            data.message || "Error al crear el pedido",
                        );
                    }
                })
                .catch((error) => {
                    showToast(error.message || "Error al crear el pedido", "error");
                })
                .finally(() => {
                    this.submitting = false;
                });
        },
    }));
});

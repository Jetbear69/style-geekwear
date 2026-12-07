// Inventory registration store definition
// This file exports the store definition, registration happens in app.js
export const regInventoryStore = {
    open: false,
    tab: "producto",
    tabs: [
        { key: "producto", label: "Producto" },
        { key: "categoria", label: "Categoría" },
        { key: "coleccion", label: "Colección" },
        { key: "color", label: "Color" },
    ],
    categories: [],
    collections: [],
    colors: [],
    sizes: [],
    refreshCatalogData() {
        this.categories = (window.categoriesData || []).map((c) => ({
            ...c,
            editing: false,
        }));
        this.collections = (window.collectionsData || []).map((c) => ({
            ...c,
            editing: false,
        }));
        this.colors = (window.colorsData || []).map((c) => ({
            ...c,
            editing: false,
        }));
        this.sizes = window.sizesData || [];
    },
    form: {
        name: "",
        sku: "",
        category_id: "",
        collection_id: "",
        color_id: "",
        short_description: "",
        main_image_preview: "",
        additional_previews: ["", "", ""],
        price: "",
        cost: "",
        availability: "",
        status: "ACTIVE",
    },
    mainImageFile: null,
    additionalImageFiles: {},
    generateSku() {
        if (!this.form.category_id) return;
        const category = this.categories.find(
            (c) => c.id == this.form.category_id,
        );
        if (!category) return;

        // El prefijo se fija al crear la categoría y no cambia al renombrarla.
        const prefix = (
            category.sku_prefix ||
            category.name
                .normalize("NFD")
                .replace(/[\u0300-\u036f]/g, "")
                .slice(0, 2)
        ).toUpperCase();

        const regex = new RegExp("^ST-" + prefix + "-\\d+$");
        const existingSkus = window.productsSkuData || [];
        const matches = existingSkus
            .filter((sku) => regex.test(sku || ""))
            .map((sku) => parseInt((sku || "").split("-").pop() || "0", 10));

        const next = matches.length ? Math.max(...matches) + 1 : 1;
        this.form.sku = `ST-${prefix}-${String(next).padStart(5, "0")}`;
    },
    categoryForm: { name: "", status: "ACTIVE" },
    collectionForm: { name: "", status: "ACTIVE" },
    colorForm: { name: "", status: "ACTIVE" },
    variants: [],
    errors: {},
    saving: false,
    submitting: false,
    openModal() {
        this.refreshCatalogData();
        this.open = true;
        document.body.style.overflow = "hidden";
        this.generateSku();
        this.variants = [];
    },
    closeModal() {
        this.open = false;
        document.body.style.overflow = "";
        this.tab = "producto";
        this.form = {
            name: "",
            sku: "",
            category_id: "",
            collection_id: "",
            color_id: "",
            short_description: "",
            main_image_preview: "",
            additional_previews: ["", "", ""],
            price: "",
            cost: "",
            availability: "",
            status: "ACTIVE",
        };
        this.mainImageFile = null;
        this.additionalImageFiles = {};
        this.variants = [];
        this.errors = {};
    },
    submit() {
        if (this.tab === "categoria") {
            this.addCategory(true);
            return;
        }
        if (this.tab === "coleccion") {
            this.addCollection(true);
            return;
        }
        if (this.tab === "color") {
            this.addColor(true);
            return;
        }

        if (
            !this.form.name.trim() ||
            !this.form.category_id ||
            !this.form.color_id ||
            this.form.price === "" ||
            this.form.cost === ""
        ) {
            showToast("Por favor completa los campos obligatorios del producto.", "error");
            return;
        }

        if (
            this.form.price !== "" &&
            !/^\d*\.?\d{0,2}$/.test(this.form.price)
        ) {
            showToast("El precio de venta debe ser un número positivo con máximo 2 decimales.", "error");
            return;
        }
        if (this.form.cost !== "" && !/^\d*\.?\d{0,2}$/.test(this.form.cost)) {
            showToast("El costo debe ser un número positivo con máximo 2 decimales.", "error");
            return;
        }

        for (let i = 0; i < this.variants.length; i++) {
            const v = this.variants[i];
            if (!v.size_id) continue;
            const stock = v.stock;
            const minStock = v.minimum_stock;
            if (
                stock !== "" &&
                stock !== null &&
                (!Number.isInteger(Number(stock)) || Number(stock) < 0)
            ) {
                showToast(`El Stock Inicial de la talla #${i + 1} debe ser un número entero positivo.`, "error");
                return;
            }
            if (
                minStock !== "" &&
                minStock !== null &&
                (!Number.isInteger(Number(minStock)) || Number(minStock) < 0)
            ) {
                showToast(`El Stock Mínimo de la talla #${i + 1} debe ser un número entero positivo.`, "error");
                return;
            }
        }

        const form = new FormData();
        form.append(
            "_token",
            document.querySelector('meta[name="csrf-token"]')?.content || "",
        );
        form.append("name", this.form.name);
        form.append("sku", this.form.sku);
        form.append("category_id", this.form.category_id);
        form.append("collection_id", this.form.collection_id || "");
        form.append("color_id", this.form.color_id);
        form.append("short_description", this.form.short_description);
        form.append("price", this.form.price);
        form.append("cost", this.form.cost);
        form.append("gender", this.form.gender || "");
        form.append("status", this.form.status);
        form.append("variants", JSON.stringify(this.variants));

        if (this.mainImageFile) {
            form.append("main_image", this.mainImageFile);
        }

        Object.values(this.additionalImageFiles).forEach((file) => {
            if (file) form.append("additional_images[]", file);
        });

        this.submitting = true;

        fetch("/admin/inventory", {
            method: "POST",
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: form,
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al guardar el producto.";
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
                this.closeModal();

                // Refrescar la tabla yendo a la primera página sin filtros
                // para asegurar que el nuevo producto sea visible
                const baseUrl =
                    window.location.origin + window.location.pathname;
                try {
                    const tableRes = await fetch(baseUrl, {
                        headers: {
                            Accept: "text/html",
                            "X-Requested-With": "XMLHttpRequest",
                        },
                        credentials: "same-origin",
                    });
                    if (tableRes.ok) {
                        const html = await tableRes.text();
                        const doc = new DOMParser().parseFromString(
                            html,
                            "text/html",
                        );

                        const newContainer = doc.getElementById(
                            "inventory-table-container",
                        );
                        const currentContainer = document.getElementById(
                            "inventory-table-container",
                        );

                        if (newContainer && currentContainer) {
                            currentContainer.innerHTML = newContainer.innerHTML;
                            if (window.initAdminTree) {
                                window.initAdminTree(currentContainer);
                            }
                        }

                        const newPagination = doc.getElementById(
                            "inventory-pagination",
                        );
                        const currentPagination = document.getElementById(
                            "inventory-pagination",
                        );

                        if (newPagination && currentPagination) {
                            currentPagination.innerHTML =
                                newPagination.innerHTML;
                            if (window.initAdminTree) {
                                window.initAdminTree(currentPagination);
                            }
                        }

                        // Limpiar filtros y actualizar URL a la primera página
                        history.pushState({}, "", baseUrl);

                        // Actualizar la lista de SKUs para que el
                        // siguiente SKU generado sea el correlativo correcto
                        if (data.product?.sku) {
                            if (!window.productsSkuData)
                                window.productsSkuData = [];
                            window.productsSkuData.push(data.product.sku);
                        }
                    }
                } catch (e) {
                    console.error("Error refreshing table:", e);
                }

                // Toast de éxito
                showToast(
                    data.message || "Producto registrado correctamente",
                    "success",
                );
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            })
            .finally(() => {
                this.submitting = false;
            });
    },
    addVariant() {
        this.variants.push({
            size_id: this.sizes[0]?.id || "",
            sku: "",
            stock: "",
            minimum_stock: "",
            extra_stock: "",
            status: "ACTIVE",
        });
    },
    removeVariant(index) {
        this.variants.splice(index, 1);
    },
    sizeDisplayName(sizeId) {
        const size = this.sizes.find((s) => s.id == sizeId);
        if (!size) return "#";
        return size.name;
    },

    // ── Category CRUD ──
    addCategory(closeAfter = false) {
        if (!this.categoryForm.name.trim()) return;
        this.saving = true;
        fetch("/admin/categories", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                name: this.categoryForm.name,
                status: this.categoryForm.status,
            }),
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al guardar la categoría.";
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
            .then((data) => {
                this.categories.push({ ...data, editing: false });
                this.categoryForm.name = "";
                this.categoryForm.status = "ACTIVE";
                if (closeAfter) {
                    this.closeModal();
                }
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            })
            .finally(() => {
                this.saving = false;
            });
    },
    removeCategory(category) {
        if (!category.id) return;
        fetch("/admin/categories/" + category.id, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al eliminar la categoría.";
                    try {
                        const data = JSON.parse(text);
                        message = data.message || message;
                    } catch {
                        message = text || message;
                    }
                    throw new Error(message);
                }

                this.categories.splice(this.categories.indexOf(category), 1);
                if (window.categoriesData) {
                    const idx = window.categoriesData.findIndex(
                        (c) => c.id === category.id,
                    );
                    if (idx !== -1) window.categoriesData.splice(idx, 1);
                }
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            });
    },
    saveCategory(category) {
        if (!category.id) return;
        if (!category.name.trim()) {
            showToast("El nombre es obligatorio.", "error");
            return;
        }
        fetch("/admin/categories/" + category.id, {
            method: "PUT",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                name: category.name,
                status: category.status,
            }),
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al actualizar la categoría.";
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
            .then((data) => {
                Object.assign(category, data);
                category.editing = false;
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            });
    },

    // ── Collection CRUD ──
    addCollection(closeAfter = false) {
        if (!this.collectionForm.name.trim()) return;
        this.saving = true;
        fetch("/admin/collections", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                name: this.collectionForm.name,
                status: this.collectionForm.status,
            }),
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al guardar la colección.";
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
            .then((data) => {
                this.collections.push({ ...data, editing: false });
                this.collectionForm.name = "";
                this.collectionForm.status = "ACTIVE";
                if (closeAfter) {
                    this.closeModal();
                }
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            })
            .finally(() => {
                this.saving = false;
            });
    },
    removeCollection(collection) {
        if (!collection.id) return;
        fetch("/admin/collections/" + collection.id, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al eliminar la colección.";
                    try {
                        const data = JSON.parse(text);
                        message = data.message || message;
                    } catch {
                        message = text || message;
                    }
                    throw new Error(message);
                }

                this.collections.splice(
                    this.collections.indexOf(collection),
                    1,
                );
                if (window.collectionsData) {
                    const idx = window.collectionsData.findIndex(
                        (c) => c.id === collection.id,
                    );
                    if (idx !== -1) window.collectionsData.splice(idx, 1);
                }
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            });
    },
    saveCollection(collection) {
        if (!collection.id) return;
        if (!collection.name.trim()) {
            showToast("El nombre es obligatorio.", "error");
            return;
        }
        fetch("/admin/collections/" + collection.id, {
            method: "PUT",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                name: collection.name,
                status: collection.status,
            }),
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al actualizar la colección.";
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
            .then((data) => {
                Object.assign(collection, data);
                collection.editing = false;
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            });
    },

    // ── Color CRUD ──
    addColor(closeAfter = false) {
        if (!this.colorForm.name.trim()) return;
        this.saving = true;
        fetch("/admin/colors", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                name: this.colorForm.name,
                status: this.colorForm.status,
            }),
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al guardar el color.";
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
            .then((data) => {
                this.colors.push({ ...data, editing: false });
                this.colorForm.name = "";
                this.colorForm.status = "ACTIVE";
                if (closeAfter) {
                    this.closeModal();
                }
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            })
            .finally(() => {
                this.saving = false;
            });
    },
    removeColor(color) {
        if (!color.id) return;
        fetch("/admin/colors/" + color.id, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al eliminar el color.";
                    try {
                        const data = JSON.parse(text);
                        message = data.message || message;
                    } catch {
                        message = text || message;
                    }
                    throw new Error(message);
                }

                this.colors.splice(this.colors.indexOf(color), 1);
                // Sincronizar window.colorsData para que no reaparezcan al reabrir el modal
                if (window.colorsData) {
                    const idx = window.colorsData.findIndex(
                        (c) => c.id === color.id,
                    );
                    if (idx !== -1) window.colorsData.splice(idx, 1);
                }
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            });
    },
    saveColor(color) {
        if (!color.id) return;
        if (!color.name.trim()) {
            showToast("El nombre es obligatorio.", "error");
            return;
        }
        fetch("/admin/colors/" + color.id, {
            method: "PUT",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                name: color.name,
                status: color.status,
            }),
        })
            .then(async (response) => {
                const contentType = response.headers.get("content-type") || "";
                const text = await response.text();

                if (!response.ok || !contentType.includes("application/json")) {
                    let message = "Error al actualizar el color.";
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
            .then((data) => {
                Object.assign(color, data);
                color.editing = false;
            })
            .catch((error) => {
                console.error(error);
                showToast(error.message, "error");
            });
    },

    // ── Helpers ──
    calculateAvailability(stock, minimumStock) {
        const stockNum = Number(stock) || 0;
        const minNum = Number(minimumStock) || 0;
        if (stockNum === 0) return "Agotado";
        if (stockNum <= minNum) return "Stock bajo";
        return "En stock";
    },
    get isProductFormValid() {
        return (
            this.form.name.trim() !== "" &&
            this.form.category_id !== "" &&
            this.form.color_id !== "" &&
            this.form.price !== "" &&
            this.form.cost !== "" &&
            this.variants.length > 0
        );
    },
    onMainImageChange(event) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;
        const validTypes = [
            "image/jpeg",
            "image/jpg",
            "image/png",
            "image/webp",
        ];
        if (!validTypes.includes(file.type)) {
            showToast("Formato no permitido. Solo se aceptan JPG, JPEG, PNG y WEBP.", "error");
            event.target.value = "";
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            showToast("El archivo supera el tamaño máximo permitido de 2 MB.", "error");
            event.target.value = "";
            return;
        }
        this.mainImageFile = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            this.form.main_image_preview = e.target.result;
        };
        reader.readAsDataURL(file);
    },
    onAdditionalImageChange(index, event) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;
        const validTypes = [
            "image/jpeg",
            "image/jpg",
            "image/png",
            "image/webp",
        ];
        if (!validTypes.includes(file.type)) {
            showToast("Formato no permitido. Solo se aceptan JPG, JPEG, PNG y WEBP.", "error");
            event.target.value = "";
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            showToast("El archivo supera el tamaño máximo permitido de 2 MB.", "error");
            event.target.value = "";
            return;
        }
        this.additionalImageFiles[index] = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            this.form.additional_previews[index] = e.target.result;
        };
        reader.readAsDataURL(file);
    },
};

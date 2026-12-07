import Alpine from "alpinejs";

document.addEventListener("alpine:init", () => {
    Alpine.store("editInventory", {
        open: false,
        openCategory: false,
        openCollection: false,
        openColor: false,
        form: {
            id: null,
            name: "",
            sku: "",
            category_id: "",
            category_name: "",
            collection_id: "",
            collection_name: "",
            color_id: "",
            color_name: "",
            gender: "",
            short_description: "",
            price: "",
            cost: "",
            status: "ACTIVE",
            main_image_preview: "",
            main_image_existing: "",
            main_image_file: null,
            remove_main_image: false,
            additional_previews: [],
            additional_existing: [],
            additional_files: [],
            remove_additional: [],
        },
        variants: [],
        newVariants: [],
        addingVariants: false,
        errors: {},
        submitting: false,
        openModal(product) {
            const loadForm = (data) => {
                this.form.id = data.id || null;
                this.form.name = data.product_name || "";
                this.form.sku = data.sku || "";
                this.form.category_id = data.category_id || "";
                this.form.category_name = data.category_name || "Seleccionar";
                this.form.collection_id = data.collection_id || "";
                this.form.collection_name =
                    data.collection_name || "Seleccionar";
                this.form.color_id = data.color_id || "";
                this.form.color_name = data.color_name || "Seleccionar";
                this.form.gender = data.gender || "";
                this.form.short_description = data.short_description || "";
                this.form.price = data.price || "";
                this.form.cost = data.cost || "";
                this.form.status = data.status || "ACTIVE";
                this.form.main_image_existing = data.primary_image
                    ? "/storage/" + data.primary_image
                    : "";
                this.form.main_image_preview = "";
                this.form.main_image_file = null;
                this.form.remove_main_image = false;
                const existingAdditional = (data.additional_images || []).map(
                    (img) => "/storage/" + img,
                );
                this.form.additional_existing = ["", "", ""];
                this.form.additional_ids = [];
                this.form.additional_previews = ["", "", ""];
                this.form.additional_files = [null, null, null];
                this.form.remove_additional = [false, false, false];
                existingAdditional.forEach((url, i) => {
                    if (i < 3) this.form.additional_existing[i] = url;
                });
                const rawSizes = data.sizes || [];
                const sizes = Array.isArray(rawSizes)
                    ? rawSizes
                    : typeof rawSizes === "string"
                      ? JSON.parse(rawSizes)
                      : [];
                if (sizes.length === 0) {
                    this.variants = [];
                } else {
                    this.variants = sizes.map((size) => ({
                        size_id: size.id,
                        size_name: size.name,
                        stock: size.pivot?.stock ?? 0,
                        adjustment: 0,
                        new_stock: size.pivot?.stock ?? 0,
                        minimum_stock: size.pivot?.minimum_stock ?? 0,
                        status: size.pivot?.status || "ACTIVE",
                        motivo: "Reposición",
                    }));
                }
                this.newVariants = [];
                this.addingVariants = false;
                this.errors = {};
                this.open = true;
                document.body.style.overflow = "hidden";
            };

            if (product && product.id) {
                if (product.product_name || product.sku) {
                    loadForm(product);
                    return;
                }

                fetch(`/admin/inventory/${product.id}`, {
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    credentials: "same-origin",
                })
                    .then(async (response) => {
                        const contentType =
                            response.headers.get("content-type") || "";
                        const text = await response.text();

                        if (
                            !response.ok ||
                            !contentType.includes("application/json")
                        ) {
                            let message =
                                "No se pudo cargar el producto para editar.";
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
                        loadForm(data);
                    })
                    .catch((error) => {
                        console.error(error);
                        showToast(error.message || "Error al cargar el producto.", "error");
                    });
                return;
            }
        },
        closeModal() {
            this.open = false;
            this.addingVariants = false;
            this.newVariants = [];
            document.body.style.overflow = "";
        },
        addNewVariant() {
            const usedSizeIds = this.variants
                .map((v) => v.size_id)
                .concat(this.newVariants.map((v) => v.size_id))
                .filter(Boolean);
            const availableSizes = (window.sizesData || []).filter(
                (s) => !usedSizeIds.includes(s.id),
            );
            if (availableSizes.length === 0) {
                showToast("No hay tallas disponibles para agregar.", "error");
                return;
            }
            const nextSize = availableSizes[0];
            this.newVariants.push({
                size_id: nextSize.id,
                size_name: nextSize.name,
                stock: 0,
                adjustment: 0,
                new_stock: 0,
                minimum_stock: 0,
                status: "ACTIVE",
                motivo: "Reposición",
            });
        },
        removeNewVariant(index) {
            this.newVariants.splice(index, 1);
        },
        cancelNewVariants() {
            this.newVariants = [];
            this.addingVariants = false;
        },
        adjustVariant(index, delta) {
            const current = parseInt(this.variants[index].adjustment || 0, 10);
            const next = current + delta;
            this.variants[index].adjustment = next;
            this.variants[index].new_stock =
                parseInt(this.variants[index].stock || 0, 10) + next;
        },
        updateAdjustment(index, value) {
            const num = parseInt(value, 10);
            this.variants[index].adjustment = isNaN(num) ? 0 : num;
            this.variants[index].new_stock =
                parseInt(this.variants[index].stock || 0, 10) +
                this.variants[index].adjustment;
        },
        calculateAvailability(stock, minimumStock) {
            const stockNum = Number(stock) || 0;
            const minNum = Number(minimumStock) || 0;
            if (stockNum === 0) return "Agotado";
            if (stockNum <= minNum) return "Stock bajo";
            return "En stock";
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
            this.form.main_image_file = file;
            this.form.remove_main_image = false;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.form.main_image_preview = e.target.result;
            };
            reader.readAsDataURL(file);
        },
        removeMainImage() {
            this.form.main_image_preview = "";
            this.form.main_image_existing = "";
            this.form.main_image_file = null;
            this.form.remove_main_image = true;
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
            this.form.additional_files[index] = file;
            this.form.remove_additional[index] = false;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.form.additional_previews[index] = e.target.result;
            };
            reader.readAsDataURL(file);
        },
        removeAdditionalImage(index) {
            this.form.additional_previews[index] = "";
            this.form.additional_existing[index] = "";
            this.form.additional_files[index] = null;
            this.form.remove_additional[index] = true;
        },
        submit() {
            if (!this.form.id) return;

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

            for (let i = 0; i < this.variants.length; i++) {
                const v = this.variants[i];
                if (!v.size_id) continue;
                const stock = v.new_stock ?? v.stock;
                const minStock = v.minimum_stock;
                if (
                    stock !== "" &&
                    stock !== null &&
                    (!Number.isInteger(Number(stock)) || Number(stock) < 0)
                ) {
                    showToast(`El Stock de la talla #${i + 1} debe ser un número entero positivo.`, "error");
                    return;
                }
                if (
                    minStock !== "" &&
                    minStock !== null &&
                    (!Number.isInteger(Number(minStock)) ||
                        Number(minStock) < 0)
                ) {
                    showToast(`El Stock Mínimo de la talla #${i + 1} debe ser un número entero positivo.`, "error");
                    return;
                }
            }

            const form = new FormData();
            form.append(
                "_token",
                document.querySelector('meta[name="csrf-token"]')?.content ||
                    "",
            );
            form.append("_method", "PUT");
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
            const allVariants = [
                ...this.variants,
                ...this.newVariants.map((v) => ({
                    ...v,
                    adjustment: 0,
                    new_stock: parseInt(v.stock) || 0,
                })),
            ];
            form.append("variants", JSON.stringify(allVariants));
            form.append(
                "remove_main_image",
                this.form.remove_main_image ? "1" : "0",
            );

            if (this.form.main_image_file) {
                form.append("main_image", this.form.main_image_file);
            }

            this.form.additional_files.forEach((file, index) => {
                if (file) {
                    form.append(`additional_images[${index}]`, file);
                }
                form.append(
                    `remove_additional[${index}]`,
                    this.form.remove_additional[index] ? "1" : "0",
                );
            });

            this.submitting = true;

            fetch(`/admin/inventory/${this.form.id}`, {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: form,
            })
                .then(async (response) => {
                    const contentType =
                        response.headers.get("content-type") || "";
                    const text = await response.text();

                    if (
                        !response.ok ||
                        !contentType.includes("application/json")
                    ) {
                        let message = "Error al actualizar el producto.";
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

                    // Toast de éxito
                    showToast(
                        data.message || "Producto actualizado correctamente",
                        "success",
                    );
                    // Refrescar tabla y badge vía AJAX (sin parpadeo)
                    if (typeof window.refreshPageContent === "function") {
                        await window.refreshPageContent();
                    }
                })
                .catch((error) => {
                    console.error(error);
                    showToast(error.message, "error");
                })
                .finally(() => {
                    this.submitting = false;
                });
        },
    });
});

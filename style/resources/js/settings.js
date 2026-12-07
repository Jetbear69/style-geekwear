document.addEventListener("alpine:init", () => {
    Alpine.data("storeSettings", (initialData = {}) => ({
        storeName: initialData.store_name || '',
        storeEmail: initialData.store_email || '',
        storePhone: initialData.store_phone || '',
        storeAddress: initialData.store_address || '',
        storeDescription: initialData.store_description || '',
        saving: false,

        normalizePhone() {
            this.storePhone = this.storePhone.replace(/\D/g, '').slice(0, 9);
        },

        async saveStoreSettings() {
            if (this.storePhone && !/^\d{9}$/.test(this.storePhone)) {
                showToast('El teléfono debe tener exactamente 9 dígitos.', 'error');
                return;
            }

            if (this.storeEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.storeEmail)) {
                showToast('Ingresa un correo electrónico válido.', 'error');
                return;
            }

            this.saving = true;
            try {
                const response = await fetch('/admin/settings/update-store', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        store_name: this.storeName,
                        store_email: this.storeEmail,
                        store_phone: this.storePhone,
                        store_address: this.storeAddress,
                        store_description: this.storeDescription,
                    })
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    showToast(data.message, "success");
                } else {
                    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                    showToast(firstError || data.message || "Error al guardar", "error");
                }
            } catch (error) {
                showToast("Error al guardar", "error");
            } finally {
                this.saving = false;
            }
        }
    }));

    Alpine.data("receiptSettings", (initialData = {}) => ({
        receiptBusinessName: initialData.receipt_business_name || '',
        receiptTaxId: initialData.receipt_tax_id || '',
        receiptAddress: initialData.receipt_address || '',
        receiptPhone: initialData.receipt_phone || '',
        receiptEmail: initialData.receipt_email || '',
        receiptFooter: initialData.receipt_footer || '',
        saving: false,

        normalizePhone() {
            this.receiptPhone = this.receiptPhone.replace(/\D/g, '').slice(0, 9);
        },

        async saveReceiptSettings() {
            if (this.receiptPhone && !/^\d{9}$/.test(this.receiptPhone)) {
                showToast('El teléfono debe tener exactamente 9 dígitos.', 'error');
                return;
            }

            if (this.receiptEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.receiptEmail)) {
                showToast('Ingresa un correo electrónico válido.', 'error');
                return;
            }

            this.saving = true;
            try {
                const response = await fetch('/admin/settings/update-receipt', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        receipt_business_name: this.receiptBusinessName,
                        receipt_tax_id: this.receiptTaxId,
                        receipt_address: this.receiptAddress,
                        receipt_phone: this.receiptPhone,
                        receipt_email: this.receiptEmail,
                        receipt_footer: this.receiptFooter,
                    })
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    showToast(data.message, "success");
                } else {
                    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                    showToast(firstError || data.message || "Error al guardar", "error");
                }
            } catch (error) {
                showToast("Error al guardar", "error");
            } finally {
                this.saving = false;
            }
        }
    }));

    Alpine.data("incomeTargetSettings", (initialData = {}) => ({
        dayTarget: initialData.income_target_day || '',
        weekTarget: initialData.income_target_week || '',
        monthTarget: initialData.income_target_month || '',
        yearTarget: initialData.income_target_year || '',
        saving: false,

        validateDecimal(event, field) {
            let value = event.target.value;
            value = value.replace(/[^0-9.]/g, '');
            const parts = value.split('.');
            if (parts.length > 2) {
                value = parts[0] + '.' + parts.slice(1).join('');
            }
            if (parts.length === 2 && parts[1].length > 2) {
                value = parts[0] + '.' + parts[1].slice(0, 2);
            }
            if (value.startsWith('-')) {
                value = value.replace(/^\.-/, '');
            }
            if (value.startsWith('.')) {
                value = '0' + value;
            }
            this[field] = value;
        },

        async saveIncomeTargets() {
            this.saving = true;
            try {
                const response = await fetch('/admin/settings/update-income-targets', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        income_target_day: this.dayTarget,
                        income_target_week: this.weekTarget,
                        income_target_month: this.monthTarget,
                        income_target_year: this.yearTarget,
                    })
                });
                const data = await response.json();
                if (data.success) {
                    showToast(data.message, "success");
                } else {
                    showToast("Error al guardar", "error");
                }
            } catch (error) {
                showToast("Error al guardar", "error");
            } finally {
                this.saving = false;
            }
        }
    }));
});

<div x-data="{
    open: false,
    statusOpen: false,
    customerId: null,
    form: {
        first_name: '',
        last_name: '',
        dni: '',
        email: '',
        phone: '',
        status: 'ACTIVE'
    },
    errors: {},
    success: null,
    nameError: '',
    lastNameError: '',
    dniError: '',
    emailError: '',
    phoneError: '',
    get isFormValid() {
        return this.form.first_name.trim() !== '' &&
               this.form.last_name.trim() !== '' &&
               this.form.email.trim() !== '' &&
               this.form.email.includes('@') &&
               this.nameError === '' &&
               this.lastNameError === '' &&
               this.dniError === '' &&
               this.emailError === '' &&
               this.phoneError === '';
    },
    validateName(value) {
        this.form.first_name = value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s'-]/g, '').slice(0, 100);
        this.nameError = this.form.first_name.trim() === '' ? 'El nombre es obligatorio.' : '';
    },
    validateLastName(value) {
        this.form.last_name = value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s'-]/g, '').slice(0, 100);
        this.lastNameError = this.form.last_name.trim() === '' ? 'Los apellidos son obligatorios.' : '';
    },
    validateDni(raw) {
        const cleaned = raw.replace(/\D/g, '').slice(0, 8);
        this.form.dni = cleaned;
        if (cleaned.length > 0 && cleaned.length !== 8) {
            this.dniError = 'El DNI debe tener 8 dígitos.';
        } else {
            this.dniError = '';
        }
    },
    validateEmail(value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (value && !emailRegex.test(value)) {
            this.emailError = 'Ingresa un correo válido.';
        } else {
            this.emailError = '';
        }
    },
    validatePhone(raw) {
        this.form.phone = raw.replace(/\D/g, '').slice(0, 9);
        if (this.form.phone.length > 0 && this.form.phone.length !== 9) {
            this.phoneError = 'El teléfono debe tener 9 dígitos.';
        } else {
            this.phoneError = '';
        }
    },
    openModal(event) {
        const data = event.detail;
        this.customerId = data.id;
        this.form = {
            first_name: data.first_name || '',
            last_name: data.last_name || '',
            dni: data.dni || '',
            email: data.email || '',
            phone: data.phone || '',
            status: data.status || 'ACTIVE'
        };
        this.open = true;
        this.statusOpen = false;
        this.errors = {};
        this.success = null;
        this.nameError = '';
        this.lastNameError = '';
        this.dniError = '';
        this.emailError = '';
        this.phoneError = '';
        document.body.style.overflow = 'hidden';
    },
    closeModal() {
        this.open = false;
        document.body.style.overflow = '';
    },
    async submit() {
        this.errors = {};
        this.success = null;

        if (!this.isFormValid) return;

        const formData = new FormData();
        formData.append('first_name', this.form.first_name);
        formData.append('last_name', this.form.last_name);
        formData.append('dni', this.form.dni);
        formData.append('email', this.form.email);
        formData.append('phone', this.form.phone);
        formData.append('status', this.form.status);
        formData.append('_method', 'POST');

        try {
            const response = await fetch('/admin/customers/' + this.customerId, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await response.json();

            if (!response.ok) {
                if (data.errors) {
                    this.errors = data.errors;
                } else {
                    this.errors = { general: [data.message || 'Error al actualizar cliente'] };
                }
                return;
            }

            this.closeModal();
            await refreshPageContent();
            showToast('Cliente actualizado correctamente', 'success');
        } catch (error) {
            this.errors = { general: ['Error de conexión'] };
        }
    }
}" @open-edit-customer-modal.window="openModal($event)">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-lg overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between rounded-t-2xl">
                <h2 class="text-sm font-semibold text-gray-900">Editar cliente</h2>
                <button @click="closeModal()" class="p-1.5 rounded-lg hover:bg-gray-200 text-gray-400 hover:text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form @submit.prevent="submit()" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombres</label>
                    <input type="text" x-model="form.first_name" @input="validateName($event.target.value)"
                        :class="nameError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                        class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                    <div class="min-h-[1rem]">
                        <template x-if="nameError"><p class="text-[10px] text-red-500" x-text="nameError"></p></template>
                        <template x-if="errors.first_name"><p class="text-[10px] text-red-500" x-text="errors.first_name[0]"></p></template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Apellidos</label>
                    <input type="text" x-model="form.last_name" @input="validateLastName($event.target.value)"
                        :class="lastNameError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                        class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                    <div class="min-h-[1rem]">
                        <template x-if="lastNameError"><p class="text-[10px] text-red-500" x-text="lastNameError"></p></template>
                        <template x-if="errors.last_name"><p class="text-[10px] text-red-500" x-text="errors.last_name[0]"></p></template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">DNI</label>
                    <input type="text" inputmode="numeric" maxlength="8" x-model="form.dni" @input="validateDni($event.target.value); $event.target.value = form.dni"
                        :class="dniError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                        class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                    <div class="min-h-[1rem]">
                        <template x-if="dniError"><p class="text-[10px] text-red-500" x-text="dniError"></p></template>
                        <template x-if="errors.dni"><p class="text-[10px] text-red-500" x-text="errors.dni[0]"></p></template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Teléfono</label>
                    <input type="text" inputmode="numeric" maxlength="9" x-model="form.phone" @input="validatePhone($event.target.value); $event.target.value = form.phone"
                        :class="phoneError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                        class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                    <div class="min-h-[1rem]">
                        <template x-if="phoneError"><p class="text-[10px] text-red-500" x-text="phoneError"></p></template>
                        <template x-if="errors.phone"><p class="text-[10px] text-red-500" x-text="errors.phone[0]"></p></template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Correo electrónico</label>
                    <input type="email" x-model="form.email" @input.debounce.300ms="validateEmail($event.target.value)"
                        :class="emailError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                        class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                    <div class="min-h-[1rem]">
                        <template x-if="emailError"><p class="text-[10px] text-red-500" x-text="emailError"></p></template>
                        <template x-if="errors.email"><p class="text-[10px] text-red-500" x-text="errors.email[0]"></p></template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Estado</label>
                    <div class="relative" @click.outside="statusOpen = false">
                        <button type="button" @click.stop="statusOpen = !statusOpen" class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-left flex items-center justify-between focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition" :class="form.status ? 'text-gray-900' : 'text-gray-400'">
                            <span x-text="form.status === 'ACTIVE' ? 'Activo' : 'Inactivo'"></span>
                        </button>
                        <div x-show="statusOpen" x-cloak x-transition
                            class="absolute z-[10001] mt-1 w-full bg-white border border-[#E5E7EB] rounded-lg shadow-lg">
                            <button type="button" @click.stop="form.status = 'ACTIVE'; statusOpen = false" class="w-full text-left px-3 py-2 text-xs hover:bg-[#F5F3FF] flex items-center justify-between" :class="form.status === 'ACTIVE' ? 'text-[#7C3AED] font-medium bg-[#F5F3FF]' : 'text-gray-700'">
                                <span>Activo</span>
                            </button>
                            <button type="button" @click.stop="form.status = 'INACTIVE'; statusOpen = false" class="w-full text-left px-3 py-2 text-xs hover:bg-[#F5F3FF] flex items-center justify-between" :class="form.status === 'INACTIVE' ? 'text-[#7C3AED] font-medium bg-[#F5F3FF]' : 'text-gray-700'">
                                <span>Inactivo</span>
                            </button>
                        </div>
                    </div>
                    <div class="min-h-[1rem]">
                        <template x-if="errors.status"><p class="text-[10px] text-red-500" x-text="errors.status[0]"></p></template>
                    </div>
                </div>

                {{-- Mensajes generales --}}
                <div class="min-h-[1rem]">
                    <template x-if="success">
                        <p class="text-[10px] text-emerald-600 font-medium" x-text="success"></p>
                    </template>
                    <template x-if="errors.general">
                        <p class="text-[10px] text-red-500" x-text="errors.general[0]"></p>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="closeModal()" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-2 font-medium hover:bg-[#E5E7EB] transition">Cancelar</button>
                    <button type="submit" :disabled="!isFormValid" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition" :class="isFormValid ? 'bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]' : 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

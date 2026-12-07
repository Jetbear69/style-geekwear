<script>
    window.rolesData = @json($roles->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'display_name' => $r->display_name])->toArray());
</script>
<div x-data="{
    open: false,
    roles: window.rolesData || [],
    form: {
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        role_id: '',
        temporary_password: ''
    },
    dropdownOpen: false,
    errors: {},
    success: null,
    firstNameError: '',
    lastNameError: '',
    emailError: '',
    phoneError: '',
    get selectedRoleName() {
        const role = this.roles.find(r => r.id == this.form.role_id);
        return role ? (role.display_name || role.name) : 'Seleccionar rol';
    },
    get isFormValid() {
        return this.form.first_name.trim() !== '' &&
               this.form.last_name.trim() !== '' &&
               this.form.email.trim() !== '' &&
               this.form.email.includes('@') &&
               this.form.role_id !== '' &&
               this.firstNameError === '' &&
               this.lastNameError === '' &&
               this.emailError === '' &&
               this.phoneError === '';
    },
    validateFirstName(value) {
        this.form.first_name = value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s'-]/g, '').slice(0, 100);
        this.firstNameError = this.form.first_name.trim() === '' ? 'El nombre es obligatorio.' : '';
    },
    validateLastName(value) {
        this.form.last_name = value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s'-]/g, '').slice(0, 100);
        this.lastNameError = this.form.last_name.trim() === '' ? 'Los apellidos son obligatorios.' : '';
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
        const hasLetters = /[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(raw);
        this.form.phone = raw.replace(/\D/g, '').slice(0, 9);
        if (hasLetters) {
            this.phoneError = 'No se permiten letras, solo números.';
        } else if (this.form.phone.length && this.form.phone.length !== 9) {
            this.phoneError = 'El celular debe tener 9 dígitos numéricos.';
        } else {
            this.phoneError = '';
        }
    },
    generatePassword() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < 10; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        this.form.temporary_password = result;
    },
    openModal() {
        this.open = true;
        this.form = { first_name: '', last_name: '', email: '', phone: '', role_id: '', temporary_password: '' };
        this.errors = {};
        this.success = null;
        this.firstNameError = '';
        this.lastNameError = '';
        this.emailError = '';
        this.phoneError = '';
        this.dropdownOpen = false;
        this.generatePassword();
    },
    closeModal() {
        this.open = false;
        this.dropdownOpen = false;
    },
    selectRole(id) {
        this.form.role_id = id;
        this.dropdownOpen = false;
    },
    async copyPassword() {
        if (!this.form.temporary_password) return;
        try {
            await navigator.clipboard.writeText(this.form.temporary_password);
            this.success = 'Contraseña copiada al portapapeles.';
        } catch (e) {
            this.success = '';
        }
    },
    async submit() {
        this.errors = {};
        this.success = null;

        if (!this.isFormValid) return;

        const formData = new FormData();
        formData.append('first_name', this.form.first_name);
        formData.append('last_name', this.form.last_name);
        formData.append('email', this.form.email);
        formData.append('phone', this.form.phone);
        formData.append('role_id', this.form.role_id);
        formData.append('temporary_password', this.form.temporary_password);

        try {
            const response = await fetch('{{ route('admin.users.store') }}', {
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
                    this.errors = { general: [data.message || 'Error al crear usuario'] };
                }
                return;
            }

            const tempPass = data.temporary_password;
            this.form = { first_name: '', last_name: '', email: '', phone: '', role_id: '', temporary_password: '' };
            this.firstNameError = '';
            this.lastNameError = '';
            this.emailError = '';
            this.phoneError = '';
            this.dropdownOpen = false;
            this.generatePassword();
            this.closeModal();
            await refreshPageContent();
            showToast('Usuario creado. Contraseña temporal: ' + tempPass, 'success');
        } catch (error) {
            this.errors = { general: ['Error de conexión'] };
        }
    }
}" @open-user-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-lg overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between rounded-t-2xl">
                <h2 class="text-sm font-semibold text-gray-900">Crear Nuevo Usuario</h2>
                <button @click="closeModal()" class="p-1.5 rounded-lg hover:bg-gray-200 text-gray-400 hover:text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form @submit.prevent="submit()" class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre</label>
                        <input type="text" x-model="form.first_name" @input="validateFirstName($event.target.value)"
                            :class="firstNameError || errors.first_name ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                            class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                        <div class="min-h-[1rem]">
                            <template x-if="firstNameError"><p class="text-[10px] text-red-500" x-text="firstNameError"></p></template>
                            <template x-if="errors.first_name"><p class="text-[10px] text-red-500" x-text="errors.first_name[0]"></p></template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Apellidos</label>
                        <input type="text" x-model="form.last_name" @input="validateLastName($event.target.value)"
                            :class="lastNameError || errors.last_name ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                            class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                        <div class="min-h-[1rem]">
                            <template x-if="lastNameError"><p class="text-[10px] text-red-500" x-text="lastNameError"></p></template>
                            <template x-if="errors.last_name"><p class="text-[10px] text-red-500" x-text="errors.last_name[0]"></p></template>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Correo corporativo</label>
                    <input type="email" x-model="form.email" @input.debounce.300ms="validateEmail($event.target.value)"
                        :class="emailError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED]'"
                        class="w-full rounded-lg bg-[#F9FAFB] border px-3 py-2 text-xs text-gray-900 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                    <div class="min-h-[1rem]">
                        <template x-if="emailError"><p class="text-[10px] text-red-500" x-text="emailError"></p></template>
                        <template x-if="errors.email"><p class="text-[10px] text-red-500" x-text="errors.email[0]"></p></template>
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
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Rol</label>
                    <div class="relative" @click.away="dropdownOpen = false">
                        <button type="button" @click.stop="dropdownOpen = !dropdownOpen" class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-left flex items-center justify-between focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition" :class="form.role_id ? 'text-[#090C17]' : 'text-gray-400'">
                            <span x-text="selectedRoleName"></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="transition-transform" :class="dropdownOpen ? 'rotate-180' : ''">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="dropdownOpen" class="absolute z-[9999] mt-1 w-full bg-white border border-[#E5E7EB] rounded-lg shadow-lg">
                            <template x-for="role in roles" :key="role.id">
                                <button type="button" @click.stop="selectRole(role.id)" class="w-full text-left px-3 py-2 text-xs hover:bg-[#F5F3FF] flex items-center justify-between" :class="form.role_id == role.id ? 'text-[#7C3AED] font-medium bg-[#F5F3FF]' : 'text-gray-700'">
                                    <span x-text="role.display_name || role.name"></span>
                                    <svg x-show="form.role_id == role.id" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="min-h-[1rem]"><template x-if="errors.role_id"><p class="text-[10px] text-red-500" x-text="errors.role_id[0]"></p></template></div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Crear contraseña temporal</label>
                    <div class="flex gap-2">
                        <input type="text" x-model="form.temporary_password" class="flex-1 rounded-lg border border-[#E5E7EB] px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#7C3AED] focus:ring-1 focus:ring-[#7C3AED]">
                        <button type="button" @click="copyPassword()" class="px-3 py-2 rounded-lg border border-[#E5E7EB] text-gray-500 hover:text-[#7C3AED] hover:border-[#7C3AED] flex items-center justify-center" title="Copiar">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="14" height="14" x="8" y="8" rx="2" ry="2"/>
                                <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>
                            </svg>
                        </button>
                        <button type="button" @click="generatePassword()" class="px-3 py-2 rounded-lg border border-[#E5E7EB] text-[11px] text-gray-600 hover:bg-gray-50">Generar</button>
                    </div>
                    <div class="min-h-[1rem]">
                        <template x-if="success">
                            <p class="text-[10px] text-emerald-600" x-text="success"></p>
                        </template>
                        <template x-if="errors.general">
                            <p class="text-[10px] text-red-500" x-text="errors.general[0]"></p>
                        </template>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="closeModal()" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-2 font-medium hover:bg-[#E5E7EB] transition">Cancelar</button>
                    <button type="submit" :disabled="!isFormValid" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition" :class="isFormValid ? 'bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]' : 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
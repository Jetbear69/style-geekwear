<x-app-layout>

    @php
        $user = auth()->user();
        $displayName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        $displayName = $displayName !== '' ? $displayName : ($user->username ?? $user->email ?? 'Usuario');
    @endphp

    <div class="bg-[#EEEEF0] -m-4 lg:-m-5 p-4 min-h-full">

        <div class="space-y-4 w-full">

            <div>
                <h1 class="text-2xl font-semibold text-[#090C17]">Mi Perfil</h1>
                <p class="text-sm text-[#6B7280] mt-0.5">Administra tu información personal y la seguridad de tu cuenta.</p>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-stretch">

                <form
                    id="profile-update-form"
                    method="POST"
                    action="{{ route('admin.profile.update') }}"
                    enctype="multipart/form-data"
                    x-data="{ submitting: false }"
                    x-on:submit.prevent="if (submitting) return; submitting = true; $el.submit()"
                    class="xl:col-span-2 bg-white rounded-2xl border border-[#E5E7EB] shadow-sm p-5 flex flex-col">

                    @csrf
                    @method('patch')

                    <input type="hidden" name="email" value="{{ old('email', $user->email) }}">

                    <div class="flex items-center gap-4">
                        <div class="relative w-16 h-16 rounded-full overflow-hidden bg-gray-100 flex items-center justify-center shrink-0 border border-gray-200"
                             id="avatar-container">
                            <img src="{{ $user->profile_photo_url }}" id="avatar-preview" class="w-full h-full object-cover" alt="Avatar">
                            @if($user->profile_photo)
                                <button type="button" data-remove-photo class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                                    <x-lucide-trash-2 class="w-5 h-5 text-white" />
                                </button>
                            @endif
                        </div>
                        <div>
                            <label for="profile-photo-input" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] inline-block cursor-pointer transition">
                                {{ $user->profile_photo ? 'Cambiar foto' : 'Subir foto' }}
                            </label>
                            <input type="file"
                                   id="profile-photo-input"
                                   name="profile_photo"
                                   accept="image/jpeg,image/jpg,image/png,image/webp"
                                   class="hidden">
                            <input type="hidden" id="profile-photo-remove" name="remove_photo" value="0">
                            <div class="mt-1.5 text-[10px] text-gray-500 space-y-0.5">
                                <p>PNG, JPG, WEBP · Máximo 2 MB</p>
                                <p id="profile-photo-error" class="hidden text-red-500 font-medium"></p>
                            </div>
                        </div>
                    </div>

                    <div class="border-b border-[#F3F4F6] my-4"></div>

                    <div class="flex-1">
                        <h2 class="text-sm font-semibold text-[#090C17] mb-3">Información personal</h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="text-[11px] text-gray-500">Nombre de usuario <span class="text-gray-400">(Solo se registra 1 vez)</span></label>
                                @if($user->username)
                                    <input readonly value="{{ $user->username }}" class="w-full mt-1 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600 cursor-not-allowed">
                                @else
                                    <input type="text" name="username" value="{{ old('username') }}" placeholder="Registra tu usuario" class="w-full mt-1 rounded-lg bg-white border border-[#E5E7EB] px-3 py-2 text-xs text-gray-700 focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/10 focus:border-[#7C3AED] {{ $errors->has('username') ? 'border-red-300' : '' }}">
                                    @error('username')
                                        <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                            <div>
                                <label class="text-[11px] text-gray-500">Nombres</label>
                                <input readonly name="first_name" value="{{ old('first_name', $user->first_name) }}" class="w-full mt-1 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600 cursor-not-allowed">
                                @error('first_name')
                                    <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="text-[11px] text-gray-500">Apellidos</label>
                                <input readonly name="last_name" value="{{ old('last_name', $user->last_name) }}" class="w-full mt-1 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600 cursor-not-allowed">
                                @error('last_name')
                                    <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="text-[11px] text-gray-500">Correo corporativo</label>
                                <input readonly value="{{ $user->email }}" class="w-full mt-1 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600 cursor-not-allowed">
                            </div>

                            <div
                                x-data="{
                                    phone: @js(old('phone', $user->phone)),
                                    phoneError: '',
                                    validatePhone(raw) {
                                        const hasLetters = /[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(raw);
                                        this.phone = raw.replace(/\D/g, '').slice(0, 9);
                                        if (hasLetters) {
                                            this.phoneError = 'No se permiten letras, solo números.';
                                        } else if (this.phone.length && this.phone.length !== 9) {
                                            this.phoneError = 'El celular debe tener 9 dígitos numéricos.';
                                        } else {
                                            this.phoneError = '';
                                        }
                                    }
                                }"
                                x-init="validatePhone(phone || ''); $refs.phoneInput.value = phone">

                                <label class="text-[11px] text-gray-500">Celular <span class="text-gray-400">(Opcional)</span></label>
                                <input
                                    x-ref="phoneInput"
                                    type="text"
                                    name="phone"
                                    inputmode="numeric"
                                    maxlength="9"
                                    placeholder="9 dígitos"
                                    x-on:input="validatePhone($event.target.value); $event.target.value = phone"
                                    :class="phoneError ? 'border-red-300 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-[#7C3AED] focus:ring-[#7C3AED]/10'"
                                    class="w-full mt-1 rounded-lg bg-white border px-3 py-2 text-xs text-gray-700 focus:outline-none focus:ring-4">
                                <div class="mt-1 min-h-4">
                                    <p x-show="phoneError" x-text="phoneError" class="text-[11px] text-red-500"></p>
                                </div>
                                @error('phone')
                                    <p class="text-[11px] text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-[11px] text-gray-500">Rol</label>
                                <input readonly value="{{ $user->roles->first()->display_name ?? 'SIN ROL' }}" class="w-full mt-1 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600 cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-4 border-t border-gray-100 flex justify-end">
                        <button type="submit" id="profile-submit-button" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition">Guardar cambios</button>
                    </div>

                </form>

                <form
                    id="password-change-form"
                    method="POST"
                    action="{{ route('password.update') }}"
                    x-data="{
                        currentPassword: '',
                        newPassword: '',
                        confirmPassword: '',
                        showCurrent: false,
                        showNew: false,
                        showConfirm: false,
                        submitting: false,
                        get minLength() { return this.newPassword.length >= 8 },
                        get hasUppercase() { return /[A-ZÁÉÍÓÚÑ]/.test(this.newPassword) },
                        get hasNumber() { return /\d/.test(this.newPassword) },
                        get hasSpecial() { return /[^A-Za-z0-9\s]/.test(this.newPassword) },
                        get passwordsMatch() { return this.newPassword.length > 0 && this.newPassword === this.confirmPassword },
                        get score() { return [this.minLength, this.hasUppercase, this.hasNumber, this.hasSpecial].filter(Boolean).length },
                        get scoreWidth() { return `${(this.score / 4) * 100}%` },
                        get scoreLabel() {
                            if (this.score <= 1) return 'Baja';
                            if (this.score === 2) return 'Media';
                            if (this.score === 3) return 'Alta';
                            return 'Muy alta';
                        },
                        get scoreColor() {
                            if (this.score <= 1) return '#EF4444';
                            if (this.score === 2) return '#F59E0B';
                            if (this.score === 3) return '#84CC16';
                            return '#16A34A';
                        }
                    }"
                    class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm p-5 flex flex-col">

                    @csrf
                    @method('put')

                    <h2 class="text-sm font-semibold text-[#090C17] mb-4">Cambiar contraseña</h2>

                    <div class="space-y-3 flex-1">
                        <div>
                            <label class="text-[11px] text-gray-500">Antigua contraseña</label>
                            <div class="relative mt-1">
                                <input name="current_password" :type="showCurrent ? 'text' : 'password'" x-model="currentPassword"
                                    class="w-full rounded-lg bg-white border border-[#E5E7EB] px-3 py-2 pr-10 text-xs focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/10 focus:border-[#7C3AED]">
                                <button type="button" @click="showCurrent = !showCurrent" class="absolute inset-y-0 right-0 px-3 text-slate-500">
                                    <x-lucide-eye x-show="!showCurrent" class="w-4 h-4" />
                                    <x-lucide-eye-off x-show="showCurrent" class="w-4 h-4" />
                                </button>
                            </div>
                            @error('current_password', 'updatePassword')
                                <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="text-[11px] text-gray-500">Nueva contraseña</label>
                            <div class="relative mt-1">
                                <input name="password" :type="showNew ? 'text' : 'password'" x-model="newPassword"
                                    class="w-full rounded-lg bg-white border border-[#E5E7EB] px-3 py-2 pr-10 text-xs focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/10 focus:border-[#7C3AED]">
                                <button type="button" @click="showNew = !showNew" class="absolute inset-y-0 right-0 px-3 text-slate-500">
                                    <x-lucide-eye x-show="!showNew" class="w-4 h-4" />
                                    <x-lucide-eye-off x-show="showNew" class="w-4 h-4" />
                                </button>
                            </div>
                            @error('password', 'updatePassword')
                                <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="text-[11px] text-gray-500">Confirmar contraseña</label>
                            <div class="relative mt-1">
                                <input name="password_confirmation" :type="showConfirm ? 'text' : 'password'" x-model="confirmPassword"
                                    class="w-full rounded-lg bg-white border border-[#E5E7EB] px-3 py-2 pr-10 text-xs focus:outline-none focus:ring-4 focus:ring-[#7C3AED]/10 focus:border-[#7C3AED]">
                                <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 right-0 px-3 text-slate-500">
                                    <x-lucide-eye x-show="!showConfirm" class="w-4 h-4" />
                                    <x-lucide-eye-off x-show="showConfirm" class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1.5">
                            <div class="flex items-center justify-between text-[10px] text-slate-500">
                                <span>Seguridad de contraseña</span>
                                <span x-text="scoreLabel"></span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-[#F3F4F6] overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300" :style="`width: ${scoreWidth}; background-color: ${scoreColor}`"></div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1 text-[11px]">
                            <div class="flex items-center gap-2" :class="minLength ? 'text-emerald-600' : 'text-red-500'">
                                <template x-if="!minLength"><x-lucide-circle-x class="w-4 h-4" /></template>
                                <template x-if="minLength"><x-lucide-circle-check class="w-4 h-4" /></template>
                                <span>Mínimo 8 caracteres</span>
                            </div>
                            <div class="flex items-center gap-2" :class="hasUppercase ? 'text-emerald-600' : 'text-red-500'">
                                <template x-if="!hasUppercase"><x-lucide-circle-x class="w-4 h-4" /></template>
                                <template x-if="hasUppercase"><x-lucide-circle-check class="w-4 h-4" /></template>
                                <span>Una mayúscula</span>
                            </div>
                            <div class="flex items-center gap-2" :class="hasNumber ? 'text-emerald-600' : 'text-red-500'">
                                <template x-if="!hasNumber"><x-lucide-circle-x class="w-4 h-4" /></template>
                                <template x-if="hasNumber"><x-lucide-circle-check class="w-4 h-4" /></template>
                                <span>Un número</span>
                            </div>
                            <div class="flex items-center gap-2" :class="hasSpecial ? 'text-emerald-600' : 'text-red-500'">
                                <template x-if="!hasSpecial"><x-lucide-circle-x class="w-4 h-4" /></template>
                                <template x-if="hasSpecial"><x-lucide-circle-check class="w-4 h-4" /></template>
                                <span>Un carácter especial</span>
                            </div>
                            <div class="flex items-center gap-2" :class="passwordsMatch ? 'text-emerald-600' : 'text-red-500'">
                                <template x-if="!passwordsMatch"><x-lucide-circle-x class="w-4 h-4" /></template>
                                <template x-if="passwordsMatch"><x-lucide-circle-check class="w-4 h-4" /></template>
                                <span>Las contraseñas coinciden</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-4 border-t border-[#F3F4F6] flex justify-end">
                        <button type="submit" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition">Actualizar contraseña</button>
                    </div>

                </form>

                <script>
                    (function() {
                        const input = document.getElementById('profile-photo-input');
                        const container = document.getElementById('avatar-container');
                        const removeInput = document.getElementById('profile-photo-remove');
                        const errorEl = document.getElementById('profile-photo-error');
                        if (!input || !container || !removeInput || !errorEl) return;

                        function showPhotoError(message) {
                            errorEl.textContent = message;
                            errorEl.classList.remove('hidden');
                        }

                        function clearPhotoError() {
                            errorEl.textContent = '';
                            errorEl.classList.add('hidden');
                        }

                        function showLocalPreview(file) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                let img = container.querySelector('img');
                                if (!img) {
                                    img = document.createElement('img');
                                    img.alt = 'Avatar';
                                    img.className = 'w-full h-full object-cover';
                                    container.appendChild(img);
                                }
                                img.src = e.target.result;
                                img.style.display = 'block';

                                const placeholder = container.querySelector('x-lucide-image-plus, x-lucide-image, [data-avatar-placeholder]');
                                if (placeholder) {
                                    placeholder.style.display = 'none';
                                }
                            };
                            reader.readAsDataURL(file);
                        }

                        input.addEventListener('change', function() {
                            const file = this.files && this.files[0];
                            if (!file) return;

                            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                            if (!validTypes.includes(file.type)) {
                                showPhotoError('Formato no permitido. Solo se aceptan JPG, JPEG, PNG y WEBP.');
                                this.value = '';
                                return;
                            }

                            const maxSize = 2 * 1024 * 1024;
                            if (file.size > maxSize) {
                                showPhotoError('El archivo supera el tamaño máximo permitido de 2 MB.');
                                this.value = '';
                                return;
                            }

                            clearPhotoError();
                            showLocalPreview(file);
                            removeInput.value = '0';
                            if (typeof showToast === 'function') showToast('Foto de perfil cargada correctamente', 'success');
                        });

                        container.addEventListener('click', async function(e) {
                            if (e.target.closest('button[data-remove-photo]')) {
                                const hasPhoto = container.querySelector('img') && container.querySelector('img').src;
                                if (!hasPhoto) return;

                                if (typeof showConfirm === 'function') {
                                    const ok = await showConfirm({
                                        title: '¿Eliminar tu foto de perfil?',
                                        message: 'La foto actual se quitará de tu cuenta.',
                                        acceptLabel: 'Eliminar',
                                        cancelLabel: 'Cancelar',
                                    });
                                    if (!ok) return;
                                }

                                const img = container.querySelector('img');
                                if (img) {
                                    img.remove();
                                }
                                const placeholder = container.querySelector('[data-avatar-placeholder]');
                                if (placeholder) {
                                    placeholder.style.display = 'flex';
                                }
                                input.value = '';
                                removeInput.value = '1';
                                if (typeof showToast === 'function') showToast('Foto de perfil eliminada', 'success');
                            }
                        });
                    })();
                </script>

            </div>

        </div>

    </div>

    @if(session('status'))
        <script>
            (function() {
                const status = @json(session('status'));
                if (typeof showToast === 'function') {
                    if (status === 'profile-updated') {
                        showToast('Cambios del perfil guardados correctamente', 'success');
                    } else if (status === 'password-updated') {
                        showToast('Contraseña actualizada correctamente', 'success');
                    }
                }
            })();
        </script>
    @endif

</x-app-layout>

<div x-data="{
    open: false,
    openModal() {
        this.open = true;
        document.body.style.overflow = 'hidden';
    },
    closeModal() {
        this.open = false;
        document.body.style.overflow = '';
    },
}" @open-start-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Empezando con tu tienda</h2>
                <button @click="closeModal()" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>
            <div class="flex-1 min-h-0 overflow-y-auto p-6 modal-scroll" style="scrollbar-width: thin; scrollbar-color: #A78BFA #F3F4F6;">
                <style>
                    .modal-scroll::-webkit-scrollbar { width: 6px; }
                    .modal-scroll::-webkit-scrollbar-track { background: #F3F4F6; }
                    .modal-scroll::-webkit-scrollbar-thumb { background: #A78BFA; border-radius: 3px; }
                </style>
                <div class="text-sm text-gray-700 leading-relaxed space-y-4">
                    <p><strong>En esta sección aprenderás a administrar tu cuenta de administrador.</strong> Aquí conocerás cómo iniciar sesión, actualizar tus datos personales, cambiar tu contraseña y recuperar el acceso cuando no recuerdes tus credenciales.</p>
                    <p><strong>Para acceder al sistema por primera vez:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>El <strong>administrador del sistema</strong> crea las cuentas desde <strong>Configuración → Usuarios</strong>; el panel administrativo no tiene registro público.</li>
                        <li>Ingresa a la pantalla de inicio de sesión con el <strong>usuario o correo</strong> y la contraseña asignada.</li>
                        <li>Si es tu primer ingreso, cambia la contraseña desde <strong>Mi perfil</strong>.</li>
                    </ol>
                    <p>Después de ingresar, puedes acceder a <strong>Mi perfil</strong> desde el menú de tu cuenta para consultar y administrar tu información.</p>
                    <p><strong>Para actualizar tus datos personales:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ingresa a <strong>Mi perfil</strong> desde el menú de tu cuenta.</li>
                        <li>Revisa la información actualmente registrada.</li>
                        <li>Modifica los campos que necesites actualizar.</li>
                        <li>Verifica que los datos sean correctos.</li>
                        <li>Guarda los cambios para actualizar tu información.</li>
                    </ol>
                    <p><strong>Para cambiar tu contraseña:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ingresa a <strong>Mi perfil</strong>.</li>
                        <li>Ubica la sección de seguridad o cambio de contraseña.</li>
                        <li>Ingresa tu contraseña actual.</li>
                        <li>Escribe y confirma tu nueva contraseña.</li>
                        <li>Guarda el cambio para actualizar tus credenciales.</li>
                    </ol>
                    <p>Si no recuerdas tu contraseña, desde la pantalla de inicio de sesión selecciona <strong>¿Olvidaste tu contraseña?</strong>. Ingresa el correo asociado a tu cuenta y sigue las instrucciones que recibirás para recuperar el acceso.</p>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> mantén actualizados tus datos y evita compartir tus credenciales con otras personas. El correo registrado es especialmente importante porque permite recuperar el acceso a tu cuenta.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

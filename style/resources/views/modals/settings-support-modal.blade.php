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
}" @open-settings-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Configurar Tienda</h2>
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
                    <p><strong>En este tutorial aprenderás a configurar la información principal de Style Geek Wear.</strong> Desde este módulo podrás actualizar los datos generales de la tienda, configurar la información que aparecerá en los comprobantes de compra y administrar las cuentas que tienen acceso al sistema.</p>
                    <p><strong>Para actualizar la información de la tienda:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica en el sidebar la sección <strong>Configuración</strong>.</li>
                        <li>Haz clic en <strong>Configuración</strong> para ingresar al módulo.</li>
                        <li>Ubica la sección <strong>Información de la tienda</strong>.</li>
                        <li>Completa o modifica los datos de la tienda, como nombre, correo, teléfono, dirección y descripción.</li>
                        <li>Revisa la información ingresada.</li>
                        <li>Haz clic en <strong>Guardar cambios</strong>.</li>
                    </ol>
                    <p><strong>Para configurar el comprobante de compra:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica la sección <strong>Comprobante de compra</strong>.</li>
                        <li>Completa el nombre comercial y los datos que deseas mostrar en el comprobante.</li>
                        <li>Ingresa la identificación fiscal, dirección, teléfono y correo cuando corresponda.</li>
                        <li>Escribe el mensaje que deseas mostrar al finalizar el comprobante.</li>
                        <li>Revisa todos los datos.</li>
                        <li>Haz clic en <strong>Guardar cambios</strong>.</li>
                    </ol>
                    <p>Estos datos se utilizarán posteriormente cuando el sistema genere un <strong>comprobante de compra</strong> asociado a un pedido. Por ello, es importante mantenerlos actualizados.</p>
                    <p><strong>Para administrar los usuarios:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Desplázate hasta la sección <strong>Usuarios</strong> dentro de Configuración.</li>
                        <li>Haz clic en <strong>+ Nuevo</strong> para registrar una nueva cuenta.</li>
                        <li>Completa los datos solicitados.</li>
                        <li>Selecciona el rol correspondiente.</li>
                        <li>Revisa la información y guarda el usuario.</li>
                        <li>Utiliza las acciones de la tabla cuando necesites editar o administrar una cuenta existente.</li>
                    </ol>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> verifica cuidadosamente los datos antes de guardarlos, especialmente los utilizados en los comprobantes de compra y las cuentas que tendrán acceso al sistema.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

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
}" @open-customers-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Gestionar Clientes</h2>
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
                    <p><strong>En este tutorial aprenderás a gestionar tus clientes desde el módulo Clientes.</strong> Aquí podrás registrar clientes manualmente, consultar su información, revisar sus compras y diferenciar a los clientes registrados desde la tienda web.</p>
                    <p><strong>Para crear un nuevo cliente:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica en el sidebar la sección <strong>Clientes</strong>.</li>
                        <li>Haz clic en <strong>Clientes</strong> para ingresar al módulo.</li>
                        <li>Haz clic en el botón <strong>Crear cliente</strong> ubicado sobre la tabla.</li>
                        <li>Se abrirá un formulario donde deberás completar la información básica del cliente.</li>
                        <li>Ingresa correctamente sus datos personales y de contacto.</li>
                        <li>Revisa la información ingresada.</li>
                        <li>Haz clic en <strong>Crear cliente</strong> para finalizar el registro.</li>
                    </ol>
                    <p>Una vez creado, el cliente aparecerá en la tabla. Desde allí podrás consultar información importante como sus <strong>datos de contacto, cantidad de pedidos realizados y cantidad total gastada</strong> en la tienda.</p>
                    <p><strong>Para consultar la información de un cliente:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Localiza al cliente dentro de la tabla.</li>
                        <li>Utiliza la barra de búsqueda si necesitas encontrarlo rápidamente.</li>
                        <li>Haz clic en la acción correspondiente para consultar o editar su información.</li>
                        <li>Revisa sus datos y el historial de información disponible.</li>
                    </ol>
                    <p>También podrás gestionar los clientes que se registren directamente desde la <strong>web de compras</strong>. Estos clientes aparecerán identificados con <strong>Origen: Web</strong>, mientras que los registrados directamente desde el sistema podrán diferenciarse según su origen.</p>
                    <p>Para localizar información específica puedes utilizar los <strong>filtros disponibles</strong> en la tabla. También puedes utilizar la opción de <strong>exportar</strong> para obtener información de los clientes en un archivo y utilizarla para consultas o análisis.</p>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> antes de registrar un nuevo cliente, utiliza la búsqueda para comprobar que no exista previamente. De esta manera evitarás crear registros duplicados y mantendrás la información organizada.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

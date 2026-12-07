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
}" @open-shipments-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Gestionar Envíos</h2>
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
                    <p><strong>En este tutorial aprenderás a gestionar y realizar el seguimiento de los envíos de Style Geek Wear.</strong> Este módulo permite registrar la información del despacho, consultar el código de seguimiento y mantener actualizado el estado del envío hasta que el pedido llegue al cliente.</p>
                    <p><strong>Para registrar un envío:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica en el sidebar la sección <strong>Envíos</strong>.</li>
                        <li>Haz clic en <strong>Envíos</strong> para ingresar al módulo.</li>
                        <li>Localiza el pedido que ya se encuentra preparado para ser enviado.</li>
                        <li>Selecciona la acción correspondiente para crear o gestionar su envío.</li>
                        <li>Selecciona el <strong>courier</strong> encargado del transporte.</li>
                        <li>Ingresa el código de seguimiento cuando el courier lo proporcione.</li>
                        <li>Verifica la información registrada y guarda el envío.</li>
                    </ol>
                    <p>Style Geek Wear trabaja con <strong>Shalom</strong> para los envíos a provincias. Una vez preparado el pedido, este es entregado al courier para que realice el transporte correspondiente.</p>
                    <p><strong>Para realizar el seguimiento de un envío:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica el envío dentro de la tabla.</li>
                        <li>Consulta el código de seguimiento registrado.</li>
                        <li>Verifica la información disponible sobre el estado del envío.</li>
                        <li>Actualiza el estado en el sistema cuando corresponda según la información confirmada.</li>
                    </ol>
                    <p>El estado del envío permite conocer la situación actual del despacho. Mantén esta información actualizada para saber si el pedido continúa pendiente, está siendo preparado, se encuentra en tránsito, fue entregado o presenta alguna incidencia.</p>
                    <p>Cuando el courier confirme que el pedido <strong>ya llegó a su destino</strong>, actualiza el estado correspondiente. Después de confirmar la llegada, podrás informar al cliente para que pueda recoger su pedido cuando corresponda.</p>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> el sistema sirve para registrar y realizar el seguimiento de la información del envío, pero el transporte físico es realizado por el courier. Por ello, utiliza siempre la información proporcionada o confirmada por la empresa encargada del despacho.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

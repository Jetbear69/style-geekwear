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
}" @open-orders-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Gestionar Pedidos</h2>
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
                    <p><strong>En este tutorial aprenderás a gestionar los pedidos de Style Geek Wear desde que son registrados hasta que finaliza su proceso.</strong> Desde este módulo podrás consultar la información de cada compra, revisar sus productos, verificar el pago y realizar el seguimiento de su estado.</p>
                    <p><strong>Para consultar tus pedidos:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica en el sidebar la sección <strong>Pedidos</strong>.</li>
                        <li>Haz clic en <strong>Pedidos</strong> para ingresar al módulo.</li>
                        <li>Visualiza la tabla con los pedidos registrados.</li>
                        <li>Utiliza la barra de búsqueda para localizar un pedido por la información disponible.</li>
                        <li>También puedes utilizar los filtros para encontrar pedidos según sus características o estado.</li>
                    </ol>
                    <p><strong>Para consultar el detalle de un pedido:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Localiza el pedido que deseas revisar en la tabla.</li>
                        <li>Haz clic en la acción disponible para <strong>ver el detalle</strong>.</li>
                        <li>Revisa los datos del cliente y la información general del pedido.</li>
                        <li>Consulta los productos comprados, cantidades, precios y total.</li>
                        <li>Revisa la información relacionada con el pago y el envío cuando corresponda.</li>
                    </ol>
                    <p>El pedido pasa por diferentes etapas durante su gestión. Utiliza el <strong>estado del pedido</strong> para identificar en qué momento del proceso se encuentra la compra, desde su preparación hasta el envío y la entrega.</p>
                    <p>Cuando necesites modificar información del pedido, utiliza la acción correspondiente y verifica los datos antes de guardar los cambios. Es importante que la información registrada coincida con la situación real de la compra.</p>
                    <p>También puedes consultar el pedido para verificar si el <strong>pago fue aprobado</strong> antes de continuar con su preparación y envío.</p>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> el estado del pago y el estado del pedido representan información diferente. El pago indica la situación de la transacción, mientras que el estado del pedido indica el avance de la compra dentro del proceso de atención.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

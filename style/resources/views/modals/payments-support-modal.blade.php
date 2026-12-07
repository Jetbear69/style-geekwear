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
}" @open-payments-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Consultar Pagos</h2>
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
                    <p><strong>En este tutorial aprenderás a consultar y controlar los pagos asociados a los pedidos de la tienda.</strong> El módulo permite verificar cómo se realizó una compra, cuánto se pagó y cuál es el estado de la transacción.</p>
                    <p><strong>Para consultar un pago:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica en el sidebar la sección <strong>Pagos</strong>, cuando esté disponible en tu menú.</li>
                        <li>Haz clic en <strong>Pagos</strong> para ingresar al módulo.</li>
                        <li>Utiliza la barra de búsqueda o los filtros disponibles para localizar una transacción.</li>
                        <li>Ubica el pago relacionado con el pedido que deseas revisar.</li>
                        <li>Accede al detalle para consultar toda la información disponible.</li>
                    </ol>
                    <p>En el detalle del pago podrás consultar el <strong>pedido asociado, método de pago, monto, código de transacción, fecha y estado del pago</strong>.</p>
                    <p>Style Geek Wear utiliza pagos realizados antes del envío del pedido. Según las opciones habilitadas, el cliente puede realizar el pago mediante <strong>Yape, Plin, transferencia o tarjeta</strong>.</p>
                    <p><strong>Para verificar si un pedido está correctamente pagado:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Localiza el pedido que deseas revisar.</li>
                        <li>Consulta la información de su pago.</li>
                        <li>Verifica el monto registrado.</li>
                        <li>Comprueba el método de pago utilizado.</li>
                        <li>Revisa que el estado de la transacción sea <strong>Aprobado</strong> antes de continuar con el proceso correspondiente.</li>
                    </ol>
                    <p>Los pagos rechazados no deben considerarse como pagos completados. De igual manera, un pago reembolsado indica que el importe registrado fue devuelto y debe revisarse junto con la situación del pedido.</p>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> no confundas el estado del pago con el estado del pedido. Una transacción puede estar aprobada mientras el pedido todavía se encuentra en preparación o en proceso de envío.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

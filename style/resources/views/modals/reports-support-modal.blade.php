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
}" @open-reports-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Consultar Reportes</h2>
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
                    <p><strong>En este tutorial aprenderás a consultar y exportar información sobre el rendimiento de Style Geek Wear.</strong> El módulo Reportes reúne información de ventas, pedidos, productos e inventario para que puedas revisar los resultados de la tienda durante diferentes períodos.</p>
                    <p><strong>Para consultar un reporte:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica en el sidebar la sección <strong>Reportes</strong>.</li>
                        <li>Haz clic en <strong>Reportes</strong> para ingresar al módulo.</li>
                        <li>Identifica el tipo de reporte que deseas consultar: <strong>Ventas, Pedidos, Productos o Inventario</strong>.</li>
                        <li>Revisa los indicadores y la información presentada en la tarjeta correspondiente.</li>
                        <li>Utiliza el botón <strong>Exportar Excel</strong> para descargar la información del reporte.</li>
                    </ol>
                    <p>El reporte de <strong>Ventas</strong> permite consultar las ventas totales, cantidad de pedidos, ticket promedio y comportamiento de las ventas durante el período correspondiente.</p>
                    <p>El reporte de <strong>Pedidos</strong> permite revisar la cantidad de pedidos, pedidos entregados, pedidos cancelados y la distribución de los pedidos según su estado.</p>
                    <p>El reporte de <strong>Productos</strong> permite conocer cuáles fueron los productos con mayor movimiento, las unidades vendidas y los ingresos generados por cada producto.</p>
                    <p>El reporte de <strong>Inventario</strong> permite consultar las unidades ingresadas, unidades vendidas, ajustes y demás movimientos registrados durante el período.</p>
                    <p><strong>Para generar un reporte general:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ubica la sección <strong>Reporte general</strong>.</li>
                        <li>Selecciona el período que deseas consultar.</li>
                        <li>Puedes elegir entre mes actual, mes anterior, últimos 3 meses, últimos 6 meses o este año.</li>
                        <li>Revisa el período seleccionado.</li>
                        <li>Haz clic en <strong>Exportar reporte general</strong>.</li>
                    </ol>
                    <p>El reporte general reúne información de ventas, pedidos, productos e inventario en un mismo archivo Excel, organizado en diferentes hojas para facilitar su consulta.</p>
                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> los reportes se generan utilizando la información registrada en el sistema. Para obtener resultados correctos, mantén actualizados los pedidos, pagos, productos y movimientos de inventario.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

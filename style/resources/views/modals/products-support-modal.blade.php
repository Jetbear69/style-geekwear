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
}" @open-products-support-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()" @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <h2 class="text-sm font-semibold text-[#111827]">Administrar Productos</h2>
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
                    <p><strong>En este tutorial aprenderás a administrar el catálogo y el inventario de Style Geek Wear.</strong> El módulo <strong>Productos</strong> del sidebar tiene dos secciones: <strong>Catálogo</strong>, para consultar y editar la información comercial, e <strong>Inventario</strong>, para controlar el stock por talla y registrar movimientos.</p>

                    <p><strong>Diferencia entre Catálogo e Inventario:</strong></p>
                    <ul class="list-disc list-inside space-y-1 ml-2">
                        <li><strong>Catálogo:</strong> muestra los productos con su imagen, precio, categoría, colección, color, género y estado. Desde aquí puedes ver el detalle y editar los datos del producto.</li>
                        <li><strong>Inventario:</strong> muestra el stock total y por talla, la disponibilidad y el stock mínimo. Aquí se registran los productos nuevos y se gestionan las entradas, salidas y ajustes.</li>
                    </ul>

                    <p><strong>Para registrar un producto nuevo:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>Ingresa a <strong>Productos → Inventario</strong>.</li>
                        <li>Haz clic en <strong>Nuevo registro</strong>.</li>
                        <li>En la pestaña <strong>Producto</strong>, completa nombre, descripción corta, categoría, colección, color, género, precio y costo.</li>
                        <li>El <strong>SKU se genera automáticamente</strong> según el prefijo de la categoría (por ejemplo <strong>ST-AN-</strong> para Anime).</li>
                        <li>Agrega la imagen principal y, si lo necesitas, imágenes adicionales.</li>
                        <li>Registra el <strong>stock inicial y el stock mínimo de cada talla</strong> (S, M, L, XL).</li>
                        <li>Revisa la información y guarda. El producto aparecerá en Catálogo e Inventario.</li>
                    </ol>

                    <p><strong>Para editar un producto:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>En <strong>Inventario</strong>, ubica el producto y usa la acción <strong>Editar</strong>.</li>
                        <li>Actualiza los datos comerciales o el stock por talla según corresponda.</li>
                        <li>Guarda los cambios.</li>
                    </ol>
                    <p>La categoría, colección, color y género <strong>sí se pueden editar</strong> para corregir clasificaciones. El <strong>SKU no se puede modificar</strong> una vez creado: es la identidad del producto y no cambia aunque se renombre la categoría.</p>

                    <p><strong>Para gestionar el stock:</strong></p>
                    <ol class="list-decimal list-inside space-y-1 ml-2">
                        <li>En <strong>Inventario</strong>, usa la acción <strong>Movimientos</strong> del producto.</li>
                        <li>Registra una entrada cuando recibas mercadería (<strong>Stock Inicial</strong> o <strong>Reposición</strong>).</li>
                        <li>Las ventas descuentan el stock automáticamente; los ajustes permiten corregir diferencias.</li>
                        <li>Consulta el historial de movimientos por talla y descarga el reporte cuando lo necesites.</li>
                    </ol>
                    <p>El sistema resalta el stock según su nivel: <strong>amarillo</strong> cuando llega al stock mínimo y <strong>rojo</strong> cuando queda en cero. En la tienda, el stock disponible de una talla baja automáticamente según la cantidad elegida en el carrito.</p>

                    <p><strong>Categorías, colecciones y colores:</strong></p>
                    <ul class="list-disc list-inside space-y-1 ml-2">
                        <li>Se crean desde <strong>Nuevo registro</strong>, en sus respectivas pestañas.</li>
                        <li>Puedes renombrarlos sin que cambie el SKU de los productos existentes.</li>
                        <li>No se pueden eliminar si tienen productos asociados, para evitar registros huérfanos.</li>
                    </ul>

                    <div class="flex items-start gap-2 border-dashed border border-[#A78BFA] p-2 rounded-lg bg-gray-50">
                        <x-lucide-info class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" />
                        <p><strong>Importante:</strong> cada producto tiene un solo SKU, no uno por talla ni por variante. Antes de guardar un movimiento verifica que estés trabajando con el producto y la talla correctos para evitar diferencias en el inventario.</p>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-3 bg-white border-t border-gray-100">
                <button @click="closeModal()" class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal detalle de pedido del cliente: info real + timeline vertical + acciones por estado. --}}
<div id="account-order-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="account-order-title">
    <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-5 sm:p-6">
            <div class="min-w-0">
                <h3 id="account-order-title" class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">—</h3>
                <p id="account-order-date" class="mt-0.5 text-xs text-slate-500">—</p>
            </div>
            <button type="button" data-account-modal-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-shop-dark hover:text-shop-dark" aria-label="Cerrar detalle"><x-lucide-x class="h-4 w-4" /></button>
        </div>

        <div id="account-order-body" class="hidden overflow-y-auto p-5 sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <span id="account-order-status" class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold">—</span>
                <span id="account-order-payment" class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold">—</span>
                <span id="account-order-total" class="ml-auto font-neue text-lg font-black text-shop-dark">—</span>
            </div>

            {{-- Timeline vertical con fechas reales --}}
            <ol id="account-order-timeline" class="mt-5 space-y-0"></ol>

            <h4 class="mt-6 text-xs font-bold uppercase tracking-wide text-shop-dark">Productos</h4>
            <ul id="account-order-items" class="mt-2.5 space-y-2.5"></ul>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-shop-bg p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Entrega</p>
                    <p id="account-order-address" class="mt-1 text-xs leading-5 text-shop-dark">—</p>
                </div>
                <div class="rounded-xl bg-shop-bg p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Pago y envío</p>
                    <p id="account-order-payment-info" class="mt-1 text-xs leading-5 text-shop-dark">—</p>
                    <p id="account-order-shipment-info" class="mt-1 text-xs leading-5 text-shop-dark">—</p>
                </div>
            </div>
            <p id="account-order-notes" class="mt-3 hidden rounded-xl border border-dashed border-slate-200 p-3 text-xs leading-5 text-slate-500"></p>

            <div id="account-order-actions" class="mt-5 flex flex-wrap gap-2"></div>
        </div>

        <div id="account-order-loading" class="flex items-center justify-center gap-2 p-10 text-xs font-semibold text-slate-500">
            <span class="h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-purple-500"></span>
            Cargando detalle...
        </div>
        <p id="account-order-error" class="hidden p-6 text-center text-xs font-semibold text-red-500"></p>
    </div>
</div>

{{-- Confirmar cancelación --}}
<div id="account-cancel-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="account-cancel-title">
    <div class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl">
        <h3 id="account-cancel-title" class="font-neue text-lg font-black uppercase text-shop-dark">Cancelar pedido</h3>
        <p class="mt-2 text-xs leading-5 text-slate-600">¿Seguro que quieres cancelar el pedido <span id="account-cancel-number" class="font-bold text-shop-dark">—</span>? Si ya pagaste, coordinamos la devolución por WhatsApp.</p>
        <p id="account-cancel-error" class="mt-3 hidden rounded-xl bg-red-50 p-2.5 text-[11px] font-semibold text-red-600"></p>
        <div class="mt-5 grid grid-cols-2 gap-2">
            <button type="button" data-account-cancel-close class="rounded-3xl border border-black bg-white px-4 py-2.5 text-xs font-bold text-black transition hover:bg-slate-50">Volver</button>
            <button type="button" id="account-cancel-confirm" class="rounded-3xl border border-black bg-red-500 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-600 disabled:opacity-50">Sí, cancelar</button>
        </div>
    </div>
</div>

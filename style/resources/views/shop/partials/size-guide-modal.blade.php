{{-- Guía de tallas (mismo diseño que los modales legales del registro) --}}
<div id="size-guide-modal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="size-guide-title">
    <div class="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl bg-white shadow-xl">
        <div class="relative flex items-center justify-center border-b border-slate-100 p-6">
            <div>
                <h3 id="size-guide-title" class="font-neue text-xl font-black uppercase text-shop-dark">Guía de tallas</h3>
            </div>
            <button type="button" data-close-size-guide class="absolute right-6 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-shop-dark hover:text-shop-dark" aria-label="Cerrar guía de tallas">
                <x-lucide-x class="h-4 w-4" />
            </button>
        </div>

        <div data-size-guide-scroll class="flex-1 space-y-4 overflow-y-auto p-6 text-xs leading-6 text-slate-600">
            <h4 class="text-center font-neue text-sm font-black uppercase text-shop-dark">Hombre</h4>
            <div class="overflow-hidden rounded-xl border border-slate-100">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-left text-slate-500">
                            <th class="px-3 py-2.5 font-semibold">Talla</th>
                            <th class="px-3 py-2.5 font-semibold">Ancho (cm)</th>
                            <th class="px-3 py-2.5 font-semibold">Largo (cm)</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-600">
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">S</td><td class="px-3 py-2.5">53 cm</td><td class="px-3 py-2.5">66 cm</td></tr>
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">M</td><td class="px-3 py-2.5">55 cm</td><td class="px-3 py-2.5">69 cm</td></tr>
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">L</td><td class="px-3 py-2.5">58 cm</td><td class="px-3 py-2.5">72 cm</td></tr>
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">XL</td><td class="px-3 py-2.5">60 cm</td><td class="px-3 py-2.5">75 cm</td></tr>
                    </tbody>
                </table>
            </div>

            <h4 class="text-center font-neue text-sm font-black uppercase text-shop-dark">Mujer</h4>
            <div class="overflow-hidden rounded-xl border border-slate-100">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-left text-slate-500">
                            <th class="px-3 py-2.5 font-semibold">Talla</th>
                            <th class="px-3 py-2.5 font-semibold">Ancho (cm)</th>
                            <th class="px-3 py-2.5 font-semibold">Largo (cm)</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-600">
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">S</td><td class="px-3 py-2.5">46 cm</td><td class="px-3 py-2.5">60 cm</td></tr>
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">M</td><td class="px-3 py-2.5">47 cm</td><td class="px-3 py-2.5">62 cm</td></tr>
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">L</td><td class="px-3 py-2.5">55 cm</td><td class="px-3 py-2.5">64 cm</td></tr>
                        <tr class="border-t border-slate-100"><td class="px-3 py-2.5 font-semibold text-shop-dark">XL</td><td class="px-3 py-2.5">59 cm</td><td class="px-3 py-2.5">67 cm</td></tr>
                    </tbody>
                </table>
            </div>

            <p class="text-[11px] leading-5 text-slate-500">*Todas las medidas están en CENTIMETROS y puede variar 1 centimetro en cualquier dirección.</p>
        </div>
    </div>
</div>

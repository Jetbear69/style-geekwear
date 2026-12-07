@extends('layouts.shop')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-black text-white">
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/95 to-black/80"></div>
        <div class="relative z-10 mx-auto flex min-h-[280px] max-w-7xl items-center px-4 py-14 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="mb-3 text-xs font-bold uppercase tracking-[0.28em] text-teal-500">Style Geek Wear</p>
                <h1 class="font-neue text-4xl sm:text-5xl font-black uppercase leading-[0.95] md:text-7xl">Política de envíos</h1>
                <p class="mt-5 font-neue text-lg text-slate-300 md:text-xl">Compra fácil, entrega rápida y seguimiento de tu pedido en todo el Perú.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        {{-- Cobertura --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">Cobertura</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Enviamos a todo el Perú</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Trabajamos con delivery motorizado en Lima y con courier Shalom para provincias. El costo del envío depende de la zona que elijas al finalizar la compra y se muestra siempre antes del pago, para que nunca haya sorpresas.</p>
        </div>

        {{-- Zonas y tarifas --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">Tarifas y plazos</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Zonas, costos y tiempos</h2>
            <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100" tabindex="0" role="region" aria-label="Tarifas y plazos de envío">
                <table class="w-full min-w-[560px] text-left text-xs">
                    <thead>
                        <tr class="bg-shop-bg text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 font-bold">Zona</th>
                            <th class="px-4 py-3 font-bold">Modalidad</th>
                            <th class="px-4 py-3 font-bold">Plazo estimado</th>
                            <th class="px-4 py-3 text-right font-bold">Costo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600">
                        <tr><td class="px-4 py-3 font-bold text-shop-dark">Lima Norte / Lima Centro</td><td class="px-4 py-3">Express (coordinado)</td><td class="px-4 py-3">Entrega coordinada</td><td class="px-4 py-3 text-right font-bold text-shop-dark">S/ 17.00</td></tr>
                        <tr><td class="px-4 py-3 font-bold text-shop-dark">Lima</td><td class="px-4 py-3">Regular (courier)</td><td class="px-4 py-3">2 a 4 días hábiles</td><td class="px-4 py-3 text-right font-bold text-shop-dark">S/ 15.00</td></tr>
                        <tr><td class="px-4 py-3 font-bold text-shop-dark">Provincias</td><td class="px-4 py-3">Regular (Shalom)</td><td class="px-4 py-3">3 a 7 días hábiles</td><td class="px-4 py-3 text-right font-bold text-shop-dark">S/ 15.00</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-xs text-slate-500">Los plazos corren desde la confirmación del pago. En pedidos con alta demanda o feriados, el plazo puede extenderse unos días; te avisamos por WhatsApp o correo.</p>
        </div>

        {{-- Preparación --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">Preparación</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Cómo preparamos tu pedido</h2>
            <ul class="mt-4 space-y-3 text-sm leading-6 text-gray-700">
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Preparamos y despachamos tu pedido en un plazo de <strong>1 a 3 días hábiles</strong> desde que se confirma el pago.</span></li>
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Te enviamos el número de seguimiento o constancia de envío por WhatsApp y correo electrónico.</span></li>
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Puedes revisar el estado de tu pedido en todo momento desde <a href="{{ route('shop.account.orders') }}" class="font-bold text-shop-dark underline transition hover:text-teal-600">Mis pedidos</a>.</span></li>
            </ul>
        </div>

        {{-- Entrega --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">Coordinación</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">El día de la entrega</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">En entregas con motorizado coordinamos previamente por WhatsApp un rango horario aproximado. Si no podemos ubicarte al llegar, esperamos un máximo de 10 minutos; pasado ese tiempo el pedido se reprograma y la segunda entrega tiene un costo de envío adicional.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">Pasados dos intentos de entrega fallidos por responsabilidad del cliente, el pedido se considera desistido. En ese caso escríbenos para coordinar la devolución del producto: el reenvío tiene costo adicional.</p>
        </div>

        {{-- Responsabilidad --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">Importante</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Responsabilidad del envío</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Los envíos a provincias se realizan a través de empresas de courier externas. Style Geek Wear no se responsabiliza por retrasos ocasionados por terceros (courier, clima, feriados locales o fuerza mayor). Si tu paquete llega dañado, toma fotos y escríbenos de inmediato: te ayudamos a gestionar el reclamo.</p>
        </div>

        {{-- Contacto --}}
        <div class="mt-6 rounded-2xl border border-teal-500/20 bg-teal-50 p-6 md:p-8">
            <h2 class="font-neue text-lg font-black uppercase text-teal-800">¿Dudas con tu envío?</h2>
            <p class="mt-2 text-sm leading-6 text-teal-900">Escríbenos por WhatsApp al <strong>999 999 999</strong> o a <strong>soporte@tutienda.com</strong> con tu número de pedido y te ayudamos de inmediato.</p>
        </div>
    </section>
@endsection

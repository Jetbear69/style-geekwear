@extends('layouts.shop')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-black text-white">
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/95 to-black/80"></div>
        <div class="relative z-10 mx-auto flex min-h-[280px] max-w-7xl items-center px-4 py-14 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="mb-3 text-xs font-bold uppercase tracking-[0.28em] text-teal-500">Style Geek Wear</p>
                <h1 class="font-neue text-4xl sm:text-5xl font-black uppercase leading-[0.95] md:text-7xl">Términos y<br>condiciones</h1>
                <p class="mt-5 font-neue text-lg text-slate-300 md:text-xl">Las reglas claras de nuestra tienda, para comprar con confianza.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">01</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Disposiciones generales</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Estos términos aplican a todas las compras realizadas a Style Geek Wear a través de nuestro sitio web o por nuestros canales de atención. Al realizar un pedido, declaras haberlos leído y aceptado en su versión vigente al momento de la compra.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">Para comprar debes ser mayor de 18 años y contar con un correo electrónico y una dirección de entrega válidos en el Perú.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">02</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Pedidos y confirmación</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Agregar productos al carrito y enviar el formulario de compra es una solicitud de pedido. Tu compra se confirma cuando verificamos el pago y te enviamos la confirmación por correo o WhatsApp. Podemos rechazar pedidos cuando exista un motivo justificado, como falta de stock o datos de envío incompletos.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">Una vez confirmada la compra no es posible cancelarla; si necesitas ayuda, escríbenos y buscaremos la mejor solución.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">03</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Precios y métodos de pago</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Todos los precios están expresados en soles e incluyen IGV. El costo de envío se calcula según la zona y se muestra siempre antes de que confirmes el pago. Aceptamos Yape y Plin, además de tarjetas de crédito o débito (Visa, Mastercard y American Express) mediante Mercado Pago.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">04</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Productos, colores y medidas</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Hacemos nuestro mejor esfuerzo para mostrar los colores y diseños con la mayor fidelidad posible, pero la visualización puede variar según la pantalla de tu dispositivo. Las medidas publicadas en la guía de tallas son aproximadas y pueden variar ligeramente según el material y el proceso de estampado.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">05</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Propiedad intelectual</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Todas las imágenes, diseños, logotipos y textos de este sitio son propiedad de Style Geek Wear o de sus licenciantes. No está permitida su reproducción total o parcial con fines comerciales sin nuestra autorización previa y por escrito.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">06</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Responsabilidad</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Nuestra responsabilidad se limita a lo establecido en el Código de Protección y Defensa del Consumidor peruano. No respondemos por retrasos o inconvenientes causados por terceros (couriers, entidades financieras) ni por eventos de fuerza mayor ajenos a nuestro control.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">07</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Modificaciones y ley aplicable</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Podemos actualizar estos términos, precios o condiciones en cualquier momento; la versión vigente será siempre la publicada en esta página. Para cualquier reclamo o consulta, nos comprometemos a atenderte y agotar la vía directa antes de acudir a INDECOPI, conforme a la ley peruana.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-teal-500/20 bg-teal-50 p-6 md:p-8">
            <h2 class="font-neue text-lg font-black uppercase text-teal-800">¿Hablamos?</h2>
            <p class="mt-2 text-sm leading-6 text-teal-900">Escríbenos a <strong>soporte@tutienda.com</strong> o por WhatsApp al <strong>999 999 999</strong>. Estamos en Av. Ejemplo 123, Lima.</p>
        </div>

        <p class="mt-8 text-xs text-slate-400">Última actualización: octubre 2026.</p>
    </section>
@endsection

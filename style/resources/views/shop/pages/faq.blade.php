@extends('layouts.shop')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-black text-white">
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/95 to-black/80"></div>
        <div class="relative z-10 mx-auto flex min-h-[280px] max-w-7xl items-center px-4 py-14 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="mb-3 text-xs font-bold uppercase tracking-[0.28em] text-teal-500">Style Geek Wear</p>
                <h1 class="font-neue text-4xl sm:text-5xl font-black uppercase leading-[0.95] md:text-7xl">Preguntas<br>frecuentes</h1>
                <p class="mt-5 font-neue text-lg text-slate-300 md:text-xl">Todo lo que necesitas saber antes de comprar tu polo.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        @php
            $faqs = [
                ['¿Con qué técnica estampan sus polos?', 'Todos nuestros diseños se estampan con impresión DTF: la tinta se aplica sobre un film textil que se adhiere al algodón mediante calor. Es una técnica que permite diseños complejos, colores vivos y una alta durabilidad lavado tras lavado.'],
                ['Qué tallas manejan y dónde veo las medidas?', 'Trabajamos con tallas S, M, L y XL, con corte unisex. En cada ficha de producto encuentras el botón «Guía de tallas» con las medidas en centímetros (ancho y largo) para que elijas la que mejor te quede.'],
                ['Tienen tienda física?', 'No, somos una tienda 100% online. Eso nos permite llegar a todo el Perú y enfocarnos en ofrecerte la mejor calidad posible. Si quieres ver un producto en persona, escríbenos por WhatsApp y te mostramos fotos y videos.'],
                ['Cómo realizo mi pedido?', 'Elige tu producto, selecciona talla y cantidad, agrégalo al carrito y finaliza en el checkout. Ahí eliges tu dirección de envío y tu método de pago. También puedes pedir por WhatsApp si prefieres atención directa.'],
                ['Qué métodos de pago aceptan?', 'Aceptamos Yape y Plin. También aceptamos tarjetas de crédito o débito (Visa, Mastercard y American Express) mediante Mercado Pago.'],
                ['Hacen envíos a todo el Perú? Cuánto tarda?', 'Sí, enviamos a todo el país. El costo y el plazo dependen de la zona que elijas al pagar: en Lima la entrega regular toma de 2 a 4 días hábiles y en provincias de 3 a 7 días hábiles. Puedes ver el detalle completo en nuestra página de Envíos.'],
                ['Cómo sé en qué estado va mi pedido?', 'Desde tu cuenta, en la sección Mis pedidos, puedes ver el estado en tiempo real (en preparación, empaquetado, enviado, listo para recojo o entregado) y el detalle completo de cada compra.'],
                ['Puedo cambiar o devolver un producto?', 'Sí, pero solo en casos de defectos de fábrica o errores nuestros, dentro de los plazos que indicamos en nuestra página de Cambios y devoluciones. Escríbenos con fotos del producto y tu número de pedido para ayudarte.'],
                ['Cómo cuido mi polo para que dure más?', 'Lávalo del revés con agua fría, no uses cloro, sécalo a la sombra y plancha por el reverso sin pasar directamente sobre el estampado. Así los colores se mantienen intactos por mucho más tiempo.'],
                ['Hacen diseños personalizados?', 'Por el momento no. Si te interesa un diseño personalizado para un pedido especial, escríbenos por WhatsApp y te contamos si podemos ayudarte.'],
            ];
        @endphp

        <div class="space-y-4">
            @foreach($faqs as $i => [$question, $answer])
                <article class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h2 class="font-neue text-base font-black uppercase text-shop-dark">
                        <span class="text-teal-500">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        {{ $question }}
                    </h2>
                    <p class="mt-2.5 text-sm leading-7 text-gray-700 text-justify">{{ $answer }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-8 rounded-2xl border border-teal-500/20 bg-teal-50 p-6 md:p-8">
            <h2 class="font-neue text-lg font-black uppercase text-teal-800">¿No encontraste tu respuesta?</h2>
            <p class="mt-2 text-sm leading-6 text-teal-900">Escríbenos por WhatsApp al <strong>999 999 999</strong> o a <strong>soporte@tutienda.com</strong>. También puedes visitar nuestra página de <a href="{{ route('shop.contact') }}" class="font-bold underline transition hover:text-teal-600">contacto</a>.</p>
        </div>
    </section>
@endsection

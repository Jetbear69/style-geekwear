@extends('layouts.shop')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-black text-white">
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/95 to-black/80"></div>
        <div class="relative z-10 mx-auto flex min-h-[280px] max-w-7xl items-center px-4 py-14 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="mb-3 text-xs font-bold uppercase tracking-[0.28em] text-teal-500">Style Geek Wear</p>
                <h1 class="font-neue text-4xl sm:text-5xl font-black uppercase leading-[0.95] md:text-7xl">Cambios y<br>devoluciones</h1>
                <p class="mt-5 font-neue text-lg text-slate-300 md:text-xl">Queremos que ames tu polo. Si algo sale mal, lo resolvemos.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        {{-- Cambios --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">01 · Cambios</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Cambios de producto</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Los cambios se aceptan únicamente por defectos de fábrica, dentro de los <strong>7 días hábiles</strong> siguientes a la recepción del pedido. El producto debe estar sin uso, sin lavados y con sus etiquetas intactas.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">No realizamos cambios cuando el pedido fue confirmado con una talla o diseño distintos a los solicitados por error del cliente, ni después del plazo indicado.</p>
        </div>

        {{-- Garantía --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">02 · Garantía</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Qué cubre la garantía</h2>
            <ul class="mt-4 space-y-3 text-sm leading-6 text-gray-700">
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Rasgaduras, huecos o costuras abiertas.</span></li>
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Estampado defectuoso, corroído o con errores de impresión atribuibles a la producción.</span></li>
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Envío de un producto distinto al solicitado (diseño, color o talla).</span></li>
            </ul>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">La garantía tiene una duración máxima de <strong>30 días</strong> desde la compra y no aplica cuando la prenda fue usada, lavada de forma indebida, alterada o perdió sus etiquetas. Tampoco aplica a desgaste normal por el uso.</p>
        </div>

        {{-- Devoluciones --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">03 · Devoluciones</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Devolución del dinero</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">No se aceptan devoluciones por decisión unilateral sin que exista un defecto de fábrica o un error nuestro. Si el producto no cumple con lo solicitado, evaluamos tu caso y, de corresponder, coordinamos el cambio o la devolución del valor del producto.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">El costo del envío no es reembolsable en ninguna condición. Cuando la devolución se aprueba por un defecto atribuible a nosotros, el recojo o reenvío corre por nuestra cuenta; en el resto de casos el cliente asume el costo del courier.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">Una vez recibido el producto devuelto, la evaluación toma hasta <strong>5 días hábiles</strong>.</p>
        </div>

        {{-- Cómo solicitar --}}
        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">Proceso</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">¿Cómo solicito un cambio?</h2>
            <ul class="mt-4 space-y-3 text-sm leading-6 text-gray-700">
                <li class="flex gap-2.5"><x-lucide-message-circle class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Escríbenos por WhatsApp al <strong>999 999 999</strong> o a <strong>soporte@tutienda.com</strong> con tu número de pedido.</span></li>
                <li class="flex gap-2.5"><x-lucide-camera class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Adjunta fotos o un video del producto para verificar el defecto.</span></li>
                <li class="flex gap-2.5"><x-lucide-package-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" /><span>Te indicamos los pasos para el recojo o reenvío y resolvemos tu caso.</span></li>
            </ul>
        </div>

        <div class="mt-6 rounded-2xl border border-teal-500/20 bg-teal-50 p-6 md:p-8">
            <h2 class="font-neue text-lg font-black uppercase text-teal-800">Estamos para ayudarte</h2>
            <p class="mt-2 text-sm leading-6 text-teal-900">Nuestro compromiso es que recibas un polo de calidad. Si algo no salió bien, cuéntanos y lo solucionamos juntos.</p>
        </div>
    </section>
@endsection

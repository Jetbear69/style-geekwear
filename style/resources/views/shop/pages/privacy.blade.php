@extends('layouts.shop')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-black text-white">
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/95 to-black/80"></div>
        <div class="relative z-10 mx-auto flex min-h-[280px] max-w-7xl items-center px-4 py-14 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="mb-3 text-xs font-bold uppercase tracking-[0.28em] text-teal-500">Ley N.º 29733 · Perú</p>
                <h1 class="font-neue text-4xl sm:text-5xl font-black uppercase leading-[0.95] md:text-7xl">Política de<br>privacidad</h1>
                <p class="mt-5 font-neue text-lg text-slate-300 md:text-xl">Tus datos son tuyos. Así los cuidamos en Style Geek Wear.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">01</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Quiénes somos</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Style Geek Wear es una tienda peruana de streetwear geek con RUC 20000000001, ubicada en Av. Ejemplo 123, Lima. Al comprar en nuestro sitio o crear una cuenta, confías en el tratamiento de tus datos personales. Esta política te explica de forma clara qué recopilamos y para qué lo usamos, de acuerdo con la Ley N.º 29733 de Protección de Datos Personales.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">02</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Qué datos recopilamos</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Cuando creas una cuenta o realizas una compra, recopilamos: nombre y apellidos, correo electrónico, teléfono, DNI (cuando es necesario para tu comprobante de pago), dirección de envío y el detalle de tus pedidos.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">Si decides iniciar sesión con Google, recibimos de Google únicamente tu nombre, correo electrónico e identificador de cuenta, con tu autorización previa.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">03</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Para qué usamos tus datos</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Usamos tus datos exclusivamente para gestionar tu cuenta, procesar tus pedidos y pagos, coordinar entregas, emitir comprobantes y atender tus consultas o solicitudes de cambio. Nunca vendemos ni cedemos tu información personal a terceros con fines comerciales.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">04</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Con quién compartimos tus datos</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Compartimos únicamente los datos necesarios con los couriers y servicios de entrega para despachar tu pedido, y con las entidades financieras que procesan tu pago. Ambos están obligados a tratar tu información de forma confidencial y solo para el fin del envío o cobro.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">05</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Cookies</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Nuestro sitio utiliza cookies necesarias para que funcione correctamente: mantener tu sesión iniciada, recordar tu carrito de compras y tus productos favoritos o vistos recientemente. No usamos cookies con fines publicitarios de terceros.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">Puedes desactivar las cookies desde la configuración de tu navegador, aunque algunas funciones del sitio podrían dejar de funcionar correctamente.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">06</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Cuánto tiempo guardamos tus datos</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Conservamos los datos de tu cuenta mientras mantengas una cuenta activa. Los datos de tus compras se conservan durante el plazo exigido por las normas tributarias y de protección al consumidor del Perú. Si cierras tu cuenta, eliminamos tus datos personales salvo obligación legal de conservarlos.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">07</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Tus derechos</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">De acuerdo con la Ley N.º 29733, tienes derecho a acceder a tus datos, rectificarlos si son incorrectos, cancelarlos, oponerte a su tratamiento o solicitar su eliminación cuando ya no sean necesarios. Puedes ejercerlos escribiéndonos y te responderemos en un plazo máximo de 20 días calendario.</p>
            <p class="mt-3 text-sm leading-7 text-gray-700 text-justify">También puedes actualizar la mayoría de tus datos por tu cuenta desde la sección Configuración de tu cuenta.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-teal-600">08</p>
            <h2 class="mt-1 font-neue text-xl font-black uppercase text-shop-dark">Seguridad</h2>
            <p class="mt-4 text-sm leading-7 text-gray-700 text-justify">Protegemos tu información con contraseñas cifradas, conexiones seguras y acceso restringido a los datos. Recomendamos usar una contraseña única y no compartirla con nadie.</p>
        </div>

        <div class="mt-6 rounded-2xl border border-teal-500/20 bg-teal-50 p-6 md:p-8">
            <h2 class="font-neue text-lg font-black uppercase text-teal-800">Contacto</h2>
            <p class="mt-2 text-sm leading-6 text-teal-900">Si tienes dudas sobre esta política o quieres ejercer tus derechos, escríbenos a <strong>soporte@tutienda.com</strong> o por WhatsApp al <strong>999 999 999</strong>. Atención: Av. Ejemplo 123, Lima.</p>
        </div>

        <p class="mt-8 text-xs text-slate-400">Última actualización: octubre 2026.</p>
    </section>
@endsection

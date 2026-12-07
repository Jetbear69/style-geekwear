<!DOCTYPE html>
<html lang="es">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Style Suite</title>
    {{-- Favicon exclusivo del panel administrativo (login incluido). --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('images/branding/favicon-admin.ico') }}?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/branding/favicon-admin-32.png') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/branding/favicon-admin-180.png') }}?v=1">

    @vite(['resources/css/app.css'])

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

</head>

<body class="min-h-screen overflow-hidden bg-[#F0F2F5] text-slate-900" style="font-family:'Manrope',sans-serif;">

    <main class="h-screen flex items-center justify-center p-3 md:p-5">

        <div
            class="
                w-full
                max-w-7xl
                h-[calc(100vh-1.5rem)]
                bg-white
                rounded-[28px]
                overflow-hidden
                shadow-[0_24px_80px_rgba(15,23,42,0.10)]
                grid
                grid-cols-1
                lg:grid-cols-2
            ">

            {{-- IMAGEN --}}
            <div class="relative min-h-[260px] lg:min-h-full overflow-hidden">

                <img
                    src="{{ asset('images/shop/banner-login.jpg') }}"
                    class="w-full h-full object-cover"
                    alt="Style">

                <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/20 to-transparent"></div>

                <div class="absolute inset-0 flex flex-col justify-end p-8 md:p-10 text-white">

                    <div class="max-w-md space-y-4 pb-2">

                        <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-4 py-1 text-xs uppercase tracking-[0.32em] text-[#F3E7C5] backdrop-blur-md">
                            SISTEMA ADMINISTRATIVO
                        </span>

                        <h2 class="text-2xl md:text-4xl font-semibold leading-tight">
                            Controla tu tienda con una interfaz intuitiva.
                        </h2>

                        <p class="text-white/80 text-sm md:text-base leading-7">
                            Acceso exclusivo para personas autorizadas.
                        </p>

                        <p class="text-white/80 text-xs leading-7">
                            v1.0.0
                        </p>

                    </div>

                </div>

            </div>

            {{-- CONTENIDO --}}
            <div class="flex items-center justify-center bg-white px-6 py-8 md:px-10 lg:px-12 relative">

                {{-- Botón volver --}}
                @if(request()->routeIs('password.*'))
                <a href="{{ route('login') }}" class="absolute top-6 left-6 flex items-center gap-2 px-3 py-2 rounded-lg text-gray-500 hover:bg-[#F0EDFF] hover:text-[#6D4AFF] transition" title="Volver">
                    <x-lucide-arrow-left-to-line class="w-5 h-5" />
                    <span class="text-sm font-medium">Volver atrás</span>
                </a>
                @endif

                <div class="w-full max-w-md xl:max-w-lg">

                    <div class="mb-8 flex justify-center">

                        <img src="{{ asset('images/logo.png') }}" alt="Style" class="h-28 w-auto object-contain" />

                    </div>

                    <div class="mb-10 space-y-3">

                        <p class="text-xs uppercase tracking-[0.35em] text-[#7C3AED] font-semibold">
                            Inicio de sesión
                        </p>

                        <h2 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">
                            Bienvenido de vuelta
                        </h2>

                        <p class="text-sm md:text-[15px] text-slate-500 leading-7 max-w-xl mx-auto">
                            Ingresa para acceder al panel administrativo de tu tienda.
                        </p>

                    </div>

                    {{ $slot }}

                </div>

            </div>

        </div>

    </main>

</body>
</html>

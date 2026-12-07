<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Aísla favoritos y recién vistos por cuenta en el navegador. --}}
    <meta name="customer-id" content="{{ auth('customer')->id() ?? '' }}">
    <title>@yield('title', 'Style Geek Wear')</title>
    {{-- Favicon exclusivo de la tienda (no comparte con el panel admin). --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('images/branding/favicon-shop.ico') }}?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/branding/favicon-shop-32.png') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/branding/favicon-shop-180.png') }}?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.cdnfonts.com/css/neue-haas-grotesk-text-pro" rel="stylesheet">
    <style>
        @keyframes marquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-25%); }
        }
        .animate-marquee {
            animation: marquee 4s linear infinite;
            will-change: transform;
        }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'neue': ['"Neue Haas Grotesk Text Pro"', 'Inter', 'system-ui', 'sans-serif'],
                        'dancing': ['"Dancing Script"', 'cursive'],
                    },
                    colors: {
                        shop: {
                            bg: '#F0F2F5',
                            card: '#FFFFFF',
                            dark: '#1F2937',
                            purple: {
                                DEFAULT: '#7C3AED',
                                dark: '#4C1D95',
                                light: '#EDE9FE',
                                soft: '#F5F3FF'
                            }
                        }
                    }
                }
            }
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/shop/navbar.js', 'resources/js/shop/shop.js', 'resources/js/shop/product-show.js', 'resources/js/shop/size-guide-modal.js', 'resources/js/shop/back-to-top.js', 'resources/js/shop/contact.js', 'resources/js/shop/cart-page.js', 'resources/js/shop/account.js', 'resources/js/shop/checkout.js'])
</head>
<body class="bg-shop-bg min-h-screen flex flex-col">
    @include('shop.partials.navbar')

<main class="flex-1 pt-20">
    @yield('content')
</main>

    @include('shop.partials.footer')

    <button id="shop-back-to-top" class="fixed bottom-6 right-6 z-50 inline-flex items-center justify-center w-10 h-10 rounded-full bg-white text-shop-dark border border-black shadow-sm opacity-0 pointer-events-none transition-opacity duration-300 hover:bg-shop-purple hover:text-white hover:border-shop-purple">
        <x-lucide-chevron-up class="h-5 w-5" />
    </button>
</body>
</html>

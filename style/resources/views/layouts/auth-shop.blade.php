<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Style Geek Wear')</title>
    {{-- Favicon exclusivo de la tienda (no comparte con el panel admin). --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('images/branding/favicon-shop.ico') }}?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/branding/favicon-shop-32.png') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/branding/favicon-shop-180.png') }}?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.cdnfonts.com/css/neue-haas-grotesk-text-pro" rel="stylesheet">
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
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/shop/auth.js'])
</head>
<body class="bg-shop-bg min-h-screen">
    <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
        @yield('content')
    </main>
</body>
</html>

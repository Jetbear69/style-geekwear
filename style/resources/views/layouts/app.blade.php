<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Style Suite') }}</title>
    {{-- Favicon exclusivo del panel administrativo. --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('images/branding/favicon-admin.ico') }}?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/branding/favicon-admin-32.png') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/branding/favicon-admin-180.png') }}?v=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="preload" href="{{ asset('images/logo.png') }}" as="image">

    <style>
        img[src*="logo.png"] {
            height: 100px !important;
            width: auto !important;
            max-width: 100% !important;
            object-fit: contain !important;
            display: block !important;
        }

        .system-status-panel {
            min-height: 130px !important;
            max-height: 130px !important;
            min-width: 100% !important;
            max-width: 100% !important;
            overflow: hidden !important;
        }

        .system-status-container {
            min-width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#F0F2F5]">
    <div x-data="{ sidebarOpen: true }" class="flex min-h-screen p-3 gap-3">
        <x-sidebar />

        <div class="flex-1 flex flex-col min-w-0 min-h-[calc(100vh-1.5rem)]">
            <x-navbar />

            <main id="app-main-content" class="flex-1 p-4 lg:p-5 overflow-auto">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>

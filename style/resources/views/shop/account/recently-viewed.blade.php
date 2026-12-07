@extends('shop.account.layout')

@section('account_title', 'Recién vistos')

@section('account_content')
    <section class="min-h-[380px] rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Productos que has visto recientemente</h2>
        <div id="account-recent-empty" class="mt-4 hidden rounded-xl bg-shop-bg p-8 text-center">
            <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-white text-shop-dark"><x-lucide-history class="h-5 w-5" /></span>
            <p class="mt-3 text-sm font-bold text-shop-dark">Aún no has visto productos.</p>
            <p class="mt-1 text-xs text-slate-500">Explora el catálogo y aparecerán aquí.</p>
            <a href="{{ route('shop.products.index') }}" class="mt-4 inline-flex items-center justify-center rounded-3xl border border-black bg-black px-6 py-2.5 text-xs font-bold text-white transition hover:text-white">Explorar tienda</a>
        </div>
        <div id="account-recent-grid" class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3"></div>
    </section>
@endsection

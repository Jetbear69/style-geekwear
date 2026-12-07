<div id="cart-dropdown" class="hidden fixed left-4 right-4 top-20 z-50 rounded-xl border border-gray-100 bg-white shadow-lg sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-96">
    <div class="p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-shop-dark">Tu carrito</h3>
            <button id="cart-close" class="text-gray-400 hover:text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div id="cart-items" class="space-y-3 max-h-80 overflow-y-auto">
            <p class="text-sm text-gray-500 text-center py-4">Cargando...</p>
        </div>
        <div id="cart-footer" class="hidden border-t border-gray-100 pt-3 mt-3">
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm font-medium text-shop-dark">Total</span>
                <span id="cart-total" class="text-sm font-bold text-shop-dark">S/ 0.00</span>
            </div>
            <a href="{{ route('cart.index') }}" id="cart-view-btn" class="relative inline-flex items-center justify-center bg-white text-black border border-black px-4 py-2 rounded-2xl text-sm font-semibold overflow-hidden transition-colors duration-300 hover:text-white w-full">
                <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                    <span id="cart-view-fill" class="w-full aspect-square bg-shop-purple rounded-full transition-transform duration-300 ease-out translate-y-full"></span>
                </span>
                <span id="cart-view-text" class="relative z-10 transition-colors duration-300">Ver carrito</span>
            </a>
            <a href="{{ route('cart.checkout') }}" id="cart-checkout-btn" class="relative inline-flex items-center justify-center bg-black text-white border border-black px-4 py-2 rounded-2xl text-sm font-semibold overflow-hidden transition-colors duration-300 hover:text-white w-full mt-2">
                <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                    <span id="cart-checkout-fill" class="w-full aspect-square bg-teal-500 rounded-full transition-transform duration-300 ease-out translate-y-full"></span>
                </span>
                <span id="cart-checkout-text" class="relative z-10 transition-colors duration-300">Ir al checkout</span>
            </a>
        </div>
    </div>
</div>

<?php

use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\ProductsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('shop.home');

Route::prefix('productos')->name('shop.products.')->group(function () {
    Route::get('/', [ProductsController::class, 'index'])->name('index');
    Route::get('/{slug}', [ProductsController::class, 'show'])->name('show');
});

Route::prefix('colecciones')->name('shop.collections.')->group(function () {
    Route::get('/', [ProductsController::class, 'collections'])->name('index');
});

Route::get('/nosotros', [\App\Http\Controllers\Shop\PageController::class, 'about'])->name('shop.about');
Route::get('/contacto', [\App\Http\Controllers\Shop\PageController::class, 'contact'])->name('shop.contact');
Route::post('/contacto', [\App\Http\Controllers\Shop\PageController::class, 'sendContact'])
    ->middleware('throttle:5,1')
    ->name('shop.contact.send');

// Páginas legales e informativas del footer
Route::get('/envios', [\App\Http\Controllers\Shop\PageController::class, 'shipping'])->name('shop.shipping');
Route::get('/devoluciones', [\App\Http\Controllers\Shop\PageController::class, 'refunds'])->name('shop.refunds');
Route::get('/preguntas-frecuentes', [\App\Http\Controllers\Shop\PageController::class, 'faq'])->name('shop.faq');
Route::get('/politica-de-privacidad', [\App\Http\Controllers\Shop\PageController::class, 'privacy'])->name('shop.privacy');
Route::get('/terminos-y-condiciones', [\App\Http\Controllers\Shop\PageController::class, 'terms'])->name('shop.terms');

Route::prefix('carrito')->name('cart.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Shop\CartController::class, 'index'])->name('index');
    Route::get('/data', [\App\Http\Controllers\Shop\CartController::class, 'data'])->name('data');
    Route::post('/agregar/{slug}', [\App\Http\Controllers\Shop\CartController::class, 'add'])->name('add');
    Route::post('/actualizar/{key}', [\App\Http\Controllers\Shop\CartController::class, 'update'])->name('update');
    Route::post('/eliminar/{key}', [\App\Http\Controllers\Shop\CartController::class, 'remove'])->name('remove');
    Route::post('/vaciar', [\App\Http\Controllers\Shop\CartController::class, 'clear'])->name('clear');
    Route::post('/cupon', [\App\Http\Controllers\Shop\CartController::class, 'applyCoupon'])->name('coupon');
    Route::get('/checkout', [\App\Http\Controllers\Shop\CartController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [\App\Http\Controllers\Shop\CartController::class, 'store'])->name('checkout.store');
    Route::get('/pedido-recibido', [\App\Http\Controllers\Shop\CartController::class, 'received'])->middleware('auth:customer')->name('received');
    Route::get('/pago/mercadopago/{order}/resultado', [\App\Http\Controllers\Shop\MercadoPagoController::class, 'result'])->middleware('auth:customer')->name('mp.result');
    Route::get('/pago/mercadopago/{order}/estado', [\App\Http\Controllers\Shop\MercadoPagoController::class, 'status'])->middleware('auth:customer')->name('mp.status');
    Route::post('/pago/mercadopago/{order}/reintentar', [\App\Http\Controllers\Shop\MercadoPagoController::class, 'retry'])->middleware('auth:customer')->name('mp.retry');
});

Route::post('/webhooks/mercadopago', [\App\Http\Controllers\Shop\MercadoPagoController::class, 'webhook'])->name('webhooks.mercadopago');

Route::prefix('cuenta')->name('shop.account.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('/login', [\App\Http\Controllers\Shop\AccountController::class, 'login'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Shop\AccountController::class, 'doLogin'])->name('login.post');
        Route::get('/login/google', [\App\Http\Controllers\Shop\AccountController::class, 'redirectToGoogle'])->name('login.google');
        Route::get('/login/google/callback', [\App\Http\Controllers\Shop\AccountController::class, 'handleGoogleCallback'])->name('login.google.callback');
        Route::get('/register', [\App\Http\Controllers\Shop\AccountController::class, 'register'])->name('register');
        Route::post('/register', [\App\Http\Controllers\Shop\AccountController::class, 'doRegister'])->name('register.post');
        // Recuperación de contraseña de clientes (broker propio: customers).
        Route::get('/olvide-contrasena', [\App\Http\Controllers\Shop\CustomerPasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('/olvide-contrasena', [\App\Http\Controllers\Shop\CustomerPasswordResetLinkController::class, 'store'])->name('password.email');
        Route::get('/restablecer-contrasena/{token}', [\App\Http\Controllers\Shop\CustomerNewPasswordController::class, 'create'])->name('password.reset');
        Route::post('/restablecer-contrasena', [\App\Http\Controllers\Shop\CustomerNewPasswordController::class, 'store'])->name('password.store');
    });
    Route::middleware('auth:customer')->group(function () {
        // Mi cuenta (nuevas vistas con sidebar).
        Route::get('/', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'index'])->name('dashboard');
        Route::get('/pedidos', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'orders'])->name('orders');
        Route::get('/pedidos/{id}/detalle', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'orderDetail'])->name('orders.detail');
        Route::get('/pedidos/{payment}/comprobante', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'receipt'])->name('orders.receipt');
        Route::post('/pedidos/{id}/cancelar', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'cancelOrder'])->name('orders.cancel');
        Route::get('/recien-vistos', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'recentlyViewed'])->name('recently-viewed');
        Route::get('/favoritos', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'favorites'])->name('favorites');
        Route::get('/configuracion', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'settings'])->name('settings');
        Route::put('/configuracion', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'updateProfile'])->name('settings.update');
        Route::put('/configuracion/password', [\App\Http\Controllers\Shop\CustomerAccountController::class, 'updatePassword'])->name('password.update');
        Route::post('/logout', [\App\Http\Controllers\Shop\AccountController::class, 'logout'])->name('logout');
    });
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

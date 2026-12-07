<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CollectionController;
use App\Http\Controllers\Admin\ColorController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\InventoryMovementController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\SystemStatusController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Guard "web" explícito para no depender del guard por defecto de la sesión.
Route::middleware(['auth:web', 'admin.access'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/dashboard', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/dashboard/activities/export', [DashboardController::class, 'exportActivities'])
        ->name('activities.export');

    Route::get('/products/search', [ProductController::class, 'search'])->name('products.search');
    Route::resource('products', ProductController::class);

    Route::get('/categories/json', [CategoryController::class, 'json'])->name('categories.json');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/colors/json', [ColorController::class, 'json'])->name('colors.json');
    Route::post('/colors', [ColorController::class, 'store'])->name('colors.store');
    Route::put('/colors/{id}', [ColorController::class, 'update'])->name('colors.update');
    Route::delete('/colors/{id}', [ColorController::class, 'destroy'])->name('colors.destroy');

    Route::get('/collections/json', [CollectionController::class, 'json'])->name('collections.json');
    Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
    Route::put('/collections/{id}', [CollectionController::class, 'update'])->name('collections.update');
    Route::delete('/collections/{id}', [CollectionController::class, 'destroy'])->name('collections.destroy');

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/export', [InventoryController::class, 'export'])->name('inventory.export');
    Route::get('/inventory/{id}', [InventoryController::class, 'show'])->name('inventory.show');
    Route::put('/inventory/{id}', [InventoryController::class, 'update'])->name('inventory.update');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/next-number', [OrderController::class, 'nextNumber'])->name('orders.next-number');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{id}/pack', [OrderController::class, 'pack'])->name('orders.pack');
    Route::post('/orders/{id}/ready-for-pickup', [ShipmentController::class, 'readyForPickup'])->name('orders.ready-for-pickup');
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/shipments/create/{orderId}', [ShipmentController::class, 'create'])->name('shipments.create');
    Route::post('/shipments/{orderId}', [ShipmentController::class, 'store'])->name('shipments.store');
    Route::get('/shipments/order/{orderId}', [ShipmentController::class, 'showByOrder'])->name('shipments.by-order');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::patch('/shipments/{id}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.status');

    Route::get('/inventory-movements/product/{id}', [InventoryMovementController::class, 'byProduct'])->name('inventory-movements.by-product');
    Route::get('/inventory-movements/export/{id}', [InventoryMovementController::class, 'export'])->name('inventory-movements.export');
    Route::resource('inventory-movements', InventoryMovementController::class);

    Route::resource('payments', PaymentController::class);
    Route::get('/payments/export', [PaymentController::class, 'export'])->name('payments.export');
    Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::post('/payments/{payment}/sync', [PaymentController::class, 'sync'])->name('payments.sync');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'generateReceipt'])->name('payments.receipt');

    Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
    Route::resource('users', UserController::class);

    Route::get('/customers/export', [CustomerController::class, 'export'])->name('customers.export');
    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::post('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::resource('customers', CustomerController::class)->except(['show', 'edit', 'update', 'destroy']);

    Route::get('/support', [SupportController::class, 'index'])->name('support.index');

    Route::resource('reports', ReportController::class);
    Route::get('/reports/export/ventas', [ReportController::class, 'exportVentas'])->name('reports.export-ventas');
    Route::get('/reports/export/pedidos', [ReportController::class, 'exportPedidos'])->name('reports.export-pedidos');
    Route::get('/reports/export/productos', [ReportController::class, 'exportProductos'])->name('reports.export-productos');
    Route::get('/reports/export/inventario', [ReportController::class, 'exportInventario'])->name('reports.export-inventario');
    Route::get('/reports/export/general', [ReportController::class, 'exportGeneral'])->name('reports.export-general');

    Route::resource('settings', SettingController::class);
    Route::post('/settings/update-store', [SettingController::class, 'updateStoreSettings'])->name('settings.update-store');
    Route::post('/settings/update-receipt', [SettingController::class, 'updateReceiptSettings'])->name('settings.update-receipt');
    Route::post('/settings/update-income-targets', [SettingController::class, 'updateIncomeTargetSettings'])->name('settings.update-income-targets');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('api')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/count', [NotificationController::class, 'count'])->name('notifications.count');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/{id}/click', [NotificationController::class, 'click'])->name('notifications.click');

        Route::get('/system/status', [SystemStatusController::class, 'status'])->name('api.system.status');
        Route::post('/system/verify', [SystemStatusController::class, 'verify'])->name('api.system.verify');
    });
});

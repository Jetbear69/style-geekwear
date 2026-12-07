<?php

use App\Console\Commands\CheckStockAlerts;
use App\Console\Commands\RemindPendingPayments;
use App\Console\Commands\VerifyInventoryConsistency;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(CheckStockAlerts::class)
    ->daily()
    ->description('Revisar alertas de stock (LOW_STOCK / OUT_OF_STOCK)');

Schedule::command(VerifyInventoryConsistency::class)
    ->daily()
    ->description('Verificar consistencia entre inventories.current_stock y SUM(product_sizes.stock)');

Schedule::command(RemindPendingPayments::class)
    ->hourly()
    ->withoutOverlapping()
    ->description('Recordar pagos pendientes con más de 20 horas (reserva de 24h)');

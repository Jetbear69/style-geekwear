<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Utilidades de cupones de descuento.
 *
 * La configuración vive en config/coupons.php para que el carrito, la portada
 * y el asistente IA compartan la misma vigencia.
 */
class Coupon
{
    /**
     * @return array<int, array{code: string, percent: float|int, expires_at: string}>
     */
    public static function all(): array
    {
        return (array) config('coupons.coupons', []);
    }

    /**
     * Busca un cupón por código (ignorando mayúsculas y espacios).
     *
     * @return array{code: string, percent: float|int, expires_at: string}|null
     */
    public static function find(?string $code): ?array
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return null;
        }

        foreach (self::all() as $coupon) {
            if (strtoupper((string) ($coupon['code'] ?? '')) === $code) {
                return $coupon;
            }
        }

        return null;
    }

    /**
     * @param  array{expires_at?: string}  $coupon
     */
    public static function isExpired(array $coupon, ?Carbon $now = null): bool
    {
        $expiresAt = $coupon['expires_at'] ?? null;

        if (! $expiresAt) {
            return false;
        }

        // La fecha de caducidad se considera inclusive: el cupón sigue
        // vigente durante todo el día indicado.
        return ($now ?? Carbon::now())->greaterThan(
            Carbon::parse($expiresAt)->endOfDay()
        );
    }

    /**
     * @param  array{expires_at?: string}  $coupon
     */
    public static function isActive(array $coupon, ?Carbon $now = null): bool
    {
        return ! self::isExpired($coupon, $now);
    }

    /**
     * @param  array{percent?: float|int}  $coupon
     */
    public static function percent(array $coupon): float
    {
        return (float) ($coupon['percent'] ?? 0);
    }

    /**
     * Texto legible de la fecha de vencimiento, por ejemplo
     * "15 de diciembre del 2026".
     *
     * @param  array{expires_at?: string}  $coupon
     */
    public static function expirationLabel(array $coupon): string
    {
        $expiresAt = $coupon['expires_at'] ?? null;

        if (! $expiresAt) {
            return '';
        }

        return Carbon::parse($expiresAt)
            ->locale('es')
            ->isoFormat('D [de] MMMM [del] YYYY');
    }
}

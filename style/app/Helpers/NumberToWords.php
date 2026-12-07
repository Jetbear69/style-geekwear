<?php

namespace App\Helpers;

class NumberToWords
{
    public static function toCurrency(float $amount, string $currency = 'PEN'): string
    {
        $amount = round($amount, 2);
        $integerPart = (int) floor($amount);
        $decimalPart = (int) round(($amount - $integerPart) * 100);

        $text = self::toSpanish($integerPart);
        $text .= ' con ' . str_pad($decimalPart, 2, '0', STR_PAD_LEFT) . '/100 Soles';

        return ucfirst($text);
    }

    private static function toSpanish(int $number): string
    {
        if ($number === 0) {
            return 'cero';
        }

        $units = [
            '', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
            'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve',
        ];

        $tens = [
            '', '', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa',
        ];

        $hundreds = [
            '', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos',
        ];

        if ($number < 20) {
            return $units[$number];
        }

        if ($number < 100) {
            $ten = (int) floor($number / 10);
            $unit = $number % 10;

            if ($unit === 0) {
                return $tens[$ten];
            }

            if ($ten === 2) {
                return 'veinti' . $units[$unit];
            }

            return $tens[$ten] . ' y ' . $units[$unit];
        }

        if ($number === 100) {
            return 'cien';
        }

        if ($number < 1000) {
            $hundred = (int) floor($number / 100);
            $rest = $number % 100;

            return $hundreds[$hundred] . ' ' . self::toSpanish($rest);
        }

        if ($number === 1000) {
            return 'mil';
        }

        if ($number < 1000000) {
            $thousands = (int) floor($number / 1000);
            $rest = $number % 1000;

            if ($thousands === 1) {
                return 'mil ' . self::toSpanish($rest);
            }

            return self::toSpanish($thousands) . ' mil ' . self::toSpanish($rest);
        }

        if ($number === 1000000) {
            return 'un millón';
        }

        if ($number < 2000000) {
            return 'un millón ' . self::toSpanish($number % 1000000);
        }

        return self::toSpanish((int) floor($number / 1000000)) . ' millones ' . self::toSpanish($number % 1000000);
    }
}

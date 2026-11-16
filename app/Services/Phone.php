<?php

namespace App\Services;

class Phone
{
    public const COUNTRIES = [
        '966' => ['السعودية', 9], '971' => ['الإمارات', 9], '965' => ['الكويت', 8], '973' => ['البحرين', 8],
        '974' => ['قطر', 8], '968' => ['عُمان', 8], '20' => ['مصر', 10], '962' => ['الأردن', 9],
    ];

    /** Normalise to E.164 (+9665XXXXXXXX). Returns null when the number can't be valid. */
    public static function normalize(string $country, string $number): ?string
    {
        $country = ltrim(preg_replace('/\D/', '', $country), '0');
        $map = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];
        $digits = preg_replace('/\D/', '', strtr($number, $map));
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if ($country && str_starts_with($digits, $country) && strlen($digits) > strlen($country) + 7) {
            $digits = substr($digits, strlen($country));
        }
        $digits = ltrim($digits, '0');
        $expected = self::COUNTRIES[$country][1] ?? null;
        if (! $country || ($expected && strlen($digits) !== $expected) || (! $expected && (strlen($digits) < 7 || strlen($digits) > 12))) {
            return null;
        }

        return '+'.$country.$digits;
    }

    public static function mask(string $e164): string
    {
        return substr($e164, 0, 4).str_repeat('•', max(0, strlen($e164) - 7)).substr($e164, -3);
    }
}

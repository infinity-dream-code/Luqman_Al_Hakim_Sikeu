<?php

namespace App\Support;

/**
 * Aturan VA & tipe pembayaran per kode unit (mst_sekolah.CODE01 / scctcust.CODE01).
 * Luqman Al Hakim: default VA dari config APP_NOVA (751011), PSB STAI APP_NOVA_PSB (751033).
 * Semua unit dianggap open payment (boleh cicil) kecuali ditandai closed di MAP.
 */
class UnitPayment
{
    /** STAI — bisa pakai VA PSB bila diperlukan. */
    public const UNIT_STAI = '51';

    /** @var array<string, array{va: string, open: bool, label: string}>|null */
    private static ?array $mapCache = null;

    private static function defaultVa(): string
    {
        return (string) config('app.nova', 751011);
    }

    private static function psbVa(): string
    {
        return (string) config('app.nova_psb', 751033);
    }

    /** @return array<string, array{va: string, open: bool, label: string}> */
    private static function map(): array
    {
        if (self::$mapCache !== null) {
            return self::$mapCache;
        }

        $defaultVa = self::defaultVa();

        self::$mapCache = [
            '11' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '21' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '31' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '41' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '51' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '52' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
        ];

        return self::$mapCache;
    }

    public static function normalizeUnitCode(mixed $code): string
    {
        $digits = preg_replace('/\D/', '', (string) $code);

        return $digits === null ? '' : $digits;
    }

    /** @return array{va: string, open: bool, label: string}|null */
    public static function rules(mixed $unitCode): ?array
    {
        $code = self::normalizeUnitCode($unitCode);
        if ($code === '') {
            return null;
        }

        return self::map()[$code] ?? null;
    }

    public static function vaPrefix(mixed $unitCode, ?string $default = null): string
    {
        $fallback = $default ?? self::defaultVa();

        return self::rules($unitCode)['va'] ?? $fallback;
    }

    public static function isOpenPayment(mixed $unitCode): bool
    {
        $rules = self::rules($unitCode);
        if ($rules === null) {
            // Default Luqman: boleh cicil bila unit tidak dikenal
            return true;
        }

        return (bool) $rules['open'];
    }

    public static function isClosedPayment(mixed $unitCode): bool
    {
        return !self::isOpenPayment($unitCode);
    }

    public static function psbPrefix(): string
    {
        return self::psbVa();
    }
}

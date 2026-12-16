<?php

namespace App\Support;

/**
 * Aturan VA & tipe pembayaran per kode unit (mst_sekolah.CODE01 / scctcust.CODE01).
 * STAI (51) → 751033
 * Unit lain → 751011
 */
class UnitPayment
{
    public const UNIT_STAI = '51';

    /** @var array<string, array{va: string, open: bool, label: string}>|null */
    private static ?array $mapCache = null;

    private static function defaultVa(): string
    {
        return (string) config('app.nova', 751011);
    }

    private static function staiVa(): string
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
        $staiVa = self::staiVa();

        self::$mapCache = [
            '11' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '21' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '31' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            '41' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
            self::UNIT_STAI => ['va' => $staiVa, 'open' => true, 'label' => 'Open Payment STAI'],
            '52' => ['va' => $defaultVa, 'open' => true, 'label' => 'Open Payment'],
        ];

        return self::$mapCache;
    }

    public static function normalizeUnitCode(mixed $code): string
    {
        $raw = trim((string) $code);
        if ($raw === '') {
            return '';
        }

        // Deteksi STAI dari nama unit bila CODE01 tidak numerik murni
        if (stripos($raw, 'STAI') !== false) {
            return self::UNIT_STAI;
        }

        $digits = preg_replace('/\D/', '', $raw);

        return $digits === null ? '' : $digits;
    }

    public static function isStai(mixed $unitCode): bool
    {
        return self::normalizeUnitCode($unitCode) === self::UNIT_STAI;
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

        if (self::isStai($unitCode)) {
            return self::staiVa();
        }

        return self::rules($unitCode)['va'] ?? $fallback;
    }

    public static function isOpenPayment(mixed $unitCode): bool
    {
        $rules = self::rules($unitCode);
        if ($rules === null) {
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
        return self::staiVa();
    }
}

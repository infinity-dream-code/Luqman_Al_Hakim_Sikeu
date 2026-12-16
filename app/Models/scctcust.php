<?php

namespace App\Models;

use App\Support\UnitPayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class scctcust extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = 'scctcust';

    protected $primaryKey = 'CUSTID';

    public $timestamps = false;

    public $incrementing = false;

    protected $guarded = [];

    /** @var list<string>|null */
    private static ?array $columnCache = null;

    public static function showVAMTS($nis): string
    {
        return self::formatVA((string) config('app.nova', 751011), $nis);
    }

    public static function showVAMA($nis): string
    {
        return self::formatVA((string) config('app.nova', 751011), $nis);
    }

    /** VA khusus PSB STAI (751033). */
    public static function showVAPSB($nis): string
    {
        return self::formatVA(UnitPayment::psbPrefix(), $nis);
    }

    public static function showVASpp($nis, mixed $unitCode = null): string
    {
        return self::showVA($nis, $unitCode);
    }

    public static function showVASaku($nis, mixed $unitCode = null): string
    {
        return self::showVA($nis, $unitCode);
    }

    public static function showVA($nis, mixed $unitCode = null): string
    {
        $prefix = UnitPayment::vaPrefix($unitCode, (string) config('app.nova', 751011));

        return self::formatVA($prefix, $nis);
    }

    public static function formatVA(string $prefix, mixed $nis): string
    {
        $digits = preg_replace('/\D/', '', (string) $nis);
        if ($digits === '' || $digits === '-') {
            return '';
        }

        return $prefix . str_pad($digits, 10, '0', STR_PAD_LEFT);
    }

    public static function nextCustId(): int
    {
        $max = self::query()->max('CUSTID');

        return ((int) $max) + 1;
    }

    /** @return list<string> */
    public static function tableColumns(): array
    {
        if (self::$columnCache !== null) {
            return self::$columnCache;
        }

        try {
            self::$columnCache = Schema::connection('DATA_MYSQL')->getColumnListing('scctcust');
        } catch (Throwable $e) {
            self::$columnCache = [];
        }

        return self::$columnCache;
    }

    public static function hasTableColumn(string $column): bool
    {
        foreach (self::tableColumns() as $existing) {
            if (strcasecmp($existing, $column) === 0) {
                return true;
            }
        }

        return false;
    }

    /** Buang key payload yang kolomnya tidak ada di scctcust. */
    public static function filterExistingColumns(array $payload): array
    {
        $columns = self::tableColumns();
        if ($columns === []) {
            return $payload;
        }

        $map = [];
        foreach ($columns as $column) {
            $map[strtolower($column)] = $column;
        }

        $filtered = [];
        foreach ($payload as $key => $value) {
            $real = $map[strtolower((string) $key)] ?? null;
            if ($real !== null) {
                $filtered[$real] = $value;
            }
        }

        return $filtered;
    }

    /** Pastikan kolom NO_WA ada (schema Luqman kadang belum punya). */
    public static function ensureNoWaColumn(): void
    {
        if (self::hasTableColumn('NO_WA')) {
            return;
        }

        Schema::connection('DATA_MYSQL')->table('scctcust', function ($table) {
            $table->string('NO_WA', 50)->nullable();
        });

        self::$columnCache = null;
    }
}

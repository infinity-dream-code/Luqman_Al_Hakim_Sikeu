<?php

namespace App\Http\Controllers\Admin\Keuangan\TagihanSiswa;

use App\Http\Controllers\Controller;
use App\Models\mst_kelas;
use App\Models\mst_tagihan;
use App\Models\mst_thn_aka;
use App\Models\scctbill;
use App\Models\scctbill_detail;
use App\Models\scctcust;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CopyTagihanController extends Controller
{
    public string $title = "Keuangan";
    public string $mainTitle = "Tagihan Siswa";
    public string $dataTitle = "Copy Tagihan";

    private ?string $unitScope = null;

    private const MONTH_MAP = [
        'JANUARI' => '01',
        'FEBRUARI' => '02',
        'MARET' => '03',
        'APRIL' => '04',
        'MEI' => '05',
        'JUNI' => '06',
        'JULI' => '07',
        'AGUSTUS' => '08',
        'SEPTEMBER' => '09',
        'OKTOBER' => '10',
        'NOVEMBER' => '11',
        'DESEMBER' => '12',
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->unitScope = Auth::user()->unit ?? null;
            }
            return $next($request);
        });
    }

    public function index()
    {
        $data['title'] = $this->title;
        $data['mainTitle'] = $this->mainTitle;
        $data['dataTitle'] = $this->dataTitle;
        $data['thn_aka'] = mst_thn_aka::getMstThnAkaAttributes();
        $data['kelas'] = mst_kelas::query()
            ->when($this->unitScope, fn($q) => $q->where('unit', $this->unitScope))
            ->orderByRaw("CASE WHEN unit LIKE '%SD%' THEN 1 WHEN unit LIKE '%SMP%' THEN 2 WHEN unit LIKE '%SMA%' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE WHEN jenjang REGEXP '^[0-9]+$' THEN 0 ELSE 1 END, jenjang")
            ->orderByRaw("CASE WHEN kelas REGEXP '^[0-9]+$' THEN 0 ELSE 1 END, kelas")
            ->get();
        // Urutkan nama tagihan: Januari → Desember, lalu non-bulan
        $data['tagihan'] = mst_tagihan::select(['urut', 'tagihan'])
            ->orderByRaw("
                CASE
                    WHEN UPPER(tagihan) LIKE '%JANUARI%' THEN 1
                    WHEN UPPER(tagihan) LIKE '%FEBRUARI%' THEN 2
                    WHEN UPPER(tagihan) LIKE '%MARET%' THEN 3
                    WHEN UPPER(tagihan) LIKE '%APRIL%' THEN 4
                    WHEN UPPER(tagihan) LIKE '%MEI%' THEN 5
                    WHEN UPPER(tagihan) LIKE '%JUNI%' THEN 6
                    WHEN UPPER(tagihan) LIKE '%JULI%' THEN 7
                    WHEN UPPER(tagihan) LIKE '%AGUSTUS%' THEN 8
                    WHEN UPPER(tagihan) LIKE '%SEPTEMBER%' THEN 9
                    WHEN UPPER(tagihan) LIKE '%OKTOBER%' THEN 10
                    WHEN UPPER(tagihan) LIKE '%NOVEMBER%' THEN 11
                    WHEN UPPER(tagihan) LIKE '%DESEMBER%' THEN 12
                    ELSE 99
                END
            ")
            ->orderBy('tagihan')
            ->get();

        return view('admin.keuangan.tagihan_siswa.copy_tagihan.index', $data);
    }

    public function preview(Request $request)
    {
        $validator = $this->validateInput($request);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $tagihanLamaNm = $this->resolveTagihanName($request->tagihan_lama);
        $tagihanBaruNm = $this->resolveTagihanName($request->tagihan_baru);
        $newBillac = $this->resolveDestBillac($request, $tagihanBaruNm);

        $rows = $this->collectBillsWithSiswa($request, $tagihanLamaNm);

        $list = $rows->map(function ($r) {
            return [
                'nis' => $r->NOCUST,
                'nama' => $r->NMCUST,
                'kelas' => trim(($r->DESC02 ?? '') . ' ' . ($r->DESC03 ?? '')),
                'nama_tagihan' => $r->BILLNM,
                'billam' => (int) $r->BILLAM,
                'bta' => $r->BTA,
                'paidst' => (int) $r->PAIDST,
            ];
        })->values();

        return response()->json([
            'tagihan_lama' => $tagihanLamaNm,
            'tagihan_baru' => $tagihanBaruNm,
            'periode_baru' => $newBillac,
            'total_siswa' => $list->pluck('nis')->unique()->count(),
            'total_tagihan' => $list->count(),
            'total_nominal' => (int) $list->sum('billam'),
            'rows' => $list,
        ]);
    }

    public function copy(Request $request)
    {
        $validator = $this->validateInput($request);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $tagihanLamaNm = $this->resolveTagihanName($request->tagihan_lama);
        $tagihanBaruNm = $this->resolveTagihanName($request->tagihan_baru);
        $newBillac = $this->resolveDestBillac($request, $tagihanBaruNm);

        $bills = $this->collectBills($request, $tagihanLamaNm);
        if ($bills->isEmpty()) {
            return response()->json(['message' => 'Tidak ada tagihan yang cocok untuk disalin.'], 422);
        }

        $copied = 0;
        $skipped = 0;

        try {
            DB::beginTransaction();

            foreach ($bills as $oldBill) {
                // Tagihan baru non-bulanan: ikut periode (BILLAC) tagihan sumber
                $destBillac = $newBillac ?: (string) $oldBill->BILLAC;
                if (!preg_match('/^\d{6}$/', $destBillac)) {
                    $destBillac = now()->format('Ym');
                }
                $billYear = substr($destBillac, 0, 4);
                $billMonth = substr($destBillac, 4, 2);

                $exists = scctbill::where('CUSTID', $oldBill->CUSTID)
                    ->where('BILLNM', $tagihanBaruNm)
                    ->where('BILLAC', $destBillac)
                    ->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }

                $maxUrut = (int) scctbill::where('CUSTID', $oldBill->CUSTID)->max('FUrutan');
                $newUrut = $maxUrut + 1;

                // Prefix c = copy tagihan (contoh: 2026/c12-2)
                $newBillCd = "{$billYear}/c{$billMonth}-{$newUrut}";
                $suffix = 0;
                while (scctbill::where('CUSTID', $oldBill->CUSTID)
                    ->where('BILLCD', $newBillCd)
                    ->exists()) {
                    $suffix++;
                    $newBillCd = "{$billYear}/c{$billMonth}-{$newUrut}-{$suffix}";
                }

                $newBill = scctbill::create([
                    'CUSTID' => $oldBill->CUSTID,
                    'BILLCD' => $newBillCd,
                    'BILLAC' => $destBillac,
                    'BILLNM' => $tagihanBaruNm,
                    'BILLAM' => $oldBill->BILLAM,
                    // Simpan AA tagihan sumber agar jejak asal copy tercatat di tagihan baru
                    'FLPART' => $oldBill->AA,
                    'PAIDST' => 0,
                    'PAIDDT' => null,
                    'NOREFF' => null,
                    'FSTSBolehBayar' => 1,
                    'FUrutan' => $newUrut,
                    'FTGLTagihan' => now(),
                    'FIDBANK' => null,
                    'BTA' => $request->thn_aka,
                ]);

                $details = scctbill_detail::where('CUSTID', $oldBill->CUSTID)
                    ->where('BILLCD', $oldBill->BILLCD)
                    ->get();

                foreach ($details as $detail) {
                    scctbill_detail::create([
                        'KodePost' => $detail->KodePost,
                        'BILLAM' => $detail->BILLAM,
                        'CUSTID' => $newBill->CUSTID,
                        'tahun' => $billYear,
                        'periode' => $billMonth,
                        'BILLCD' => $newBill->BILLCD,
                    ]);
                }

                $copied++;
            }

            DB::commit();

            return response()->json([
                'message' => "Copy tagihan selesai. Berhasil disalin: {$copied}" . ($skipped > 0 ? ", dilewati (sudah ada): {$skipped}" : '') . '.',
                'copied' => $copied,
                'skipped' => $skipped,
                'periode_baru' => $newBillac,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal copy tagihan!',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    private function validateInput(Request $request)
    {
        return Validator::make($request->all(), [
            'thn_aka' => ['required', 'string'],
            'kelas' => ['required'],
            'tagihan_lama' => ['required'],
            'tagihan_baru' => ['required'],
            'jenis' => ['required', 'in:belum,sudah,semua'],
            'nis' => ['nullable', 'string'],
            'bta_filter' => ['nullable', 'string'],
            'bulan' => ['nullable', 'string'],
        ], [
            'required' => ':attribute wajib diisi.',
            'in' => 'Jenis tagihan tidak valid.',
        ], [
            'thn_aka' => 'Tahun Pelajaran',
            'kelas' => 'Kelas',
            'tagihan_lama' => 'Tagihan Lama',
            'tagihan_baru' => 'Tagihan Baru',
            'jenis' => 'Jenis Tagihan',
            'nis' => 'NIS',
            'bta_filter' => 'Filter BTA',
            'bulan' => 'Bulan Periode',
        ]);
    }

    private function resolveTagihanName($idOrName): ?string
    {
        if (blank($idOrName)) return null;
        $row = mst_tagihan::query()
            ->where('urut', $idOrName)
            ->orWhere('tagihan', $idOrName)
            ->first();
        return $row?->tagihan;
    }

    /** Ambil pola YYYY/YYYY dari Tahun Pelajaran (Asal) untuk filter BTA. */
    private function normalizeBta($value): ?string
    {
        if (blank($value) || strtolower((string) $value) === 'all') {
            return null;
        }
        if (preg_match('/\d{4}\/\d{4}/', (string) $value, $m)) {
            return $m[0];
        }
        return trim((string) $value);
    }

    private function computeBillac(string $thnAka, ?string $namaTagihan, ?string $bulanOverride = null): ?string
    {
        $bulanNum = null;

        // 1. Manual override dari form ("01".."12")
        if (!blank($bulanOverride)) {
            $b = str_pad((string) $bulanOverride, 2, '0', STR_PAD_LEFT);
            if (preg_match('/^(0[1-9]|1[0-2])$/', $b)) {
                $bulanNum = $b;
            }
        }

        // 2. Deteksi dari nama Tagihan Baru
        if (!$bulanNum && $namaTagihan) {
            $upper = strtoupper($namaTagihan);
            foreach (self::MONTH_MAP as $name => $num) {
                if (str_contains($upper, $name)) {
                    $bulanNum = $num;
                    break;
                }
            }
        }

        // 3. Fallback bulan: pakai bulan sistem sekarang
        if (!$bulanNum) {
            $bulanNum = now()->format('m');
        }

        // Parse YYYY/YYYY dari "2026/2027 - GENAP" dll
        if (!preg_match('/(\d{4})\s*\/\s*(\d{4})/', $thnAka, $yearParts)) {
            return now()->format('Y') . $bulanNum;
        }
        $firstYear = (int) $yearParts[1];
        $secondYear = (int) $yearParts[2];
        $useYear = ((int) $bulanNum >= 7) ? $firstYear : $secondYear;

        return $useYear . $bulanNum;
    }

    private function hasMonthInName(?string $namaTagihan): bool
    {
        if (blank($namaTagihan)) {
            return false;
        }
        $upper = strtoupper($namaTagihan);
        foreach (self::MONTH_MAP as $name => $num) {
            if (str_contains($upper, $name)) {
                return true;
            }
        }
        return false;
    }

    /**
     * BILLAC tujuan:
     * - tagihan bulanan / bulan dipilih manual → hitung dari Tahun Pelajaran tujuan
     * - tagihan non-bulanan → null (nanti ikut BILLAC sumber per siswa)
     */
    private function resolveDestBillac(Request $request, ?string $tagihanBaruNm): ?string
    {
        if (!blank($request->input('bulan')) || $this->hasMonthInName($tagihanBaruNm)) {
            return $this->computeBillac($request->thn_aka, $tagihanBaruNm, $request->input('bulan'));
        }

        return null;
    }

    private function collectBills(Request $request, ?string $tagihanLamaNm)
    {
        if (!$tagihanLamaNm) return collect([]);

        $custQuery = scctcust::query()
            ->where('CODE03', $request->kelas);

        if (!blank($request->nis)) {
            $nis = trim((string) $request->nis);
            $custQuery->where(function ($q) use ($nis) {
                $q->where('NOCUST', 'like', "%{$nis}%")
                    ->orWhere('NUM2ND', 'like', "%{$nis}%");
            });
        }
        if ($this->unitScope) {
            $custQuery->where('CODE02', $this->unitScope);
        }

        $custIds = $custQuery->pluck('CUSTID');
        if ($custIds->isEmpty()) return collect([]);

        $billQuery = scctbill::whereIn('CUSTID', $custIds)
            ->where('BILLNM', $tagihanLamaNm)
            ->where('FSTSBolehBayar', 1);

        $btaAsal = $this->normalizeBta($request->bta_filter);
        if ($btaAsal) {
            $billQuery->where('BTA', 'like', $btaAsal . '%');
        }

        if ($request->jenis === 'belum') {
            $billQuery->where('PAIDST', 0);
        } elseif ($request->jenis === 'sudah') {
            $billQuery->where('PAIDST', 1);
        }

        return $billQuery->get();
    }

    private function collectBillsWithSiswa(Request $request, ?string $tagihanLamaNm)
    {
        if (!$tagihanLamaNm) return collect([]);

        $query = scctbill::query()
            ->join('scctcust', 'scctcust.CUSTID', '=', 'scctbill.CUSTID')
            ->where('scctbill.BILLNM', $tagihanLamaNm)
            ->where('scctbill.FSTSBolehBayar', 1)
            ->where('scctcust.CODE03', $request->kelas);

        $btaAsal = $this->normalizeBta($request->bta_filter);
        if ($btaAsal) {
            $query->where('scctbill.BTA', 'like', $btaAsal . '%');
        }

        if (!blank($request->nis)) {
            $nis = trim((string) $request->nis);
            $query->where(function ($q) use ($nis) {
                $q->where('scctcust.NOCUST', 'like', "%{$nis}%")
                    ->orWhere('scctcust.NUM2ND', 'like', "%{$nis}%");
            });
        }
        if ($this->unitScope) {
            $query->where('scctcust.CODE02', $this->unitScope);
        }
        if ($request->jenis === 'belum') {
            $query->where('scctbill.PAIDST', 0);
        } elseif ($request->jenis === 'sudah') {
            $query->where('scctbill.PAIDST', 1);
        }

        return $query
            ->select([
                'scctbill.AA',
                'scctbill.CUSTID',
                'scctbill.BILLCD',
                'scctbill.BILLAC',
                'scctbill.BILLNM',
                'scctbill.BILLAM',
                'scctbill.BTA',
                'scctbill.PAIDST',
                'scctcust.NOCUST',
                'scctcust.NMCUST',
                'scctcust.NUM2ND',
                'scctcust.DESC02',
                'scctcust.DESC03',
            ])
            ->orderBy('scctcust.NMCUST')
            ->get();
    }
}

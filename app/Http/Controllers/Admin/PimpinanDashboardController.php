<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\mst_sekolah;
use App\Models\mst_tagihan;
use App\Models\scctbill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PimpinanDashboardController extends Controller
{
    public function index(): View
    {
        abort_unless($this->isPimpinan(), 403);

        return view('admin.dashboard_pimpinan', [
            'title' => 'Dashboard',
            'mainTitle' => 'Dashboard Keuangan',
            'userName' => Auth::user()->name ?? Auth::user()->users ?? 'Pimpinan',
        ]);
    }

    public function filters(): JsonResponse
    {
        abort_unless($this->isPimpinan(), 403);

        $bta = scctbill::query()
            ->whereNotNull('BTA')
            ->where('BTA', '!=', '')
            ->distinct()
            ->orderByDesc('BTA')
            ->limit(20)
            ->pluck('BTA')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values();

        $sekolah = mst_sekolah::query()
            ->select(['CODE01', 'DESC01'])
            ->orderBy('CODE01')
            ->get()
            ->map(fn ($row) => [
                'value' => trim((string) $row->CODE01),
                'label' => trim((string) ($row->DESC01 ?: $row->CODE01)),
            ])
            ->filter(fn ($row) => $row['value'] !== '')
            ->values();

        $tagihan = mst_tagihan::query()
            ->select(['tagihan'])
            ->whereNotNull('tagihan')
            ->where('tagihan', '!=', '')
            ->ordered()
            ->pluck('tagihan')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values();

        return response()->json([
            'success' => true,
            'bta' => $bta,
            'sekolah' => $sekolah,
            'tagihan' => $tagihan,
            'default_bta' => $this->pickCurrentBta($bta->all()),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($this->isPimpinan(), 403);

        $bta = trim((string) $request->query('bta', ''));
        if ($bta === '') {
            return response()->json([
                'success' => true,
                'summary' => $this->emptySummary(),
                'by_sekolah' => [],
                'message' => 'Pilih tahun ajaran',
            ]);
        }

        $sekolahCodes = collect((array) $request->query('sekolah', []))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values()
            ->all();

        $tagihanNames = collect((array) $request->query('tagihan', []))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values()
            ->all();

        $base = scctbill::query()
            ->from('scctbill')
            ->join('scctcust', 'scctcust.CUSTID', '=', 'scctbill.CUSTID')
            ->leftJoin('mst_sekolah', function ($join) {
                $join->on(DB::raw('TRIM(CAST(mst_sekolah.CODE01 AS CHAR))'), '=', DB::raw('TRIM(CAST(scctcust.CODE01 AS CHAR))'));
            })
            ->where('scctcust.STCUST', 1)
            ->where('scctbill.FSTSBolehBayar', 1)
            ->whereRaw('TRIM(CAST(scctbill.BTA AS CHAR)) = ?', [$bta])
            ->when($sekolahCodes !== [], function ($q) use ($sekolahCodes) {
                $q->where(function ($sub) use ($sekolahCodes) {
                    $sub->whereIn(DB::raw('TRIM(CAST(scctcust.CODE01 AS CHAR))'), $sekolahCodes)
                        ->orWhereIn(DB::raw('TRIM(CAST(scctcust.CODE02 AS CHAR))'), $sekolahCodes);
                });
            })
            ->when($tagihanNames !== [], function ($q) use ($tagihanNames) {
                $q->whereIn('scctbill.BILLNM', $tagihanNames);
            });

        $rows = (clone $base)
            ->select([
                DB::raw("COALESCE(NULLIF(TRIM(mst_sekolah.DESC01), ''), NULLIF(TRIM(scctcust.CODE02), ''), NULLIF(TRIM(CAST(scctcust.CODE01 AS CHAR)), ''), 'Lainnya') as sekolah"),
                DB::raw("COALESCE(NULLIF(TRIM(CAST(scctcust.CODE01 AS CHAR)), ''), '-') as kode_unit"),
                DB::raw('COUNT(DISTINCT scctcust.CUSTID) as total_siswa'),
                DB::raw('COALESCE(SUM(scctbill.BILLAM), 0) as total_tagihan'),
                DB::raw('COALESCE(SUM(CASE WHEN scctbill.PAIDST = 1 THEN scctbill.BILLAM ELSE 0 END), 0) as total_terbayar'),
                DB::raw('COALESCE(SUM(CASE WHEN scctbill.PAIDST = 0 THEN scctbill.BILLAM ELSE 0 END), 0) as total_piutang'),
                DB::raw('COUNT(DISTINCT CASE WHEN scctbill.PAIDST = 0 THEN scctcust.CUSTID END) as total_siswa_piutang'),
            ])
            ->groupBy([
                DB::raw("COALESCE(NULLIF(TRIM(mst_sekolah.DESC01), ''), NULLIF(TRIM(scctcust.CODE02), ''), NULLIF(TRIM(CAST(scctcust.CODE01 AS CHAR)), ''), 'Lainnya')"),
                DB::raw("COALESCE(NULLIF(TRIM(CAST(scctcust.CODE01 AS CHAR)), ''), '-')"),
            ])
            ->orderBy('sekolah')
            ->get()
            ->map(function ($row) {
                $tagihan = (float) $row->total_tagihan;
                $terbayar = (float) $row->total_terbayar;
                $piutang = (float) $row->total_piutang;
                $pct = $tagihan > 0 ? round(($terbayar / $tagihan) * 100, 1) : 0;

                return [
                    'sekolah' => (string) $row->sekolah,
                    'kode_unit' => (string) $row->kode_unit,
                    'total_siswa' => (int) $row->total_siswa,
                    'total_tagihan' => $tagihan,
                    'total_terbayar' => $terbayar,
                    'total_piutang' => $piutang,
                    'total_siswa_piutang' => (int) $row->total_siswa_piutang,
                    'pct_terbayar' => $pct,
                ];
            })
            ->values();

        $summary = [
            'total_siswa' => (int) $rows->sum('total_siswa'),
            'total_siswa_piutang' => (int) $rows->sum('total_siswa_piutang'),
            'total_tagihan' => (float) $rows->sum('total_tagihan'),
            'total_terbayar' => (float) $rows->sum('total_terbayar'),
            'total_piutang' => (float) $rows->sum('total_piutang'),
        ];

        $summary['pct_terbayar'] = $summary['total_tagihan'] > 0
            ? round(($summary['total_terbayar'] / $summary['total_tagihan']) * 100, 1)
            : 0;

        return response()->json([
            'success' => true,
            'as_of' => now()->timezone(config('app.timezone', 'Asia/Jakarta'))->isoFormat('dddd, D MMMM Y · HH:mm'),
            'summary' => $summary,
            'by_sekolah' => $rows,
        ]);
    }

    private function isPimpinan(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return strtolower(trim((string) ($user->kel ?? ''))) === 'pimpinan';
    }

    /** @param list<string> $list */
    private function pickCurrentBta(array $list): string
    {
        if ($list === []) {
            return '';
        }

        $now = now();
        $start = $now->month >= 7 ? $now->year : $now->year - 1;
        $target = $start . '/' . ($start + 1);
        $short = substr((string) $start, -2) . '/' . substr((string) ($start + 1), -2);

        foreach ($list as $item) {
            $v = trim((string) $item);
            if ($v === $target || str_replace(' ', '', $v) === $target) {
                return $v;
            }
        }
        foreach ($list as $item) {
            $v = trim((string) $item);
            if ($v === $short || str_contains($v, (string) $start)) {
                return $v;
            }
        }

        return (string) $list[0];
    }

    /** @return array<string, float|int> */
    private function emptySummary(): array
    {
        return [
            'total_siswa' => 0,
            'total_siswa_piutang' => 0,
            'total_tagihan' => 0,
            'total_terbayar' => 0,
            'total_piutang' => 0,
            'pct_terbayar' => 0,
        ];
    }
}

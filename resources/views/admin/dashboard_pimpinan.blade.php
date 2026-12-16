@extends('layouts.admin_new')
@section('title', 'Dashboard Keuangan')

@section('style')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    .pd-wrap {
        --pd-bg: #f3f5f7;
        --pd-card: #fff;
        --pd-border: #e6eaef;
        --pd-text: #111827;
        --pd-muted: #6b7280;
        --pd-accent: #1f4b7a;
        --pd-green: #047857;
        --pd-rose: #be123c;
        --pd-shadow: 0 1px 2px rgba(17, 24, 39, 0.05);
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        color: var(--pd-text);
    }
    .pd-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }
    .pd-top h1 {
        margin: 0;
        font-size: 1.45rem;
        font-weight: 750;
        letter-spacing: -0.02em;
    }
    .pd-top p {
        margin: 4px 0 0;
        color: var(--pd-muted);
        font-size: 0.9rem;
    }
    .pd-asof {
        font-size: 0.84rem;
        color: var(--pd-muted);
        white-space: nowrap;
    }
    .pd-filters {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        background: var(--pd-card);
        border: 1px solid var(--pd-border);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: var(--pd-shadow);
    }
    .pd-field label {
        display: block;
        margin-bottom: 6px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--pd-muted);
    }
    .pd-field select,
    .pd-select-btn {
        width: 100%;
        border: 1px solid var(--pd-border);
        background: #fff;
        color: var(--pd-text);
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 0.88rem;
        font-family: inherit;
    }
    .pd-field select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%236b7280' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        padding-right: 34px;
    }
    .pd-field-multi { position: relative; }
    .pd-select-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        cursor: pointer;
        text-align: left;
    }
    .pd-dropdown {
        display: none;
        position: absolute;
        z-index: 20;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        background: #fff;
        border: 1px solid var(--pd-border);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 12px 28px rgba(17, 24, 39, 0.12);
    }
    .pd-dropdown.open { display: block; }
    .pd-dropdown-inner { max-height: 240px; overflow: auto; padding: 8px; }
    .pd-option {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.86rem;
    }
    .pd-option:hover { background: #f3f4f6; }
    .pd-dropdown-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding: 8px 10px;
        border-top: 1px solid var(--pd-border);
    }
    .pd-btn {
        border: none;
        border-radius: 8px;
        padding: 7px 12px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        font-family: inherit;
    }
    .pd-btn-ghost {
        background: #fff;
        color: var(--pd-muted);
        border: 1px solid var(--pd-border);
    }
    .pd-btn-primary {
        background: var(--pd-accent);
        color: #fff;
    }
    .pd-summary {
        background: var(--pd-card);
        border: 1px solid var(--pd-border);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 16px;
        box-shadow: var(--pd-shadow);
    }
    .pd-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 16px;
    }
    .pd-kpi .k {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.72rem;
        color: var(--pd-muted);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .pd-kpi .k::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--pd-accent);
        flex-shrink: 0;
    }
    .pd-kpi.bayar .k::before { background: var(--pd-green); }
    .pd-kpi.sisa .k::before { background: var(--pd-rose); }
    .pd-kpi .v {
        margin-top: 8px;
        font-size: clamp(1.2rem, 2.2vw, 1.75rem);
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.15;
    }
    .pd-kpi.bayar .v { color: var(--pd-green); }
    .pd-kpi.sisa .v { color: var(--pd-rose); }
    .pd-kpi .s {
        margin-top: 6px;
        font-size: 0.84rem;
        color: var(--pd-muted);
    }
    .pd-progress {
        display: flex;
        height: 34px;
        border-radius: 999px;
        overflow: hidden;
        background: #ffe4e6;
    }
    .pd-progress-paid {
        background: linear-gradient(90deg, #065f46, #059669);
        display: flex;
        align-items: center;
        padding: 0 14px;
        font-size: 0.8rem;
        font-weight: 800;
        color: #fff;
        white-space: nowrap;
        min-width: 0;
        transition: width .35s ease;
    }
    .pd-progress-remain {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 0 14px;
        font-size: 0.8rem;
        font-weight: 800;
        color: #9f1239;
        white-space: nowrap;
    }
    .pd-panel {
        background: var(--pd-card);
        border: 1px solid var(--pd-border);
        border-radius: 12px;
        padding: 16px;
        box-shadow: var(--pd-shadow);
    }
    .pd-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }
    .pd-panel-head h2 {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
    }
    .pd-panel-note {
        font-size: 0.78rem;
        color: var(--pd-muted);
    }
    .pd-table-wrap { overflow-x: auto; }
    .pd-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }
    .pd-table th,
    .pd-table td {
        padding: 12px 10px;
        text-align: left;
        border-bottom: 1px solid var(--pd-border);
        vertical-align: middle;
    }
    .pd-table th {
        color: var(--pd-muted);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        background: #f8fafc;
    }
    .pd-table th:hover { color: var(--pd-text); }
    .pd-table th.num,
    .pd-table td.num { text-align: right; }
    .pd-table td.num {
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .pd-table td.piutang {
        color: var(--pd-rose);
        font-weight: 700;
    }
    .pd-mini-bar {
        margin-top: 6px;
        height: 6px;
        border-radius: 999px;
        background: #e5e7eb;
        overflow: hidden;
    }
    .pd-mini-bar > span {
        display: block;
        height: 100%;
        background: linear-gradient(90deg, #065f46, #059669);
        border-radius: 999px;
    }
    .pd-pct {
        font-size: 0.72rem;
        color: var(--pd-muted);
        margin-top: 4px;
    }
    .pd-table tfoot td {
        font-weight: 800;
        border-bottom: none;
        background: #f8fafc;
    }
    .pd-empty {
        text-align: center;
        color: var(--pd-muted);
        padding: 28px 12px !important;
    }
    @media (max-width: 900px) {
        .pd-filters,
        .pd-kpi-grid { grid-template-columns: 1fr; }
    }
</style>
@endsection

@section('content')
<div class="pd-wrap">
    <div class="pd-top">
        <div>
            <h1>Dashboard keuangan</h1>
            <p>Ringkasan tagihan & penerimaan — {{ $userName }}</p>
        </div>
        <div class="pd-asof" id="asOfLabel">Memuat...</div>
    </div>

    <div class="pd-filters">
        <div class="pd-field">
            <label for="filterBta">Tahun ajaran</label>
            <select id="filterBta"><option value="">Memuat...</option></select>
        </div>
        <div class="pd-field pd-field-multi">
            <label>Unit / sekolah</label>
            <button type="button" id="filterSekolahBtn" class="pd-select-btn">
                <span id="filterSekolahLabel">Semua unit</span>
                <i class="ri ri-arrow-down-s-line"></i>
            </button>
            <div class="pd-dropdown" id="filterSekolahDropdown">
                <div class="pd-dropdown-inner" id="filterSekolahList">
                    <div class="pd-empty" style="padding:12px">Memuat...</div>
                </div>
                <div class="pd-dropdown-actions">
                    <button type="button" class="pd-btn pd-btn-ghost" id="btnSekolahClear">Semua</button>
                    <button type="button" class="pd-btn pd-btn-primary" id="btnSekolahApply">Terapkan</button>
                </div>
            </div>
        </div>
        <div class="pd-field pd-field-multi">
            <label>Tagihan</label>
            <button type="button" id="filterTagihanBtn" class="pd-select-btn">
                <span id="filterTagihanLabel">Semua tagihan</span>
                <i class="ri ri-arrow-down-s-line"></i>
            </button>
            <div class="pd-dropdown" id="filterTagihanDropdown">
                <div class="pd-dropdown-inner" id="filterTagihanList">
                    <div class="pd-empty" style="padding:12px">Memuat...</div>
                </div>
                <div class="pd-dropdown-actions">
                    <button type="button" class="pd-btn pd-btn-ghost" id="btnTagihanClear">Semua</button>
                    <button type="button" class="pd-btn pd-btn-primary" id="btnTagihanApply">Terapkan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="pd-summary">
        <div class="pd-kpi-grid">
            <div class="pd-kpi">
                <div class="k">Total tagihan</div>
                <div class="v" id="kpiTagihan">-</div>
                <div class="s" id="kpiSiswa">untuk - siswa</div>
            </div>
            <div class="pd-kpi bayar">
                <div class="k">Total terbayar</div>
                <div class="v" id="kpiTerbayar">-</div>
                <div class="s" id="kpiPctBayar">- dari total tagihan</div>
            </div>
            <div class="pd-kpi sisa">
                <div class="k">Sisa tagihan</div>
                <div class="v" id="kpiSisa">-</div>
                <div class="s" id="kpiSiswaPiutang">- siswa belum lunas</div>
            </div>
        </div>
        <div class="pd-progress">
            <div class="pd-progress-paid" id="barPaid" style="width:0%">Terbayar 0%</div>
            <div class="pd-progress-remain" id="barRemain">Sisa 100%</div>
        </div>
    </div>

    <div class="pd-panel">
        <div class="pd-panel-head">
            <h2>Rincian per unit</h2>
            <div class="pd-panel-note">Klik judul kolom untuk mengurutkan</div>
        </div>
        <div class="pd-table-wrap">
            <table class="pd-table">
                <thead>
                    <tr>
                        <th data-sort="sekolah">Unit / sekolah</th>
                        <th data-sort="total_siswa" class="num">Siswa</th>
                        <th data-sort="total_tagihan" class="num">Total tagihan</th>
                        <th data-sort="total_terbayar" class="num">Terbayar</th>
                        <th data-sort="total_piutang" class="num">Piutang</th>
                        <th data-sort="total_siswa_piutang" class="num">Siswa berpiutang</th>
                    </tr>
                </thead>
                <tbody id="rincianBody">
                    <tr><td colspan="6" class="pd-empty">Memuat data...</td></tr>
                </tbody>
                <tfoot id="rincianFoot" style="display:none"></tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    const routes = {
        filters: @json(route('admin.pimpinan-dashboard.filters')),
        data: @json(route('admin.pimpinan-dashboard.data')),
    };

    let selectedSekolah = [];
    let selectedTagihan = [];
    let rowsCache = [];
    let sortKey = 'sekolah';
    let sortAsc = true;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
    function formatRupiah(val) {
        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(val) || 0);
    }
    function formatAngka(val) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(val) || 0);
    }
    function buildQuery(params) {
        const q = new URLSearchParams();
        Object.entries(params).forEach(([k, v]) => {
            if (Array.isArray(v)) {
                v.forEach((item) => {
                    if (item !== '' && item != null) q.append(k + '[]', item);
                });
            } else if (v !== '' && v != null) {
                q.set(k, v);
            }
        });
        return q.toString();
    }
    function toggleDropdown(btnId, ddId, forceState) {
        const btn = document.getElementById(btnId);
        const dd = document.getElementById(ddId);
        if (!btn || !dd) return;
        const open = forceState !== undefined ? forceState : !dd.classList.contains('open');
        document.querySelectorAll('.pd-dropdown.open').forEach((el) => {
            if (el !== dd) el.classList.remove('open');
        });
        dd.classList.toggle('open', open);
    }
    function updateSekolahLabel() {
        const label = document.getElementById('filterSekolahLabel');
        if (!selectedSekolah.length) label.textContent = 'Semua unit';
        else if (selectedSekolah.length === 1) {
            const opt = document.querySelector('#filterSekolahList input[value="' + CSS.escape(selectedSekolah[0]) + '"]');
            label.textContent = opt?.closest('label')?.querySelector('span')?.textContent || selectedSekolah[0];
        } else label.textContent = selectedSekolah.length + ' unit dipilih';
    }
    function updateTagihanLabel() {
        const label = document.getElementById('filterTagihanLabel');
        if (!selectedTagihan.length) label.textContent = 'Semua tagihan';
        else if (selectedTagihan.length === 1) label.textContent = selectedTagihan[0];
        else label.textContent = selectedTagihan.length + ' tagihan dipilih';
    }

    async function loadFilters() {
        const btaSel = document.getElementById('filterBta');
        btaSel.innerHTML = '<option value="">Memuat...</option>';
        const res = await fetch(routes.filters, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'Gagal memuat filter');

        btaSel.innerHTML = '';
        (json.bta || []).forEach((item) => {
            const opt = document.createElement('option');
            opt.value = item;
            opt.textContent = item;
            btaSel.appendChild(opt);
        });
        if (!btaSel.options.length) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Tidak ada tahun ajaran';
            btaSel.appendChild(opt);
        } else if (json.default_bta) {
            btaSel.value = json.default_bta;
        }

        const sekolahList = document.getElementById('filterSekolahList');
        const sekolah = json.sekolah || [];
        sekolahList.innerHTML = sekolah.length
            ? sekolah.map((i) => `<label class="pd-option"><input type="checkbox" value="${escapeHtml(i.value)}"><span>${escapeHtml(i.label)}</span></label>`).join('')
            : '<div class="pd-empty" style="padding:12px">Tidak ada unit</div>';

        const tagihanList = document.getElementById('filterTagihanList');
        const tagihan = json.tagihan || [];
        tagihanList.innerHTML = tagihan.length
            ? tagihan.map((t) => `<label class="pd-option"><input type="checkbox" value="${escapeHtml(t)}"><span>${escapeHtml(t)}</span></label>`).join('')
            : '<div class="pd-empty" style="padding:12px">Tidak ada tagihan</div>';
    }

    function renderSummary(summary) {
        const s = summary || {};
        const pct = Number(s.pct_terbayar || 0);
        document.getElementById('kpiTagihan').textContent = formatRupiah(s.total_tagihan);
        document.getElementById('kpiSiswa').textContent = 'untuk ' + formatAngka(s.total_siswa) + ' siswa';
        document.getElementById('kpiTerbayar').textContent = formatRupiah(s.total_terbayar);
        document.getElementById('kpiPctBayar').textContent = pct + '% dari total tagihan';
        document.getElementById('kpiSisa').textContent = formatRupiah(s.total_piutang);
        document.getElementById('kpiSiswaPiutang').textContent = formatAngka(s.total_siswa_piutang) + ' siswa belum lunas';

        const paid = Math.max(0, Math.min(100, pct));
        const remain = Math.max(0, 100 - paid);
        const barPaid = document.getElementById('barPaid');
        const barRemain = document.getElementById('barRemain');
        barPaid.style.width = paid + '%';
        barPaid.textContent = paid > 0 ? ('Terbayar ' + paid + '%') : '';
        barRemain.textContent = remain > 0 ? ('Sisa ' + remain + '%') : '';
    }

    function sortedRows() {
        const rows = rowsCache.slice();
        rows.sort((a, b) => {
            const av = a[sortKey];
            const bv = b[sortKey];
            if (typeof av === 'string' || typeof bv === 'string') {
                return sortAsc
                    ? String(av).localeCompare(String(bv), 'id')
                    : String(bv).localeCompare(String(av), 'id');
            }
            return sortAsc ? (av - bv) : (bv - av);
        });
        return rows;
    }

    function renderTable() {
        const body = document.getElementById('rincianBody');
        const foot = document.getElementById('rincianFoot');
        const rows = sortedRows();
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="6" class="pd-empty">Tidak ada data untuk filter ini</td></tr>';
            foot.style.display = 'none';
            return;
        }

        body.innerHTML = rows.map((r) => {
            const pct = Number(r.pct_terbayar || 0);
            return `<tr>
                <td>
                    <div>${escapeHtml(r.sekolah)}</div>
                    <div class="pd-mini-bar"><span style="width:${pct}%"></span></div>
                    <div class="pd-pct">${pct}% terbayar</div>
                </td>
                <td class="num">${formatAngka(r.total_siswa)}</td>
                <td class="num">${formatRupiah(r.total_tagihan)}</td>
                <td class="num">${formatRupiah(r.total_terbayar)}</td>
                <td class="num piutang">${formatRupiah(r.total_piutang)}</td>
                <td class="num">${formatAngka(r.total_siswa_piutang)}</td>
            </tr>`;
        }).join('');

        const sum = rows.reduce((acc, r) => {
            acc.siswa += Number(r.total_siswa || 0);
            acc.tagihan += Number(r.total_tagihan || 0);
            acc.terbayar += Number(r.total_terbayar || 0);
            acc.piutang += Number(r.total_piutang || 0);
            acc.siswaPiutang += Number(r.total_siswa_piutang || 0);
            return acc;
        }, { siswa: 0, tagihan: 0, terbayar: 0, piutang: 0, siswaPiutang: 0 });

        foot.style.display = '';
        foot.innerHTML = `<tr>
            <td>Total</td>
            <td class="num">${formatAngka(sum.siswa)}</td>
            <td class="num">${formatRupiah(sum.tagihan)}</td>
            <td class="num">${formatRupiah(sum.terbayar)}</td>
            <td class="num piutang">${formatRupiah(sum.piutang)}</td>
            <td class="num">${formatAngka(sum.siswaPiutang)}</td>
        </tr>`;
    }

    async function loadData() {
        const bta = document.getElementById('filterBta').value;
        document.getElementById('rincianBody').innerHTML = '<tr><td colspan="6" class="pd-empty">Memuat data...</td></tr>';
        document.getElementById('rincianFoot').style.display = 'none';

        const qs = buildQuery({
            bta,
            sekolah: selectedSekolah,
            tagihan: selectedTagihan,
        });
        const res = await fetch(routes.data + '?' + qs, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store',
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'Gagal memuat data');

        document.getElementById('asOfLabel').textContent = json.as_of || '-';
        rowsCache = json.by_sekolah || [];
        renderSummary(json.summary || {});
        renderTable();
    }

    document.getElementById('filterSekolahBtn').addEventListener('click', () => toggleDropdown('filterSekolahBtn', 'filterSekolahDropdown'));
    document.getElementById('filterTagihanBtn').addEventListener('click', () => toggleDropdown('filterTagihanBtn', 'filterTagihanDropdown'));
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.pd-field-multi')) {
            document.querySelectorAll('.pd-dropdown.open').forEach((el) => el.classList.remove('open'));
        }
    });

    document.getElementById('btnSekolahClear').addEventListener('click', () => {
        selectedSekolah = [];
        document.querySelectorAll('#filterSekolahList input').forEach((el) => { el.checked = false; });
        updateSekolahLabel();
    });
    document.getElementById('btnSekolahApply').addEventListener('click', () => {
        selectedSekolah = Array.from(document.querySelectorAll('#filterSekolahList input:checked')).map((el) => el.value);
        updateSekolahLabel();
        toggleDropdown('filterSekolahBtn', 'filterSekolahDropdown', false);
        loadData().catch((err) => errorAlert(err.message || 'Gagal memuat data'));
    });
    document.getElementById('btnTagihanClear').addEventListener('click', () => {
        selectedTagihan = [];
        document.querySelectorAll('#filterTagihanList input').forEach((el) => { el.checked = false; });
        updateTagihanLabel();
    });
    document.getElementById('btnTagihanApply').addEventListener('click', () => {
        selectedTagihan = Array.from(document.querySelectorAll('#filterTagihanList input:checked')).map((el) => el.value);
        updateTagihanLabel();
        toggleDropdown('filterTagihanBtn', 'filterTagihanDropdown', false);
        loadData().catch((err) => errorAlert(err.message || 'Gagal memuat data'));
    });
    document.getElementById('filterBta').addEventListener('change', () => {
        loadData().catch((err) => errorAlert(err.message || 'Gagal memuat data'));
    });
    document.querySelectorAll('.pd-table th[data-sort]').forEach((th) => {
        th.addEventListener('click', () => {
            const key = th.getAttribute('data-sort');
            if (sortKey === key) sortAsc = !sortAsc;
            else { sortKey = key; sortAsc = true; }
            renderTable();
        });
    });

    loadFilters()
        .then(() => loadData())
        .catch((err) => {
            document.getElementById('asOfLabel').textContent = '-';
            document.getElementById('rincianBody').innerHTML = `<tr><td colspan="6" class="pd-empty">${escapeHtml(err.message || 'Gagal memuat dashboard')}</td></tr>`;
            if (typeof errorAlert === 'function') errorAlert(err.message || 'Gagal memuat dashboard');
        });
})();
</script>
@endsection

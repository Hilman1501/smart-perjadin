<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\LokasiPejabat;
use App\Models\Pelaksana;
use App\Models\Ppk;
use App\Services\HotelInvoiceService;
use App\Services\LaporanGeneratorService;
use App\Services\SppdService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanGeneratorService $generator
    ) {}

    // ================= DASHBOARD =================
    public function dashboard(Request $request)
    {
        $allLaporan = Laporan::select([
            '_id', 'status', 'tempat_tujuan', 'nama', 'kategori', 'maksud_tujuan', 'isi_laporan',
        ])->orderBy('created_at', 'desc')->get();

        $total = $allLaporan->count();
        $totalFinal = $allLaporan->filter(fn ($l) => ($l->status ?? 'draft') === 'final')->count();
        $totalDraft = $total - $totalFinal;

        $wilayahUnik = $allLaporan
            ->pluck('tempat_tujuan')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique(fn ($v) => mb_strtolower($v, 'UTF-8'))
            ->count();

        $pelaksanaUnik = $allLaporan
            ->flatMap(fn ($l) => is_array($l->nama) ? $l->nama : [])
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique(fn ($v) => mb_strtolower($v, 'UTF-8'))
            ->count();

        // Hitung distribusi kategori kegiatan pertanian
        $kategoriCounts = [];
        foreach ($allLaporan as $item) {
            $kat = $item->kategori
                ?? $this->generator->detectKategori(($item->maksud_tujuan ?? '') . ' ' . ($item->isi_laporan ?? ''));
            $meta = $this->generator->getKategoriMetadata($kat);
            $label = $meta['label'];
            if (!isset($kategoriCounts[$label])) {
                $kategoriCounts[$label] = ['label' => $label, 'count' => 0, 'badge' => $meta['badge']];
            }
            $kategoriCounts[$label]['count']++;
        }
        usort($kategoriCounts, fn ($a, $b) => $b['count'] <=> $a['count']);

        $ppkList = Ppk::ensureAndAll();
        $ppkMap = $ppkList->keyBy(fn ($p) => (string) $p->_id);
        $defaultPpk = $ppkList->firstWhere('is_default', true) ?? $ppkList->first();

        $perPage = (int) $request->query('per_page', 5);
        if (!in_array($perPage, [5, 10, 25], true)) {
            $perPage = 5;
        }

        $recentLaporan = Laporan::select([
            '_id', 'nomor_spd', 'nama', 'tempat_tujuan', 'tanggal_mulai', 'tanggal_selesai',
            'maksud_tujuan', 'status', 'kategori', 'kategori_label', 'ppk_id', 'ppk_kode',
            'hotel_kode', 'created_at',
        ])->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('dashboard', [
            'stats' => [
                'total'          => $total,
                'final'          => $totalFinal,
                'draft'          => $totalDraft,
                'wilayah_unik'   => $wilayahUnik,
                'pelaksana_unik' => $pelaksanaUnik,
            ],
            'kategoriStats' => $kategoriCounts,
            'recentLaporan' => $recentLaporan,
            'perPage'       => $perPage,
            'ppkMap'        => $ppkMap,
            'defaultPpk'    => $defaultPpk,
        ]);
    }

    // ================= FORM (EXCEL WORKSPACE) =================
    public function index()
    {
        $laporanList = Laporan::select([
            '_id', 'nomor_spd', 'nama', 'tempat_tujuan', 'tanggal_mulai', 'tanggal_selesai',
            'maksud_tujuan', 'isi_laporan', 'status', 'kategori', 'kategori_label',
            'ppk_id', 'ppk_kode', 'hotel_kode', 'harga_kamar', 'dokumentasi', 'created_at',
        ])->orderBy('created_at', 'asc')->get();
        $ppkList = Ppk::ensureAndAll();
        $defaultPpk = $ppkList->firstWhere('is_default', true) ?? $ppkList->first();
        $pelaksanaList = Pelaksana::allOrdered();
        $lokasiList = LokasiPejabat::ensureAndAll();

        // Pastikan tiap item punya label kategori agar mudah dibaca di tabel
        foreach ($laporanList as $item) {
            if (empty($item->kategori_label)) {
                $kat = $this->generator->detectKategori(($item->maksud_tujuan ?? '') . ' ' . ($item->isi_laporan ?? ''));
                $meta = $this->generator->getKategoriMetadata($kat);
                $item->kategori = $kat;
                $item->kategori_label = $meta['label'];
            }
        }

        return view('form.form', [
            'laporanList'   => $laporanList,
            'ppkList'       => $ppkList,
            'defaultPpk'    => $defaultPpk,
            'pelaksanaList' => $pelaksanaList,
            'lokasiList'    => $lokasiList,
            'hotelCatalog'  => HotelInvoiceService::hotelCatalog(),
        ]);
    }

    // ================= DAFTAR LAPORAN PERJALANAN DINAS =================
    public function laporanIndex(Request $request)
    {
        $all = Laporan::select([
            '_id', 'nomor_spd', 'nama', 'tempat_tujuan', 'tanggal_mulai', 'tanggal_selesai',
            'maksud_tujuan', 'isi_laporan', 'status', 'kategori', 'kategori_label',
            'template_laporan', 'gaya_panjang', 'ppk_id', 'created_at',
        ])->orderBy('created_at', 'desc')->get();

        $totalCount = $all->count();
        $finalCount = $all->filter(fn ($item) => ($item->status ?? 'draft') === 'final')->count();
        $draftCount = $totalCount - $finalCount;

        $searchQuery = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', 'all'));
        if (!in_array($statusFilter, ['all', 'final', 'draft'], true)) {
            $statusFilter = 'all';
        }

        $filtered = $all;
        if ($statusFilter !== 'all') {
            $filtered = $filtered->filter(function ($item) use ($statusFilter) {
                $isFinal = ($item->status ?? 'draft') === 'final';
                return $statusFilter === 'final' ? $isFinal : !$isFinal;
            })->values();
        }

        if ($searchQuery !== '') {
            $qLower = mb_strtolower($searchQuery, 'UTF-8');
            $filtered = $filtered->filter(function ($item) use ($qLower) {
                $haystack = implode(' ', [
                    is_array($item->nama) ? implode(' ', $item->nama) : (string) $item->nama,
                    (string) ($item->tempat_tujuan ?? ''),
                    (string) ($item->maksud_tujuan ?? ''),
                    (string) ($item->nomor_spd ?? ''),
                    (string) ($item->kategori_label ?? ''),
                ]);
                return str_contains(mb_strtolower($haystack, 'UTF-8'), $qLower);
            })->values();
        }

        $rows = $filtered->map(function ($item) {
            $tglMulai = $this->generator->parseTanggal($item->tanggal_mulai ?? null);
            $tglSelesai = $this->generator->parseTanggal($item->tanggal_selesai ?? null);

            if ($tglMulai && !$tglSelesai) {
                $tglSelesai = $tglMulai->copy();
            } elseif (!$tglMulai && $tglSelesai) {
                $tglMulai = $tglSelesai->copy();
            }
            if ($tglMulai && $tglSelesai && $tglSelesai->lt($tglMulai)) {
                [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
            }

            $durasiHari = ($tglMulai && $tglSelesai)
                ? max(1, (int) $tglMulai->diffInDays($tglSelesai) + 1)
                : 1;

            $katLabel = trim((string) ($item->kategori_label ?? ''));
            if ($katLabel === '') {
                $kat = $this->generator->detectKategori(($item->maksud_tujuan ?? '') . ' ' . ($item->isi_laporan ?? ''));
                $katLabel = $this->generator->getKategoriMetadata($kat)['label'] ?? 'Umum Pertanian';
            }

            return [
                'laporan'           => $item,
                'tanggal_mulai_fmt' => $tglMulai ? $this->generator->formatTanggalId($tglMulai) : (trim((string) ($item->tanggal_mulai ?? '')) ?: '-'),
                'tanggal_selesai_fmt' => $tglSelesai ? $this->generator->formatTanggalId($tglSelesai) : (trim((string) ($item->tanggal_selesai ?? '')) ?: '-'),
                'durasi_hari'       => $durasiHari,
                'kategori_label'    => $katLabel,
                'template_kode'     => trim((string) ($item->template_laporan ?? '')) ?: 'klasik_resmi',
            ];
        });

        return view('laporan.index', [
            'laporanRows'  => $rows,
            'templates'    => LaporanGeneratorService::reportTemplates(),
            'searchQuery'  => $searchQuery,
            'statusFilter' => $statusFilter,
            'stats'        => [
                'total' => $totalCount,
                'final' => $finalCount,
                'draft' => $draftCount,
            ],
        ]);
    }

    // ================= ARSIP / TABLE REDIRECT =================
    public function table()
    {
        return redirect()->route('form');
    }

    // ================= SIMPAN DATA (submit form penuh - fallback) =================
    public function store(Request $request)
    {
        $data = $request->except('_token');

        $data['nama'] = LaporanGeneratorService::splitNamaPeserta($request->input('nama', []));

        if ($request->hasFile('dokumentasi')) {
            $files = [];
            foreach ($request->file('dokumentasi') as $file) {
                if (!$file->isValid()) {
                    continue;
                }
                $namaFile = $this->storeDocumentationFile($file);
                $files[] = $namaFile;
            }
            $data['dokumentasi'] = $files;
        }

        $ppk = null;
        if (!empty($data['ppk_id'])) {
            $ppk = Ppk::find($data['ppk_id']);
        }
        if (!$ppk) {
            $ppk = Ppk::getDefault();
        }
        $data['ppk_id'] = (string) $ppk->_id;
        $data['ppk_kode'] = $ppk->kode ?? '';
        $data['nomor_spd'] = SppdService::normalizeSingleGroupSpd((string) ($data['nomor_spd'] ?? ''));
        if ($data['nomor_spd'] === '') {
            $tglMulaiSpd = $this->generator->parseTanggal($data['tanggal_mulai'] ?? null);
            $data['nomor_spd'] = SppdService::generateAutoNomorSpd(null, $tglMulaiSpd, count($data['nama'] ?? []));
        }
        $data['hotel_kode'] = HotelInvoiceService::resolveHotelKode(
            $request->input('hotel_kode'),
            $data['tempat_tujuan'] ?? ''
        );
        $data['harga_kamar'] = HotelInvoiceService::formatInputRate($request->input('harga_kamar', ''));

        $generated = $this->generator->generate($data);
        $data['status'] = 'final';
        $data['kategori'] = $generated['meta']['kategori'];
        $data['kategori_label'] = $generated['meta']['kategori_label'];
        $data['template_laporan'] = $generated['meta']['template_laporan'] ?? 'klasik_resmi';
        $data['generated_report'] = $generated;

        $laporan = Laporan::create($data);

        $data['_id'] = (string) $laporan->_id;
        session(['laporan' => $data]);

        return redirect()->route('laporan.kertas', ['id' => $data['_id']]);
    }

    // ================= AUTOSAVE & AUTO-GENERATE =================
    public function autosave(Request $request)
    {
        $id = $request->input('id');

        $namaInput = LaporanGeneratorService::splitNamaPeserta($request->input('nama', []));

        $status = $request->input('status', 'draft');
        $maksudTujuan = trim((string) $request->input('maksud_tujuan', ''));
        $isiLaporan = trim((string) $request->input('isi_laporan', ''));

        $kat = $this->generator->detectKategori($maksudTujuan . ' ' . $isiLaporan);
        $katMeta = $this->generator->getKategoriMetadata($kat);

        $ppkIdInput = trim((string) $request->input('ppk_id', ''));
        $ppk = $ppkIdInput !== '' ? Ppk::find($ppkIdInput) : null;
        if (!$ppk) {
            $ppk = Ppk::getDefault();
        }

        $fields = [
            'nomor_spd'       => SppdService::normalizeSingleGroupSpd((string) $request->input('nomor_spd', '')),
            'nama'            => $namaInput,
            'tempat_tujuan'   => trim((string) $request->input('tempat_tujuan', '')),
            'tanggal_mulai'   => trim((string) $request->input('tanggal_mulai', '')),
            'tanggal_selesai' => trim((string) $request->input('tanggal_selesai', '')),
            'maksud_tujuan'   => $maksudTujuan,
            'isi_laporan'     => $isiLaporan,
            'status'          => $status,
            'kategori'        => $kat,
            'kategori_label'  => $katMeta['label'],
            'ppk_id'          => (string) $ppk->_id,
            'ppk_kode'        => $ppk->kode ?? '',
        ];

        if ($request->has('nomor_surat')) {
            $fields['nomor_surat'] = trim((string) $request->input('nomor_surat', ''));
        }
        if ($request->has('unit_kerja')) {
            $fields['unit_kerja'] = trim((string) $request->input('unit_kerja', ''));
        }

        // Saat status final (tombol Generate), isi otomatis Nomor SPD jika kosong lalu jalankan Smart Report Engine
        if ($status === 'final') {
            if ($fields['nomor_spd'] === '') {
                $tglMulaiSpd = $this->generator->parseTanggal($fields['tanggal_mulai'] ?? null);
                $fields['nomor_spd'] = SppdService::generateAutoNomorSpd($id ?: null, $tglMulaiSpd, count($namaInput));
            }
            if ($id) {
                $fields['_id'] = $id;
            }
            $generated = $this->generator->generate($fields);
            unset($fields['_id']);
            $fields['generated_report'] = $generated;
            $fields['kategori'] = $generated['meta']['kategori'];
            $fields['kategori_label'] = $generated['meta']['kategori_label'];
            $fields['template_laporan'] = $generated['meta']['template_laporan'] ?? 'klasik_resmi';
        }

        $laporan = $this->findLaporanSafely($id);

        $rawHotel = trim((string) $request->input('hotel_kode', ''));
        $hotelKode = ($rawHotel !== '' && $rawHotel !== 'auto')
            ? $rawHotel
            : ($status === 'final'
                ? HotelInvoiceService::resolveHotelKode($laporan->hotel_kode ?? '', $request->input('tempat_tujuan', ''), (string) ($id ?? ''))
                : ($laporan->hotel_kode ?? ''));

        $hargaKamarFmt = $request->has('harga_kamar')
            ? HotelInvoiceService::formatInputRate($request->input('harga_kamar', ''))
            : ($laporan->harga_kamar ?? '');

        $fields['hotel_kode'] = $hotelKode;
        $fields['harga_kamar'] = $hargaKamarFmt;

        // Reset override tarif pada invoice_data apabila harga kamar di tabel diubah
        if ($laporan && is_array($laporan->invoice_data)) {
            $invData = $laporan->invoice_data;
            if ($hargaKamarFmt !== ($laporan->harga_kamar ?? '') && !empty($invData['folios'])) {
                foreach ($invData['folios'] as &$f) {
                    unset($f['rate_overridden']);
                    if (!empty($f['guest_rows']) && is_array($f['guest_rows'])) {
                        foreach ($f['guest_rows'] as &$gr) {
                            unset($gr['rate_overridden']);
                        }
                        unset($gr);
                    }
                }
                unset($f);
                $fields['invoice_data'] = $invData;
            }
        }

        if ($laporan) {
            $laporan->fill($fields);
            $laporan->save();
        } else {
            $laporan = Laporan::create($fields);
        }

        $docId = (string) $laporan->_id;

        return response()->json([
            'ok'              => true,
            'id'              => $docId,
            'status'          => $laporan->status,
            'kategori'        => $laporan->kategori,
            'kategori_label'  => $laporan->kategori_label,
            'ppk_id'          => $laporan->ppk_id,
            'nomor_spd'       => $laporan->nomor_spd,
            'hotel_kode'      => $laporan->hotel_kode,
            'harga_kamar'     => $laporan->harga_kamar,
            'kertas_url'      => route('laporan.kertas', ['id' => $docId]),
            'print_url'       => route('laporan.kertas', ['id' => $docId, 'print' => 1]),
            'pdf_url'         => route('laporan.kertas.pdf', ['id' => $docId]),
            'sppd_url'        => route('sppd.show', ['id' => $docId]),
            'sppd_pdf_url'    => route('sppd.pdf', ['id' => $docId]),
            'invoice_url'     => route('invoice.show', ['id' => $docId]),
            'invoice_pdf_url' => route('invoice.pdf', ['id' => $docId]),
        ]);
    }

    // ================= BATCH GENERATE SEMUA BARIS DRAFT =================
    public function batchGenerate(Request $request)
    {
        $ids = $request->input('ids', []);
        $query = Laporan::query();

        if (is_array($ids) && count($ids) > 0) {
            $query->whereIn('_id', $ids);
        } else {
            $query->where('status', '!=', 'final');
        }

        $items = $query->get();
        $processed = [];

        foreach ($items as $item) {
            $nama = is_array($item->nama) ? array_filter($item->nama) : [];
            $tujuan = trim((string) ($item->tempat_tujuan ?? ''));

            if (empty($nama) || $tujuan === '') {
                continue;
            }

            if (trim((string) ($item->nomor_spd ?? '')) === '') {
                $tglMulaiSpd = $this->generator->parseTanggal($item->tanggal_mulai ?? null);
                $item->nomor_spd = SppdService::generateAutoNomorSpd((string) $item->_id, $tglMulaiSpd, count($nama));
            }

            $generated = $this->generator->generate($item->toArray(), false);
            $item->status = 'final';
            $item->kategori = $generated['meta']['kategori'];
            $item->kategori_label = $generated['meta']['kategori_label'];
            $item->template_laporan = $generated['meta']['template_laporan'] ?? 'klasik_resmi';
            $item->generated_report = $generated;
            $item->save();

            $processed[] = (string) $item->_id;
        }

        return response()->json([
            'ok'        => true,
            'count'     => count($processed),
            'processed' => $processed,
        ]);
    }

    // ================= AUTOSAVE DOKUMENTASI (DISK PUBLIC) =================
    public function autosaveFile(Request $request)
    {
        $request->validate([
            'dokumentasi'   => 'nullable|array',
            'dokumentasi.*' => 'file|mimes:jpg,jpeg,png,webp,gif|max:6144',
        ]);

        $id = $request->input('id');
        $laporan = $this->findLaporanSafely($id);

        if (!$laporan) {
            $laporan = Laporan::create(['status' => 'draft']);
        }

        $uploaded = [];
        if ($request->hasFile('dokumentasi')) {
            $existing = is_array($laporan->dokumentasi) ? $laporan->dokumentasi : [];

            foreach ($request->file('dokumentasi') as $file) {
                if (!$file->isValid()) {
                    continue;
                }
                $namaFile = $this->storeDocumentationFile($file);
                $existing[] = $namaFile;
                $uploaded[] = [
                    'name' => $namaFile,
                    'url'  => asset('storage/dokumentasi/' . $namaFile),
                ];
            }

            $laporan->dokumentasi = $existing;
            $laporan->save();
        }

        return response()->json([
            'ok'       => true,
            'id'       => (string) $laporan->_id,
            'uploaded' => $uploaded,
            'files'    => $laporan->dokumentasi ?? [],
        ]);
    }

    // ================= HAPUS 1 FOTO DOKUMENTASI =================
    public function deleteFile(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return response()->json(['ok' => false, 'message' => 'Laporan tidak ditemukan'], 404);
        }

        $fileName = (string) $request->input('file', '');
        $existing = is_array($laporan->dokumentasi) ? $laporan->dokumentasi : [];
        $updated = array_values(array_filter($existing, fn ($f) => $f !== $fileName));

        $laporan->dokumentasi = $updated;
        $laporan->save();

        if ($fileName !== '' && Storage::disk('public')->exists('dokumentasi/' . $fileName)) {
            Storage::disk('public')->delete('dokumentasi/' . $fileName);
        }

        return response()->json(['ok' => true, 'files' => $updated]);
    }

    // ================= BUKA KUNCI (KEMBALIKAN KE DRAFT) =================
    public function unlock($id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return response()->json(['ok' => false, 'message' => 'Laporan tidak ditemukan'], 404);
        }

        $laporan->status = 'draft';
        $laporan->save();

        return response()->json(['ok' => true, 'id' => (string) $laporan->_id]);
    }

    // ================= HAPUS LAPORAN =================
    public function destroy($id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return response()->json(['ok' => false, 'message' => 'Laporan tidak ditemukan'], 404);
        }

        foreach (($laporan->dokumentasi ?? []) as $fileName) {
            if ($fileName && Storage::disk('public')->exists('dokumentasi/' . $fileName)) {
                Storage::disk('public')->delete('dokumentasi/' . $fileName);
            }
        }

        $laporan->delete();

        return response()->json(['ok' => true]);
    }

    // ================= HAPUS SEMUA LAPORAN =================
    public function destroyAll(Request $request)
    {
        $all = Laporan::select(['_id', 'dokumentasi'])->get();
        $deletedCount = $all->count();

        foreach ($all as $item) {
            foreach (($item->dokumentasi ?? []) as $fileName) {
                if ($fileName && Storage::disk('public')->exists('dokumentasi/' . $fileName)) {
                    Storage::disk('public')->delete('dokumentasi/' . $fileName);
                }
            }
        }

        Laporan::query()->delete();

        $msg = $deletedCount > 0
            ? "{$deletedCount} data laporan berhasil dihapus."
            : 'Tidak ada data untuk dihapus.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'deleted' => $deletedCount,
                'message' => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    // ================= HALAMAN KERTAS (PRATINJAU & CETAK) =================
    public function kertas($id = null)
    {
        $resolved = $this->resolveLaporanWithReport($id);

        if (!$resolved) {
            return redirect()->route('form')
                ->with('error', 'Data laporan tidak ditemukan.');
        }

        return view('laporan.kertas', [
            'data'            => $resolved['data'],
            'report'          => $resolved['report'],
            'dokumentasi'     => $this->resolveDokumentasiUrls($resolved['data']['dokumentasi'] ?? []),
            'reportTemplates' => LaporanGeneratorService::reportTemplates(),
            'narrativeDepths' => LaporanGeneratorService::narrativeDepths(),
        ]);
    }

    // ================= GANTI VARIASI TEMPLATE LAPORAN =================
    public function updateTemplate(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data laporan tidak ditemukan.'], 404);
            }
            return redirect()->route('form')->with('error', 'Data laporan tidak ditemukan.');
        }

        $templates = LaporanGeneratorService::reportTemplates();
        $tpl = trim((string) $request->input('template_laporan', 'klasik_resmi'));
        if (!isset($templates[$tpl])) {
            $tpl = 'klasik_resmi';
        }

        $report = is_array($laporan->generated_report)
            ? $laporan->generated_report
            : $this->generator->generate($laporan->toArray(), false);

        $report['meta']['template_laporan'] = $tpl;
        $laporan->template_laporan = $tpl;
        $laporan->generated_report = $report;
        $laporan->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'               => true,
                'template_laporan' => $tpl,
                'template_nama'    => $templates[$tpl]['nama'],
            ]);
        }

        return redirect()
            ->route('laporan.kertas', ['id' => (string) $laporan->_id])
            ->with('success', 'Template laporan diubah ke "' . $templates[$tpl]['nama'] . '".');
    }

    // ================= REGENERATE NARASI OTOMATIS =================
    public function regenerate(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('form')->with('error', 'Data laporan tidak ditemukan.');
        }

        $depths = LaporanGeneratorService::narrativeDepths();
        $depthKode = trim((string) $request->input('gaya_panjang', $laporan->gaya_panjang ?? 'standar'));
        if (!isset($depths[$depthKode])) {
            $depthKode = 'standar';
        }

        $laporan->gaya_panjang = $depthKode;
        $payload = $laporan->toArray();
        $payload['gaya_panjang'] = $depthKode;

        $generated = $this->generator->generate($payload);
        $laporan->generated_report = $generated;
        $laporan->kategori = $generated['meta']['kategori'];
        $laporan->kategori_label = $generated['meta']['kategori_label'];
        $laporan->template_laporan = $generated['meta']['template_laporan'] ?? ($laporan->template_laporan ?? 'klasik_resmi');
        $laporan->status = 'final';
        $laporan->save();

        return redirect()
            ->route('laporan.kertas', ['id' => (string) $laporan->_id])
            ->with('success', 'Narasi laporan berhasil disusun ulang dengan gaya "' . $depths[$depthKode]['nama'] . '".');
    }

    // ================= SIMPAN SUNTINGAN NARASI DARI HALAMAN KERTAS =================
    public function updateNarasi(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return response()->json(['ok' => false, 'message' => 'Laporan tidak ditemukan.'], 404);
        }

        $report = is_array($laporan->generated_report)
            ? $laporan->generated_report
            : $this->generator->generate($laporan->toArray());

        $splitLines = fn ($text) => array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text)),
            fn ($v) => $v !== ''
        ));

        if ($request->filled('kode_dokumen')) {
            $report['meta']['kode_dokumen'] = trim((string) $request->input('kode_dokumen'));
            $laporan->nomor_surat = $report['meta']['kode_dokumen'];
        }
        if ($request->filled('unit_kerja')) {
            $report['meta']['unit_kerja'] = trim((string) $request->input('unit_kerja'));
            $laporan->unit_kerja = $report['meta']['unit_kerja'];
        }
        if ($request->has('bab1_pendahuluan')) {
            $report['bab1_pendahuluan'] = $splitLines($request->input('bab1_pendahuluan'));
        }
        if ($request->has('bab2_uraian')) {
            $report['bab2_maksud_tujuan']['uraian'] = trim((string) $request->input('bab2_uraian'));
        }
        if ($request->has('bab2_poin')) {
            $report['bab2_maksud_tujuan']['poin'] = $splitLines($request->input('bab2_poin'));
        }
        if ($request->has('bab3_ringkasan')) {
            $report['bab3_pelaksanaan']['ringkasan'] = trim((string) $request->input('bab3_ringkasan'));
        }
        if ($request->has('bab4_uraian')) {
            $report['bab4_hasil_kegiatan']['uraian'] = $splitLines($request->input('bab4_uraian'));
        }
        if ($request->has('bab4_capaian')) {
            $report['bab4_hasil_kegiatan']['poin_capaian'] = $splitLines($request->input('bab4_capaian'));
        }
        if ($request->has('bab5_narasi')) {
            $narasiLines = $splitLines($request->input('bab5_narasi'));
            $report['bab5_evaluasi']['narasi'] = count($narasiLines) > 1 ? implode("\n\n", $narasiLines) : ($narasiLines[0] ?? '');
        }
        if ($request->has('bab5_kendala')) {
            $report['bab5_evaluasi']['kendala'] = $splitLines($request->input('bab5_kendala'));
        }
        if ($request->has('bab5_upaya')) {
            $report['bab5_evaluasi']['upaya_penanganan'] = $splitLines($request->input('bab5_upaya'));
        }
        if ($request->has('bab6_kesimpulan')) {
            $kesLines = $splitLines($request->input('bab6_kesimpulan'));
            $report['bab6_kesimpulan_saran']['kesimpulan'] = count($kesLines) > 1 ? implode("\n\n", $kesLines) : ($kesLines[0] ?? '');
        }
        if ($request->has('bab6_rekomendasi')) {
            $report['bab6_kesimpulan_saran']['rekomendasi'] = $splitLines($request->input('bab6_rekomendasi'));
        }
        if ($request->has('penutup')) {
            $penutupLines = $splitLines($request->input('penutup'));
            $report['penutup'] = count($penutupLines) > 1 ? implode("\n\n", $penutupLines) : ($penutupLines[0] ?? '');
        }

        $laporan->generated_report = $report;
        $laporan->save();

        return redirect()
            ->route('laporan.kertas', ['id' => (string) $laporan->_id])
            ->with('success', 'Perubahan narasi laporan berhasil disimpan.');
    }

    // ================= EXPORT PDF RESMI A4 =================
    public function pdf($id = null)
    {
        $resolved = $this->resolveLaporanWithReport($id);

        if (!$resolved) {
            return redirect()->route('form')
                ->with('error', 'Data laporan belum tersedia.');
        }

        $data = $resolved['data'];
        $report = $resolved['report'];

        // Encode logo resmi Direktorat Jenderal Lahan dan Irigasi Pertanian & foto dokumentasi ke base64
        $logoPath = file_exists(public_path('images/logo-dlip.jpg'))
            ? public_path('images/logo-dlip.jpg')
            : public_path('images/logo-kementan.svg');
        $logoMime = str_ends_with($logoPath, '.svg') ? 'image/svg+xml' : 'image/jpeg';
        $logoDataUri = $this->fileToDataUri($logoPath, $logoMime);
        $dokumentasiPdf = $this->resolveDokumentasiDataUris($data['dokumentasi'] ?? []);

        $slugJudul = Str::slug(($report['meta']['judul_kegiatan'] ?? 'kegiatan') . '-' . ($report['meta']['tempat_tujuan'] ?? 'dinas'));
        $fileName = 'Laporan-Perjalanan-Dinas-' . ($slugJudul ?: 'Kementan') . '.pdf';

        $pdf = Pdf::loadView('laporan.pdf', [
            'data'           => $data,
            'report'         => $report,
            'logoDataUri'    => $logoDataUri,
            'dokumentasiPdf' => $dokumentasiPdf,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'defaultFont'          => 'Times-Roman',
        ]);

        return $pdf->download($fileName);
    }

    // ================= HELPERS =================

    private function storeDocumentationFile($file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'foto';
        $namaFile = time() . '_' . Str::random(4) . '_' . Str::limit($base, 40, '') . '.' . $ext;
        $file->storeAs('dokumentasi', $namaFile, 'public');
        return $namaFile;
    }

    private function resolveLaporanWithReport($id): ?array
    {
        $laporan = null;
        $data = null;

        if ($id) {
            $laporan = $this->findLaporanSafely($id);
            if ($laporan) {
                $data = $laporan->toArray();
                $data['_id'] = (string) $laporan->_id;
            }
        }

        if (!$data) {
            $data = session('laporan');
        }

        if (!$data) {
            return null;
        }

        // Jika belum pernah digenerate (mis. data lama sebelum upgrade), generate otomatis & simpan
        $report = $data['generated_report'] ?? null;
        if (!is_array($report) || empty($report['meta']) || empty($report['bab1_pendahuluan'])) {
            if ($laporan && trim((string) ($laporan->nomor_spd ?? '')) === '') {
                $tglMulaiSpd = $this->generator->parseTanggal($laporan->tanggal_mulai ?? null);
                $namaArr = is_array($laporan->nama) ? array_filter($laporan->nama) : [];
                $laporan->nomor_spd = SppdService::generateAutoNomorSpd((string) $laporan->_id, $tglMulaiSpd, count($namaArr));
                $data['nomor_spd'] = $laporan->nomor_spd;
            }
            $report = $this->generator->generate($data);
            if ($laporan) {
                $laporan->generated_report = $report;
                $laporan->kategori = $report['meta']['kategori'];
                $laporan->kategori_label = $report['meta']['kategori_label'];
                $laporan->template_laporan = $report['meta']['template_laporan'] ?? 'klasik_resmi';
                $laporan->save();
            }
        } elseif ($laporan && trim((string) ($laporan->nomor_spd ?? '')) === '') {
            $tglMulaiSpd = $this->generator->parseTanggal($laporan->tanggal_mulai ?? null);
            $namaArr = is_array($laporan->nama) ? array_filter($laporan->nama) : [];
            $autoSpd = SppdService::generateAutoNomorSpd((string) $laporan->_id, $tglMulaiSpd, count($namaArr));
            $laporan->nomor_spd = $autoSpd;
            $data['nomor_spd'] = $autoSpd;
            if (empty($laporan->nomor_surat) && str_starts_with((string) ($report['meta']['kode_dokumen'] ?? ''), 'LPD/')) {
                $firstSpd = trim(explode(',', $autoSpd)[0]);
                $report['meta']['kode_dokumen'] = $firstSpd;
                $laporan->generated_report = $report;
            }
            $laporan->save();
        }

        return [
            'data'   => $data,
            'report' => $report,
        ];
    }

    private function resolveDokumentasiUrls(array $files): array
    {
        $result = [];
        foreach ($files as $file) {
            if (!$file) {
                continue;
            }
            $publicPath = storage_path('app/public/dokumentasi/' . $file);
            $legacyPath = storage_path('app/private/public/dokumentasi/' . $file);

            // Auto-migrasi jika masih ada file lama yang belum tersalin ke disk public
            if (!file_exists($publicPath) && file_exists($legacyPath)) {
                @mkdir(dirname($publicPath), 0755, true);
                @copy($legacyPath, $publicPath);
            }

            if (file_exists($publicPath)) {
                $result[] = [
                    'name' => $file,
                    'url'  => asset('storage/dokumentasi/' . rawurlencode($file)),
                ];
            }
        }
        return $result;
    }

    private function resolveDokumentasiDataUris(array $files): array
    {
        $result = [];
        foreach ($files as $file) {
            if (!$file) {
                continue;
            }
            $publicPath = storage_path('app/public/dokumentasi/' . $file);
            $legacyPath = storage_path('app/private/public/dokumentasi/' . $file);
            $actualPath = file_exists($publicPath) ? $publicPath : (file_exists($legacyPath) ? $legacyPath : null);

            if ($actualPath) {
                $mime = mime_content_type($actualPath) ?: 'image/jpeg';
                $uri = $this->fileToDataUri($actualPath, $mime);
                if ($uri) {
                    $result[] = [
                        'name'     => $file,
                        'data_uri' => $uri,
                    ];
                }
            }
        }
        return $result;
    }

    private function fileToDataUri(string $path, string $mime): ?string
    {
        if (!file_exists($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    private function findLaporanSafely($id)
    {
        if (!$id) {
            return null;
        }

        try {
            return Laporan::find($id);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

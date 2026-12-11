<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\LokasiPejabat;
use App\Models\Ppk;
use App\Services\SppdService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SppdController extends Controller
{
    public function __construct(
        private readonly SppdService $sppdService
    ) {}

    // ================= DAFTAR SPPD (TERHUBUNG LANGSUNG DENGAN LAPORAN) =================
    public function index()
    {
        $ppkList = Ppk::ensureAndAll();
        $defaultPpk = $ppkList->firstWhere('is_default', true) ?? $ppkList->first();

        $laporanList = Laporan::select([
            '_id', 'nomor_spd', 'nama', 'tempat_tujuan', 'tanggal_mulai', 'tanggal_selesai',
            'maksud_tujuan', 'status', 'ppk_id', 'ppk_kode', 'sppd_data', 'created_at',
        ])->orderBy('created_at', 'desc')->get();
        $sppdRows = $laporanList->map(function ($laporan) {
            return [
                'laporan' => $laporan,
                'sppd'    => $this->sppdService->build($laporan),
            ];
        });

        return view('sppd.index', [
            'sppdRows'   => $sppdRows,
            'ppkList'    => $ppkList,
            'defaultPpk' => $defaultPpk,
        ]);
    }

    // ================= PRATINJAU KERTAS SPPD =================
    public function show($id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('sppd.index')
                ->with('error', 'Data perjalanan dinas tidak ditemukan.');
        }

        $ppkList = Ppk::ensureAndAll();
        $lokasiList = LokasiPejabat::ensureAndAll();
        $sppd = $this->sppdService->build($laporan);

        return view('sppd.show', [
            'laporan'    => $laporan,
            'sppd'       => $sppd,
            'ppkList'    => $ppkList,
            'lokasiList' => $lokasiList,
        ]);
    }

    // ================= GANTI PPK CEPAT (DROPDOWN) =================
    public function updatePpk(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data tidak ditemukan'], 404);
            }
            return redirect()->route('sppd.index')->with('error', 'Data tidak ditemukan.');
        }

        $ppkId = (string) $request->input('ppk_id', '');
        $ppk = Ppk::find($ppkId) ?? Ppk::getDefault();

        $laporan->ppk_id = (string) $ppk->_id;
        $laporan->ppk_kode = $ppk->kode ?? '';
        $laporan->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'  => true,
                'ppk' => [
                    'id'      => (string) $ppk->_id,
                    'nama'    => $ppk->nama,
                    'nip'     => $ppk->nip,
                    'jabatan' => $ppk->jabatan,
                ],
            ]);
        }

        return redirect()
            ->route('sppd.show', ['id' => (string) $laporan->_id])
            ->with('success', 'Pejabat Pembuat Komitmen berhasil diubah ke ' . $ppk->nama . '.');
    }

    // ================= SIMPAN DETAIL SPPD =================
    public function update(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('sppd.index')->with('error', 'Data tidak ditemukan.');
        }

        if ($request->filled('ppk_id')) {
            $ppk = Ppk::find($request->input('ppk_id'));
            if ($ppk) {
                $laporan->ppk_id = (string) $ppk->_id;
                $laporan->ppk_kode = $ppk->kode ?? '';
            }
        }

        $pegawaiInput = $request->input('pegawai', []);
        $pegawaiClean = [];
        if (is_array($pegawaiInput)) {
            foreach ($pegawaiInput as $idx => $row) {
                $pegawaiClean[(int) $idx] = [
                    'nip'              => trim((string) ($row['nip'] ?? '')),
                    'pangkat_golongan' => trim((string) ($row['pangkat_golongan'] ?? '')),
                    'jabatan_instansi' => trim((string) ($row['jabatan_instansi'] ?? '')),
                    'tingkat_biaya'    => trim((string) ($row['tingkat_biaya'] ?? '')),
                ];
            }
        }

        $nomorSpdInput = trim((string) $request->input('nomor_spd', ''));
        $laporan->nomor_spd = $nomorSpdInput;

        $laporan->sppd_data = [
            'lembar_ke'              => trim((string) $request->input('lembar_ke', '')),
            'kode_nomor'             => trim((string) $request->input('kode_nomor', '')),
            'nomor_spd'              => $nomorSpdInput,
            'alat_angkutan'          => trim((string) $request->input('alat_angkutan', 'Angkutan Umum/Darat')),
            'tempat_berangkat'       => trim((string) $request->input('tempat_berangkat', 'Jakarta')),
            'tanggal_dikeluarkan'    => trim((string) $request->input('tanggal_dikeluarkan', '')),
            'instansi_anggaran'      => trim((string) $request->input('instansi_anggaran', 'Direktorat Jenderal Lahan dan Irigasi Pertanian')),
            'akun_anggaran'          => trim((string) $request->input('akun_anggaran', '7923.RBO.002.101.0A.524111')),
            'tingkat_biaya'          => trim((string) $request->input('tingkat_biaya', 'C')),
            'keterangan_lain'        => trim((string) $request->input('keterangan_lain', '')),
            'pejabat_tujuan_override'=> true,
            'pejabat_tujuan_nama'    => trim((string) $request->input('pejabat_tujuan_nama', '')),
            'pejabat_tujuan_nip'     => trim((string) $request->input('pejabat_tujuan_nip', '')),
            'pejabat_tujuan_jabatan' => trim((string) $request->input('pejabat_tujuan_jabatan', '')),
            'pegawai'                => $pegawaiClean,
        ];

        $laporan->save();

        return redirect()
            ->route('sppd.show', ['id' => (string) $laporan->_id])
            ->with('success', 'Detail SPPD berhasil diperbarui.');
    }

    // ================= UNDUH PDF SPPD RESMI A4 =================
    public function pdf(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('sppd.index')->with('error', 'Data SPPD tidak ditemukan.');
        }

        $sppd = $this->sppdService->build($laporan);

        // Opsional: filter hanya 1 pelaksana tertentu jika parameter ?pegawai=index dikirim
        $onlyIndex = $request->query('pegawai');
        if ($onlyIndex !== null && $onlyIndex !== '' && is_numeric($onlyIndex)) {
            $filtered = array_values(array_filter(
                $sppd['pelaksana'],
                fn ($p) => (int) $p['index'] === (int) $onlyIndex
            ));
            if (!empty($filtered)) {
                $sppd['pelaksana'] = $filtered;
            }
        }

        $slug = Str::slug(($sppd['maksud_tujuan'] ?? 'dinas') . '-' . ($sppd['tempat_tujuan'] ?? 'lokasi'));
        $fileName = 'SPPD-' . ($slug ?: 'Perjalanan-Dinas') . '.pdf';

        $pdf = Pdf::loadView('sppd.pdf', [
            'sppd' => $sppd,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'defaultFont'          => 'Helvetica',
        ]);

        return $pdf->download($fileName);
    }

    // ================= TAMBAH MASTER PPK BARU =================
    public function storePpk(Request $request)
    {
        $validated = $request->validate([
            'nama'    => 'required|string|max:150',
            'nip'     => 'required|string|max:50',
            'jabatan' => 'nullable|string|max:200',
        ]);

        $ppk = Ppk::create([
            'kode'       => Str::slug($validated['nama']) . '-' . Str::lower(Str::random(4)),
            'nama'       => trim($validated['nama']),
            'nip'        => trim($validated['nip']),
            'jabatan'    => trim((string) ($validated['jabatan'] ?? '')) ?: 'Direktorat Jenderal Lahan dan Irigasi Pertanian',
            'is_default' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'ppk' => $ppk]);
        }

        return back()->with('success', 'Pejabat Pembuat Komitmen "' . $ppk->nama . '" berhasil ditambahkan.');
    }

    private function findLaporanSafely($id): ?Laporan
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

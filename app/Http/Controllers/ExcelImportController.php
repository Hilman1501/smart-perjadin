<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Ppk;
use App\Services\ExcelImportService;
use App\Services\HotelInvoiceService;
use App\Services\LaporanGeneratorService;
use App\Services\SppdService;
use Illuminate\Http\Request;

class ExcelImportController extends Controller
{
    public function __construct(
        private readonly ExcelImportService $excelImport,
        private readonly LaporanGeneratorService $generator
    ) {}

    /**
     * Parse uploaded file (.xlsx/.csv/.tsv) OR pasted Excel text and return auto-sorted preview.
     */
    public function preview(Request $request)
    {
        $groupByTrip = filter_var($request->input('group_by_trip', true), FILTER_VALIDATE_BOOLEAN);
        $sheetIndex = $request->filled('sheet_index') ? (int) $request->input('sheet_index') : null;

        try {
            if ($request->hasFile('file')) {
                $request->validate([
                    'file' => 'required|file|max:20480',
                ], [
                    'file.max' => 'Ukuran file maksimal 20 MB.',
                ]);

                $result = $this->excelImport->parseUploadedFile(
                    $request->file('file'),
                    $sheetIndex,
                    $groupByTrip
                );
            } else {
                $rawText = (string) $request->input('raw_text', '');
                if (trim($rawText) === '') {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Pilih file Excel/CSV terlebih dahulu atau tempel baris dari Excel.',
                    ], 422);
                }

                $result = $this->excelImport->parsePastedText($rawText, $groupByTrip);
            }

            if (empty($result['items'])) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Tidak ditemukan baris data perjalanan dinas yang valid pada file/teks tersebut. Pastikan terdapat kolom Nama/Pelaksana beserta Tujuan, Tanggal, atau Maksud kegiatan.',
                    'detected_columns' => $result['detected_columns'],
                ], 422);
            }

            return response()->json([
                'ok' => true,
                'sheets' => $result['sheets'],
                'active_sheet' => $result['active_sheet'],
                'detected_columns' => $result['detected_columns'],
                'total_raw_rows' => $result['total_raw_rows'],
                'skipped_rows' => $result['skipped_rows'],
                'items' => $result['items'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() ?: 'Gagal membaca data Excel.',
            ], 422);
        }
    }

    /**
     * Bulk insert previewed & sorted rows into MongoDB Laporan collection.
     */
    public function commit(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.nama_pelaksana' => 'required|string|max:2000',
            'items.*.tempat_tujuan' => 'nullable|string|max:500',
            'items.*.tgl_mulai' => 'nullable|string|max:50',
            'items.*.tgl_selesai' => 'nullable|string|max:50',
            'items.*.maksud_kegiatan' => 'nullable|string|max:2000',
            'items.*.nomor_spd' => 'nullable|string|max:500',
            'items.*.hotel_kode' => 'nullable|string|max:100',
            'items.*.harga_kamar' => 'nullable|string|max:500',
            'items.*.ppk_id' => 'nullable|string|max:100',
            'items.*.mata_anggaran' => 'nullable|string|max:255',
            'items.*.angkutan' => 'nullable|string|max:255',
            'items.*.tgl_perintah_iso' => 'nullable|string|max:50',
            'items.*.pegawai_sppd' => 'nullable|array',
            'auto_generate' => 'nullable|boolean',
        ], [
            'items.required' => 'Tidak ada baris yang dipilih untuk diimpor.',
            'items.min' => 'Pilih minimal 1 baris untuk dimasukkan ke tabel.',
        ]);

        $autoGenerate = filter_var($data['auto_generate'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $ppkList = Ppk::ensureAndAll()->keyBy(fn ($p) => (string) $p->_id);
        $defaultPpk = Ppk::getDefault();

        $createdIds = [];

        foreach ($data['items'] as $idx => $item) {
            $namaPelaksana = trim((string) ($item['nama_pelaksana'] ?? ''));
            $tempatTujuan = trim((string) ($item['tempat_tujuan'] ?? ''));
            $tglMulai = trim((string) ($item['tgl_mulai'] ?? ''));
            $tglSelesai = trim((string) ($item['tgl_selesai'] ?? ''));
            $maksud = trim((string) ($item['maksud_kegiatan'] ?? ''));

            $startDt = $this->generator->parseTanggal($tglMulai);
            $endDt = $this->generator->parseTanggal($tglSelesai);
            if ($startDt && !$endDt) {
                $endDt = $startDt->copy();
                $tglSelesai = $endDt->format('d-m-Y');
            }

            $participants = LaporanGeneratorService::splitNamaPeserta($namaPelaksana);
            $pelaksanaCount = max(1, count($participants));

            $rawSpd = trim((string) ($item['nomor_spd'] ?? ''));
            if ($rawSpd !== '') {
                $nomorSpd = SppdService::normalizeSingleGroupSpd($rawSpd);
            } else {
                $nomorSpd = SppdService::generateAutoNomorSpd(null, $startDt, $pelaksanaCount);
            }

            $hotelKode = HotelInvoiceService::resolveHotelKode(
                $item['hotel_kode'] ?? null,
                $tempatTujuan,
                'imp_' . time() . '_' . $idx . '_' . $tempatTujuan
            );
            $hargaKamar = HotelInvoiceService::formatInputRate($item['harga_kamar'] ?? '650000');

            $ppkId = trim((string) ($item['ppk_id'] ?? ''));
            $ppkDoc = ($ppkId !== '' && $ppkList->has($ppkId)) ? $ppkList->get($ppkId) : $defaultPpk;

            $sppdPegawai = [];
            $incomingPegawai = is_array($item['pegawai_sppd'] ?? null) ? $item['pegawai_sppd'] : [];
            foreach ($participants as $pIdx => $pName) {
                $meta = $incomingPegawai[$pIdx] ?? [];
                $sppdPegawai[] = [
                    'nama'             => $pName,
                    'nip'              => trim((string) ($meta['nip'] ?? '-')) ?: '-',
                    'pangkat_golongan' => trim((string) ($meta['pangkat_golongan'] ?? $meta['pangkat_gol'] ?? '-')) ?: '-',
                    'jabatan_instansi' => trim((string) ($meta['jabatan_instansi'] ?? $meta['jabatan'] ?? 'Anggota Tim/Pelaksana, Direktorat Jenderal Lahan dan Irigasi Pertanian')) ?: 'Anggota Tim/Pelaksana, Direktorat Jenderal Lahan dan Irigasi Pertanian',
                    'tingkat_biaya'    => trim((string) ($meta['tingkat_biaya'] ?? $meta['tingkat'] ?? 'C')) ?: 'C',
                ];
            }

            $tglPerintahIso = trim((string) ($item['tgl_perintah_iso'] ?? ''));
            if ($tglPerintahIso === '' && $startDt) {
                $tglPerintahIso = $startDt->format('Y-m-d');
            }

            $sppdData = [
                'nomor_spd'           => $nomorSpd,
                'alat_angkutan'       => trim((string) ($item['angkutan'] ?? 'Pesawat Terbang')) ?: 'Pesawat Terbang',
                'tempat_berangkat'    => 'Jakarta',
                'akun_anggaran'       => trim((string) ($item['mata_anggaran'] ?? '7923.RBO.002.101.0A.524111')) ?: '7923.RBO.002.101.0A.524111',
                'tanggal_dikeluarkan' => $tglPerintahIso,
                'tingkat_biaya'       => $sppdPegawai[0]['tingkat_biaya'] ?? 'C',
                'pegawai'             => $sppdPegawai,
            ];

            $kat = $this->generator->detectKategori($maksud);
            $katMeta = $this->generator->getKategoriMetadata($kat);

            $payload = [
                'nomor_spd'       => $nomorSpd,
                'nama'            => $participants,
                'tempat_tujuan'   => $tempatTujuan,
                'tanggal_mulai'   => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'maksud_tujuan'   => $maksud,
                'isi_laporan'     => '',
                'ppk_id'          => $ppkDoc ? (string) $ppkDoc->_id : '',
                'ppk_kode'        => $ppkDoc ? ($ppkDoc->kode ?? '') : '',
                'hotel_kode'      => $hotelKode,
                'harga_kamar'     => $hargaKamar,
                'kategori'        => $kat,
                'kategori_label'  => $katMeta['label'],
                'sppd_data'       => $sppdData,
            ];

            if ($autoGenerate && !empty($participants) && $tempatTujuan !== '') {
                $generated = $this->generator->generate($payload, false);
                $payload['generated_report'] = $generated;
                $payload['kategori'] = $generated['meta']['kategori'];
                $payload['kategori_label'] = $generated['meta']['kategori_label'];
                $payload['template_laporan'] = $generated['meta']['template_laporan'] ?? 'klasik_resmi';
                $payload['status'] = 'final';
            } else {
                $payload['status'] = 'draft';
            }

            $laporan = Laporan::create($payload);
            $createdIds[] = (string) $laporan->_id;
        }

        return response()->json([
            'ok' => true,
            'count' => count($createdIds),
            'ids' => $createdIds,
            'message' => count($createdIds) . ' data perjalanan dinas berhasil diimpor ke tabel.',
        ]);
    }
}

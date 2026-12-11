<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\LokasiPejabat;
use App\Models\Pelaksana;
use App\Models\Ppk;
use Carbon\Carbon;

/**
 * Layanan penyusun data SPPD (Surat Perjalanan Dinas) otomatis
 * yang tersambung langsung dengan data Laporan Perjalanan Dinas.
 */
class SppdService
{
    public function __construct(
        private readonly LaporanGeneratorService $laporanGenerator
    ) {}

    /**
     * Membangun payload SPPD lengkap & siap render untuk 1 dokumen Laporan.
     * Setiap pelaksana pada array `nama` otomatis mendapatkan 1 set lembar SPPD (Depan + Belakang).
     */
    public function build(Laporan $laporan): array
    {
        $ppkList = Ppk::ensureAndAll();
        $selectedPpk = null;

        if (!empty($laporan->ppk_id)) {
            $selectedPpk = $ppkList->first(fn ($p) => (string) $p->_id === (string) $laporan->ppk_id);
        }
        if (!$selectedPpk && !empty($laporan->ppk_kode)) {
            $selectedPpk = $ppkList->firstWhere('kode', $laporan->ppk_kode);
        }
        if (!$selectedPpk) {
            $selectedPpk = $ppkList->firstWhere('is_default', true) ?? $ppkList->first();
        }

        // Parse tanggal secara aman memakai parser tangguh dari LaporanGeneratorService
        $tglMulai = $this->laporanGenerator->parseTanggal($laporan->tanggal_mulai ?? null);
        $tglSelesai = $this->laporanGenerator->parseTanggal($laporan->tanggal_selesai ?? null);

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

        $tglBerangkatFmt = $tglMulai
            ? $this->laporanGenerator->formatTanggalId($tglMulai)
            : (trim((string) ($laporan->tanggal_mulai ?? '')) ?: '-');

        $tglKembaliFmt = $tglSelesai
            ? $this->laporanGenerator->formatTanggalId($tglSelesai)
            : (trim((string) ($laporan->tanggal_selesai ?? '')) ?: '-');

        // Tanggal dikeluarkannya SPD default = H-1 sebelum berangkat (atau tanggal berangkat / hari ini)
        $sppdMeta = is_array($laporan->sppd_data) ? $laporan->sppd_data : [];
        $tglDikeluarkanRaw = trim((string) ($sppdMeta['tanggal_dikeluarkan'] ?? ''));
        if ($tglDikeluarkanRaw !== '') {
            $parsedDikeluarkan = $this->laporanGenerator->parseTanggal($tglDikeluarkanRaw);
            $tglDikeluarkanFmt = $parsedDikeluarkan
                ? $this->laporanGenerator->formatTanggalId($parsedDikeluarkan)
                : $tglDikeluarkanRaw;
        } else {
            $defaultDate = $tglMulai ? $tglMulai->copy()->subDays(1) : Carbon::now('Asia/Jakarta');
            $tglDikeluarkanFmt = $this->laporanGenerator->formatTanggalId($defaultDate);
        }

        // Detail per pelaksana (prioritas: editan khusus SPPD -> auto-lookup Master Pelaksana -> default)
        $pelaksanaRaw = is_array($laporan->nama) ? array_values(array_filter(array_map('trim', $laporan->nama))) : [];
        if (empty($pelaksanaRaw)) {
            $pelaksanaRaw = ['-'];
        }

        $bulanAngka = $tglMulai ? $tglMulai->format('m') : date('m');
        $tahunAngka = $tglMulai ? $tglMulai->format('Y') : date('Y');

        $nomorSpdDefault = "    /SPD/LIP.3/{$bulanAngka}/{$tahunAngka}";
        $nomorSpdRaw = trim((string) ($sppdMeta['nomor_spd'] ?? ''));
        if ($nomorSpdRaw === '') {
            $nomorSpdRaw = trim((string) ($laporan->nomor_spd ?? ''));
        }
        if ($nomorSpdRaw === '' && !empty($laporan->_id)) {
            $autoSpd = self::generateAutoNomorSpd((string) $laporan->_id, $tglMulai, count($pelaksanaRaw));
            $nomorSpdRaw = $autoSpd;
            $laporan->nomor_spd = $autoSpd;
            $laporan->save();
        } else {
            $normalizedSpd = self::normalizeSingleGroupSpd($nomorSpdRaw);
            if ($normalizedSpd !== '' && $normalizedSpd !== $nomorSpdRaw) {
                $nomorSpdRaw = $normalizedSpd;
                if (!empty($sppdMeta['nomor_spd'])) {
                    $sppdMeta['nomor_spd'] = $normalizedSpd;
                    $laporan->sppd_data = $sppdMeta;
                }
                $laporan->nomor_spd = $normalizedSpd;
                $laporan->save();
            }
        }
        $nomorSpdList = array_values(array_filter(array_map('trim', preg_split('/\r?\n|,|;/', $nomorSpdRaw))));
        $nomorSpd = $nomorSpdList[0] ?? $nomorSpdDefault;

        $tempatBerangkat = trim((string) ($sppdMeta['tempat_berangkat'] ?? '')) ?: 'Jakarta';
        $tempatTujuan = trim((string) ($laporan->tempat_tujuan ?? '')) ?: '-';
        $maksudTujuan = trim((string) ($laporan->maksud_tujuan ?? '')) ?: 'Pelaksanaan Tugas Kedinasan';
        $alatAngkutan = trim((string) ($sppdMeta['alat_angkutan'] ?? '')) ?: 'Angkutan Umum/Darat';
        $instansiAnggaran = trim((string) ($sppdMeta['instansi_anggaran'] ?? '')) ?: 'Direktorat Jenderal Lahan dan Irigasi Pertanian';
        $akunAnggaran = trim((string) ($sppdMeta['akun_anggaran'] ?? '')) ?: '7923.RBO.002.101.0A.524111';
        $tingkatBiaya = trim((string) ($sppdMeta['tingkat_biaya'] ?? '')) ?: 'C';
        $keteranganLain = trim((string) ($sppdMeta['keterangan_lain'] ?? ''));
        $lembarKe = trim((string) ($sppdMeta['lembar_ke'] ?? ''));
        $kodeNomor = trim((string) ($sppdMeta['kode_nomor'] ?? ''));
        // Pejabat tujuan (Visum II): prioritas edit manual pada SPPD -> auto-lookup default master LokasiPejabat
        $hasCustomPejabat = array_key_exists('pejabat_tujuan_override', $sppdMeta)
            ? (bool) $sppdMeta['pejabat_tujuan_override']
            : (trim((string) ($sppdMeta['pejabat_tujuan_nama'] ?? '')) !== ''
                || trim((string) ($sppdMeta['pejabat_tujuan_nip'] ?? '')) !== ''
                || trim((string) ($sppdMeta['pejabat_tujuan_jabatan'] ?? '')) !== '');

        $matchedLokasi = LokasiPejabat::findByLokasi($tempatTujuan);

        if ($hasCustomPejabat) {
            $pejabatTujuanNama    = trim((string) ($sppdMeta['pejabat_tujuan_nama'] ?? ''));
            $pejabatTujuanNip     = trim((string) ($sppdMeta['pejabat_tujuan_nip'] ?? ''));
            $pejabatTujuanJabatan = trim((string) ($sppdMeta['pejabat_tujuan_jabatan'] ?? ''));
        } else {
            $pejabatTujuanNama    = trim((string) ($matchedLokasi->nama_pejabat ?? ''));
            $pejabatTujuanNip     = trim((string) ($matchedLokasi->nip ?? ''));
            $pejabatTujuanJabatan = trim((string) ($matchedLokasi->jabatan ?? ''));
        }

        $detailPerPegawai = is_array($sppdMeta['pegawai'] ?? null) ? $sppdMeta['pegawai'] : [];
        $masterMap = Pelaksana::lookupMapByName();

        $lembarPelaksana = [];
        foreach ($pelaksanaRaw as $idx => $namaPegawai) {
            $detail = $detailPerPegawai[$idx] ?? [];
            $master = $masterMap[mb_strtolower(trim($namaPegawai), 'UTF-8')] ?? null;

            $nipVal = trim((string) ($detail['nip'] ?? ''))
                ?: trim((string) ($master->nip ?? ''))
                ?: '-';

            $pangkatVal = trim((string) ($detail['pangkat_golongan'] ?? ''))
                ?: trim((string) ($master->pangkat_golongan ?? ''))
                ?: '-';

            $jabatanVal = trim((string) ($detail['jabatan_instansi'] ?? ''))
                ?: trim((string) ($master->jabatan ?? ''))
                ?: 'Anggota Tim/Pelaksana, Direktorat Jenderal Lahan dan Irigasi Pertanian';

            $tingkatVal = trim((string) ($detail['tingkat_biaya'] ?? ''))
                ?: trim((string) ($master->tingkat_biaya ?? ''))
                ?: $tingkatBiaya;

            $nomorSpdPegawai = $nomorSpdList[$idx] ?? ($nomorSpdList[0] ?? $nomorSpdDefault);

            $lembarPelaksana[] = [
                'index'            => $idx,
                'nomor_spd'        => $nomorSpdPegawai,
                'nama'             => $master ? $master->nama : $namaPegawai,
                'nip'              => $nipVal,
                'pangkat_golongan' => $pangkatVal,
                'jabatan_instansi' => $jabatanVal,
                'tingkat_biaya'    => $tingkatVal,
                'from_master'      => (bool) $master,
            ];
        }

        return [
            'laporan_id'             => (string) $laporan->_id,
            'ppk'                    => [
                'id'      => (string) $selectedPpk->_id,
                'kode'    => $selectedPpk->kode ?? '',
                'nama'    => $selectedPpk->nama,
                'nip'     => $selectedPpk->nip,
                'jabatan' => $selectedPpk->jabatan ?: 'Sekretariat Direktorat Jenderal Lahan dan Irigasi Pertanian',
            ],
            'lembar_ke'              => $lembarKe,
            'kode_nomor'             => $kodeNomor,
            'nomor_spd'              => $nomorSpd,
            'maksud_tujuan'          => $maksudTujuan,
            'alat_angkutan'          => $alatAngkutan,
            'tempat_berangkat'       => $tempatBerangkat,
            'tempat_tujuan'          => $tempatTujuan,
            'durasi_hari'            => $durasiHari,
            'tanggal_berangkat'      => $tglBerangkatFmt,
            'tanggal_kembali'        => $tglKembaliFmt,
            'tanggal_dikeluarkan'    => $tglDikeluarkanFmt,
            'tanggal_dikeluarkan_raw'=> $tglDikeluarkanRaw,
            'instansi_anggaran'      => $instansiAnggaran,
            'akun_anggaran'          => $akunAnggaran,
            'tingkat_biaya'          => $tingkatBiaya,
            'keterangan_lain'        => $keteranganLain,
            'pejabat_tujuan_nama'    => $pejabatTujuanNama,
            'pejabat_tujuan_nip'     => $pejabatTujuanNip,
            'pejabat_tujuan_jabatan' => $pejabatTujuanJabatan,
            'lokasi_matched'         => $matchedLokasi ? $matchedLokasi->lokasi : null,
            'pelaksana'              => $lembarPelaksana,
        ];
    }

    /**
     * Menghasilkan Nomor SPD resmi berurutan otomatis apabila kolom Nomor SPD dikosongkan.
     * Menggunakan 1 nomor SPD yang sama untuk seluruh anggota kelompok (Format: XX/SPD/LIP.3/MM/YYYY).
     */
    public static function generateAutoNomorSpd(?string $excludeLaporanId, ?Carbon $tglMulai, int $pelaksanaCount = 1): string
    {
        $bulan = $tglMulai ? $tglMulai->format('m') : date('m');
        $tahun = $tglMulai ? $tglMulai->format('Y') : date('Y');
        $pattern = '/^0*(\d+)(?:\.\d+)?\/SPD\/LIP\.3\/' . preg_quote($bulan, '/') . '\/' . preg_quote($tahun, '/') . '$/i';

        $maxSeq = 0;
        try {
            $docs = Laporan::select(['_id', 'nomor_spd', 'sppd_data'])->get();
            foreach ($docs as $doc) {
                if ($excludeLaporanId && (string) $doc->_id === $excludeLaporanId) {
                    continue;
                }
                $rawCandidates = [
                    (string) ($doc->nomor_spd ?? ''),
                    (string) ($doc->sppd_data['nomor_spd'] ?? ''),
                ];
                foreach ($rawCandidates as $rawStr) {
                    if (trim($rawStr) === '') {
                        continue;
                    }
                    $parts = preg_split('/\r?\n|,|;/', $rawStr) ?: [];
                    foreach ($parts as $p) {
                        $p = trim($p);
                        if ($p !== '' && preg_match($pattern, $p, $m)) {
                            $seq = (int) $m[1];
                            if ($seq > $maxSeq) {
                                $maxSeq = $seq;
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Aman jika koleksi kosong
        }

        $nextSeq = str_pad((string) ($maxSeq + 1), 2, '0', STR_PAD_LEFT);

        return "{$nextSeq}/SPD/LIP.3/{$bulan}/{$tahun}";
    }

    /**
     * Merapikan format lama sub-nomor per orang ("06.1/SPD/LIP.3/12/2026, 06.2/...")
     * menjadi 1 nomor SPD yang sama untuk seluruh anggota kelompok ("06/SPD/LIP.3/12/2026").
     */
    public static function normalizeSingleGroupSpd(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        $parts = array_values(array_filter(array_map('trim', preg_split('/\r?\n|,|;/', $trimmed) ?: [])));
        if (count($parts) <= 1) {
            return $trimmed;
        }

        $baseMatch = null;
        foreach ($parts as $p) {
            if (!preg_match('/^(\d+)\.\d+(\/SPD\/LIP\.3\/\d{2}\/\d{4})$/i', $p, $m)) {
                return $trimmed;
            }
            $base = $m[1] . $m[2];
            if ($baseMatch === null) {
                $baseMatch = $base;
            } elseif (strcasecmp($baseMatch, $base) !== 0) {
                return $trimmed;
            }
        }

        return $baseMatch ?? $trimmed;
    }
}

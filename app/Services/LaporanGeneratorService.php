<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mesin Generator Laporan Perjalanan Dinas Otomatis
 * Khusus Direktorat Jenderal Lahan dan Irigasi Pertanian - Kementerian Pertanian RI.
 *
 * Bekerja 100% otomatis secara lokal (tanpa wajib API key) menggunakan
 * analisis topik domain pertanian, ekstraksi entitas catatan lapangan,
 * dan penyusunan narasi naskah dinas baku (BAB I - VII).
 * Mendukung peningkatan opsional via Gemini API apabila GEMINI_API_KEY diisi di .env.
 */
class LaporanGeneratorService
{
    private const BULAN_ID = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const BULAN_PARSE_MAP = [
        'januari'   => '01', 'jan' => '01',
        'februari'  => '02', 'feb' => '02', 'pebruari' => '02',
        'maret'     => '03', 'mar' => '03',
        'april'     => '04', 'apr' => '04',
        'mei'       => '05',
        'juni'      => '06', 'jun' => '06',
        'juli'      => '07', 'jul' => '07',
        'agustus'   => '08', 'agu' => '08', 'agt' => '08', 'aug' => '08',
        'september' => '09', 'sep' => '09', 'sept' => '09',
        'oktober'   => '10', 'okt' => '10', 'oct' => '10',
        'november'  => '11', 'nov' => '11', 'nopember' => '11', 'nop' => '11',
        'desember'  => '12', 'des' => '12', 'dec' => '12',
    ];

    private const TERBILANG_HARI = [
        1 => 'satu', 2 => 'dua', 3 => 'tiga', 4 => 'empat', 5 => 'lima',
        6 => 'enam', 7 => 'tujuh', 8 => 'delapan', 9 => 'sembilan', 10 => 'sepuluh',
        11 => 'sebelas', 12 => 'dua belas', 13 => 'tiga belas', 14 => 'empat belas',
        15 => 'lima belas', 16 => 'enam belas', 17 => 'tujuh belas', 18 => 'delapan belas',
        19 => 'sembilan belas', 20 => 'dua puluh', 21 => 'dua puluh satu',
        22 => 'dua puluh dua', 23 => 'dua puluh tiga', 24 => 'dua puluh empat',
        25 => 'dua puluh lima', 26 => 'dua puluh enam', 27 => 'dua puluh tujuh',
        28 => 'dua puluh delapan', 29 => 'dua puluh sembilan', 30 => 'tiga puluh',
    ];

    /**
     * Katalog 4 variasi template naskah dinas Laporan Perjalanan Dinas.
     */
    public static function reportTemplates(): array
    {
        return [
            'klasik_resmi' => [
                'kode' => 'klasik_resmi',
                'nama' => 'Klasik Resmi (Bingkai Tunggal)',
            ],
            'bingkai_ganda' => [
                'kode' => 'bingkai_ganda',
                'nama' => 'Bingkai Ganda (Eksekutif)',
            ],
            'modern_rapi' => [
                'kode' => 'modern_rapi',
                'nama' => 'Modern Formal (Minimalis)',
            ],
            'ringkas_naskah' => [
                'kode' => 'ringkas_naskah',
                'nama' => 'Naskah Dinas (Urutan A–H)',
            ],
        ];
    }

    /**
     * Pilihan gaya panjang & kedalaman narasi laporan.
     */
    public static function narrativeDepths(): array
    {
        return [
            'ringkas' => [
                'kode' => 'ringkas',
                'nama' => 'Ringkas',
            ],
            'standar' => [
                'kode' => 'standar',
                'nama' => 'Standar Resmi',
            ],
            'lengkap' => [
                'kode' => 'lengkap',
                'nama' => 'Lengkap / Mendalam',
            ],
        ];
    }

    /**
     * Menghasilkan struktur laporan perjalanan dinas lengkap (BAB I - VIII).
     */
    public function generate(array $input, bool $allowAi = true): array
    {
        $namaList = $this->normalizeNamaList($input['nama'] ?? []);
        $tempatTujuan = $this->cleanPlaceName((string) ($input['tempat_tujuan'] ?? ''));
        $maksudRaw = trim((string) ($input['maksud_tujuan'] ?? ''));
        $isiRaw = trim((string) ($input['isi_laporan'] ?? ''));
        $unitKerja = trim((string) ($input['unit_kerja'] ?? 'Direktorat Jenderal Lahan dan Irigasi Pertanian'));
        $nomorSurat = trim((string) ($input['nomor_surat'] ?? ''));
        if ($nomorSurat === '' && !empty($input['nomor_spd'])) {
            $spdLines = array_values(array_filter(array_map('trim', preg_split('/\r?\n|,|;/', (string) $input['nomor_spd']))));
            $nomorSurat = $spdLines[0] ?? '';
        }

        $tglMulai = $this->parseTanggal($input['tanggal_mulai'] ?? null);
        $tglSelesai = $this->parseTanggal($input['tanggal_selesai'] ?? null);

        if ($tglMulai && !$tglSelesai) {
            $tglSelesai = $tglMulai->copy();
        } elseif (!$tglMulai && $tglSelesai) {
            $tglMulai = $tglSelesai->copy();
        }

        // Pastikan urutan tanggal konsisten jika terbalik
        if ($tglMulai && $tglSelesai && $tglSelesai->lt($tglMulai)) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        $durasiHari = ($tglMulai && $tglSelesai)
            ? max(1, (int) $tglMulai->diffInDays($tglSelesai) + 1)
            : 1;

        $periodeFmt = $this->formatPeriode($tglMulai, $tglSelesai, $input['tanggal_mulai'] ?? '', $input['tanggal_selesai'] ?? '');
        $tglMulaiFmt = $tglMulai ? $this->formatTanggalId($tglMulai) : (trim((string) ($input['tanggal_mulai'] ?? '')) ?: '-');
        $tglSelesaiFmt = $tglSelesai ? $this->formatTanggalId($tglSelesai) : (trim((string) ($input['tanggal_selesai'] ?? '')) ?: '-');
        $tglTtdFmt = $tglSelesai ? $this->formatTanggalId($tglSelesai) : $this->formatTanggalId(Carbon::now('Asia/Jakarta'));
        $tahun = $tglSelesai ? $tglSelesai->format('Y') : ($tglMulai ? $tglMulai->format('Y') : date('Y'));

        $judulKegiatan = $this->cleanTitle($maksudRaw ?: 'Pelaksanaan Tugas Kedinasan Bidang Lahan dan Irigasi Pertanian');
        $kategori = $this->detectKategori($maksudRaw . ' ' . $isiRaw);
        $kategoriInfo = $this->getKategoriMetadata($kategori);

        // Tentukan variasi template laporan secara otomatis jika belum dipilih manual
        $templates = self::reportTemplates();
        $templateKeys = array_keys($templates);
        $requestedTpl = trim((string) ($input['template_laporan'] ?? ''));
        if ($requestedTpl !== '' && isset($templates[$requestedTpl])) {
            $templateKode = $requestedTpl;
        } else {
            $seed = (string) ($input['_id'] ?? '') . '|' . $judulKegiatan . '|' . $tempatTujuan;
            $templateKode = $templateKeys[abs(crc32($seed)) % count($templateKeys)];
        }

        // Tentukan gaya panjang narasi (bawaan: Standar Resmi yang mendalam)
        $depths = self::narrativeDepths();
        $requestedDepth = trim((string) ($input['gaya_panjang'] ?? 'standar'));
        $depthKode = isset($depths[$requestedDepth]) ? $requestedDepth : 'standar';

        // Ekstrak poin-poin & entitas dari catatan isi_laporan
        $extracted = $this->analyzeCatatanLapangan($isiRaw, $maksudRaw);

        // Bangun laporan dengan Smart Local Engine terlebih dahulu
        $report = $this->buildLocalReport([
            'nama_list'        => $namaList,
            'tempat_tujuan'    => $tempatTujuan ?: 'Lokasi Kegiatan',
            'maksud_raw'       => $maksudRaw,
            'judul_kegiatan'   => $judulKegiatan,
            'isi_raw'          => $isiRaw,
            'unit_kerja'       => $unitKerja,
            'nomor_surat'      => $nomorSurat,
            'tgl_mulai_fmt'    => $tglMulaiFmt,
            'tgl_selesai_fmt'  => $tglSelesaiFmt,
            'periode_fmt'      => $periodeFmt,
            'tgl_ttd_fmt'      => $tglTtdFmt,
            'durasi_hari'      => $durasiHari,
            'durasi_text'      => $this->formatDurasi($durasiHari),
            'tahun'            => $tahun,
            'kategori'         => $kategori,
            'kategori_label'   => $kategoriInfo['label'],
            'kategori_badge'   => $kategoriInfo['badge'],
            'template_laporan' => $templateKode,
            'gaya_panjang'     => $depthKode,
            'extracted'        => $extracted,
        ]);

        // Jika mode Gemini aktif dan GEMINI_API_KEY tersedia di .env, tulis ulang narasi secara dinamis via Gemini Free Tier
        $aiMode    = (string) config('services.gemini.mode', 'gemini');
        $geminiKey = trim((string) config('services.gemini.key', ''));

        if ($allowAi && $aiMode === 'gemini' && $geminiKey !== '') {
            $aiEnhanced = $this->tryEnhanceWithGemini($geminiKey, $report, $input);
            if ($aiEnhanced !== null) {
                $report = $aiEnhanced;
            }
        }

        return $report;
    }

    /**
     * Parser tanggal tahan banting untuk input dari Excel / ketikan manual (termasuk typo seperti "12-09=2026").
     */
    public function parseTanggal($raw): ?Carbon
    {
        if ($raw === null) {
            return null;
        }

        $str = trim((string) $raw);
        if ($str === '' || $str === '-') {
            return null;
        }

        // Tangani Excel serial date (contoh: 46277)
        if (is_numeric($str) && (int) $str >= 30000 && (int) $str <= 70000) {
            try {
                return Carbon::createFromDate(1899, 12, 30, 'Asia/Jakarta')->addDays((int) $str);
            } catch (\Throwable $e) {
                return null;
            }
        }

        // Bersihkan typo pemisah seperti '=', '_', spasi ganda
        $normalized = preg_replace('/[=_.,]+/', '-', $str);
        $normalized = preg_replace('/\s+/', ' ', trim($normalized));

        // Coba format nama bulan Indonesia: "12 September 2026" atau "12-Sep-2026"
        $lower = Str::lower($normalized);
        foreach (self::BULAN_PARSE_MAP as $indo => $num) {
            if (preg_match('/\b(\d{1,2})[\s\-]+' . $indo . '[\s\-]+(\d{2,4})\b/i', $lower, $m)) {
                $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                $year = strlen($m[2]) === 2 ? '20' . $m[2] : $m[2];
                try {
                    return Carbon::createFromFormat('d-m-Y', "{$day}-{$num}-{$year}", 'Asia/Jakarta');
                } catch (\Throwable $e) {
                    // lanjut ke pola berikut
                }
            }
        }

        // Tangkap pola numerik DD-MM-YYYY, DD/MM/YYYY, atau YYYY-MM-DD
        $numericOnly = str_replace(['/', ' '], '-', $normalized);
        $numericOnly = preg_replace('/-+/', '-', trim($numericOnly, '-'));

        $formats = ['d-m-Y', 'Y-m-d', 'd-m-y', 'j-n-Y', 'Y-n-j', 'm-d-Y'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $numericOnly, 'Asia/Jakarta');
                if ($dt && $dt->year >= 2000 && $dt->year <= 2100) {
                    return $dt;
                }
            } catch (\Throwable $e) {
                // coba format berikutnya
            }
        }

        // Fallback terakhir Carbon::parse dalam try-catch aman
        try {
            $dt = Carbon::parse($numericOnly, 'Asia/Jakarta');
            if ($dt->year >= 2000 && $dt->year <= 2100) {
                return $dt;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    public function formatTanggalId(Carbon $date): string
    {
        $bulan = self::BULAN_ID[(int) $date->format('n')] ?? $date->format('F');
        return $date->format('j') . ' ' . $bulan . ' ' . $date->format('Y');
    }

    public function formatPeriode(?Carbon $mulai, ?Carbon $selesai, string $rawMulai = '', string $rawSelesai = ''): string
    {
        if ($mulai && $selesai) {
            if ($mulai->isSameDay($selesai)) {
                return $this->formatTanggalId($mulai);
            }
            if ($mulai->year === $selesai->year && $mulai->month === $selesai->month) {
                $bulan = self::BULAN_ID[(int) $mulai->format('n')];
                return $mulai->format('j') . ' s.d. ' . $selesai->format('j') . ' ' . $bulan . ' ' . $mulai->format('Y');
            }
            if ($mulai->year === $selesai->year) {
                $b1 = self::BULAN_ID[(int) $mulai->format('n')];
                $b2 = self::BULAN_ID[(int) $selesai->format('n')];
                return $mulai->format('j') . ' ' . $b1 . ' s.d. ' . $selesai->format('j') . ' ' . $b2 . ' ' . $selesai->format('Y');
            }
            return $this->formatTanggalId($mulai) . ' s.d. ' . $this->formatTanggalId($selesai);
        }

        $r1 = trim($rawMulai);
        $r2 = trim($rawSelesai);
        if ($r1 && $r2 && $r1 !== $r2) {
            return "{$r1} s.d. {$r2}";
        }
        return $r1 ?: ($r2 ?: '-');
    }

    private function formatDurasi(int $hari): string
    {
        $terbilang = self::TERBILANG_HARI[$hari] ?? (string) $hari;
        return "{$hari} ({$terbilang}) hari";
    }

    /**
     * Memecah daftar nama peserta secara cerdas tanpa memotong gelar akademik setelah koma
     * (contoh: "Acang Nurhasan, S.E., M.M., Mukhtar, S.H." -> ["Acang Nurhasan, S.E., M.M.", "Mukhtar, S.H."]).
     */
    public static function splitNamaPeserta($input): array
    {
        if (is_array($input)) {
            $rawLines = $input;
        } else {
            $rawLines = preg_split('/\r?\n|;/', (string) $input);
        }

        $degreePattern = '/^(S\.[A-Za-z.]+|M\.[A-Za-z.]+|A\.Md\.?[A-Za-z.]*|Ph\.?D\.?|ST|MT|SH|SE|SP|MM|MH|MP|MSi|MSc|SPt|SPi|SKom|SPsi|SSos|SKM|SSTP|SIP|MA|MBA|ME|MPd|Drs\.?|Dra\.?|Ir\.?|Ak\.?|CA|CPA|B\.?Sc\.?|M\.?Eng\.?|M\.?Agr\.?|Apt\.?|Ns\.?)$/i';

        $result = [];
        foreach ($rawLines as $line) {
            $line = trim((string) $line);
            if ($line === '') {
                continue;
            }

            $parts = array_values(array_filter(array_map('trim', explode(',', $line)), fn ($v) => $v !== ''));
            $current = '';
            foreach ($parts as $part) {
                if ($current !== '' && preg_match($degreePattern, $part)) {
                    $current .= ', ' . $part;
                } else {
                    if ($current !== '') {
                        $result[] = $current;
                    }
                    $current = $part;
                }
            }
            if ($current !== '') {
                $result[] = $current;
            }
        }

        return array_values(array_unique($result));
    }

    private function normalizeNamaList($nama): array
    {
        return self::splitNamaPeserta($nama);
    }

    private function cleanPlaceName(string $place): string
    {
        $place = trim(preg_replace('/\s+/', ' ', $place));
        if ($place === '') {
            return '';
        }

        // Jika huruf kecil semua, ubah ke Title Case agar rapi di naskah dinas
        if ($place === mb_strtolower($place, 'UTF-8')) {
            return mb_convert_case($place, MB_CASE_TITLE, 'UTF-8');
        }

        return $place;
    }

    private function cleanTitle(string $title): string
    {
        $title = trim(preg_replace('/\s+/', ' ', $title));
        return rtrim($title, '.');
    }

    /**
     * Deteksi kategori kegiatan pertanian secara otomatis berbasis skor kata kunci.
     */
    public function detectKategori(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');

        $rules = [
            'optimasi_lahan' => [
                'optimasi lahan' => 6, 'oplah' => 6, 'lahan rawa' => 5, 'rawa lebak' => 5,
                'pasang surut' => 5, 'tata air mikro' => 5, 'indeks pertanaman' => 4,
                'optimasi' => 4, 'tanggul' => 3, 'pintu air' => 3, 'olahan lahan' => 3,
                'rehabilitasi lahan' => 4, 'konservasi lahan' => 4,
            ],
            'irigasi_pompanisasi' => [
                'pompanisasi' => 6, 'irigasi perpompaan' => 6, 'irigasi perpipaan' => 6,
                'jaringan irigasi' => 5, 'rjit' => 6, 'irigasi' => 5, 'pompa' => 4,
                'perpipaan' => 4, 'embung' => 5, 'dam parit' => 5, 'saluran tersier' => 5,
                'air tanah' => 4, 'sumur dalam' => 4, 'sumur dangkal' => 4, 'long storage' => 5,
                'tata kelola air' => 4, 'sumber air' => 3,
            ],
            'cetak_sawah' => [
                'cetak sawah' => 6, 'perluasan areal tanam' => 6, 'pat' => 4,
                'luas tambah tanam' => 5, 'ltt' => 5, 'padi gogo' => 5,
                'sawah baru' => 5, 'lahan baru' => 4, 'ekstensifikasi' => 4,
                'swasembada pangan' => 3, 'tanam padi' => 3, 'penanaman' => 3,
            ],
            'verifikasi_monev' => [
                'cpcl' => 6, 'calon petani calon lokasi' => 6, 'verifikasi' => 5,
                'monitoring' => 5, 'evaluasi' => 4, 'monev' => 6, 'supervisi' => 5,
                'survei' => 5, 'investigasi' => 5, 'sid' => 5, 'peninjauan' => 4,
                'pemeriksaan' => 4, 'audit' => 4, 'cek lapangan' => 5, 'identifikasi' => 3,
                'validasi' => 4,
            ],
            'rakor_bimtek' => [
                'rapat koordinasi' => 6, 'rakor' => 6, 'bimbingan teknis' => 6, 'bimtek' => 6,
                'sosialisasi' => 5, 'workshop' => 5, 'pelatihan' => 5, 'audiensi' => 5,
                'fgd' => 5, 'koordinasi' => 4, 'rapat' => 4, 'pertemuan' => 4,
                'pendampingan' => 4, 'sinkronisasi' => 4, 'konsultasi' => 4,
            ],
            'alsintan_sarpras' => [
                'alsintan' => 6, 'traktor' => 5, 'combine harvester' => 6, 'combine' => 4,
                'transplanter' => 5, 'brigade pangan' => 6, 'upja' => 5, 'pupuk' => 4,
                'benih' => 4, 'saprodi' => 5, 'bantuan sarana' => 4, 'prasarana' => 3,
            ],
        ];

        $scores = [];
        foreach ($rules as $cat => $keywords) {
            $score = 0;
            foreach ($keywords as $kw => $weight) {
                if (str_contains($lower, $kw)) {
                    $score += $weight;
                }
            }
            if ($score > 0) {
                $scores[$cat] = $score;
            }
        }

        if (empty($scores)) {
            return 'umum_pertanian';
        }

        arsort($scores);
        return array_key_first($scores);
    }

    public function getKategoriMetadata(string $kategori): array
    {
        $map = [
            'optimasi_lahan'      => ['label' => 'Optimasi Lahan (OPLAH)', 'badge' => 'success'],
            'irigasi_pompanisasi' => ['label' => 'Irigasi & Pompanisasi', 'badge' => 'info'],
            'cetak_sawah'         => ['label' => 'Cetak Sawah & PAT', 'badge' => 'primary'],
            'verifikasi_monev'    => ['label' => 'Verifikasi & Monev', 'badge' => 'warning'],
            'rakor_bimtek'        => ['label' => 'Rakor & Bimbingan Teknis', 'badge' => 'secondary'],
            'alsintan_sarpras'    => ['label' => 'Alsintan & Saprodi', 'badge' => 'dark'],
            'umum_pertanian'      => ['label' => 'Tugas Kedinasan Pertanian', 'badge' => 'success'],
        ];

        return $map[$kategori] ?? $map['umum_pertanian'];
    }

    /**
     * Menganalisis teks catatan lapangan mentah: mengekstrak poin, angka/metrik, dan kendala.
     */
    private function analyzeCatatanLapangan(string $isiRaw, string $maksudRaw): array
    {
        $cleanIsi = trim($isiRaw);
        $cleanMaksud = trim($maksudRaw);

        // Cek apakah isi_laporan kosong atau hanya mengulang maksud_tujuan secara singkat
        $wordCount = $cleanIsi === '' ? 0 : count(preg_split('/\s+/', $cleanIsi));
        $isMinimal = $cleanIsi === ''
            || mb_strtolower($cleanIsi, 'UTF-8') === mb_strtolower($cleanMaksud, 'UTF-8')
            || $wordCount < 10;

        // Pecah blok paragraf dan baris/poin dari catatan user secara utuh tanpa memangkas detail
        $blocks = preg_split('/\r?\n\s*\r?\n/', $cleanIsi) ?: [$cleanIsi];
        $lines = [];
        foreach ($blocks as $blk) {
            $subLines = preg_split('/\r\n|\r|\n/', trim($blk)) ?: [];
            foreach ($subLines as $sl) {
                if (trim($sl) !== '') {
                    $lines[] = $sl;
                }
            }
        }
        $poinUtama = [];
        $kendalaTerdeteksi = [];

        $kataKendala = [
            'kendala', 'hambatan', 'masalah', 'kesulitan', 'terlambat', 'rusak',
            'banjir', 'kekeringan', 'sedimentasi', 'dangkal', 'terhambat', 'belum',
            'kurang', 'akses', 'cuaca', 'hujan', 'genangan', 'tersumbat', 'bocor',
        ];

        foreach ($lines as $line) {
            $line = trim(preg_replace('/^[\-\•\*\d\.\)\s]+/', '', trim($line)));
            if ($line === '') {
                continue;
            }
            $formatted = $this->capitalizeSentence($line);
            $lowerLine = mb_strtolower($line, 'UTF-8');

            $isIssue = false;
            foreach ($kataKendala as $k) {
                if (str_contains($lowerLine, $k)) {
                    $isIssue = true;
                    break;
                }
            }

            if ($isIssue && !$isMinimal) {
                $kendalaTerdeteksi[] = $formatted;
            }
            $poinUtama[] = $formatted;
        }

        // Ekstrak angka/metrik penting (hektar, persen, unit, kelompok tani)
        $metrik = [];
        if (preg_match_all('/\b(\d+(?:[.,]\d+)?\s*(?:ha|hektar|hektare|%|persen|unit|paket|poktan|gapoktan|lokasi|desa|kecamatan|meter|km))\b/i', $cleanIsi, $matches)) {
            $metrik = array_values(array_unique($matches[1]));
        }

        return [
            'is_minimal'         => $isMinimal,
            'word_count'         => $wordCount,
            'poin_utama'         => $poinUtama,
            'kendala_terdeteksi' => $kendalaTerdeteksi,
            'metrik'             => $metrik,
        ];
    }

    private function capitalizeSentence(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return '';
        }
        $first = mb_strtoupper(mb_substr($text, 0, 1, 'UTF-8'), 'UTF-8');
        $rest = mb_substr($text, 1, null, 'UTF-8');
        $result = $first . $rest;
        if (!preg_match('/[.!?]$/', $result)) {
            $result .= '.';
        }
        return $result;
    }

    /**
     * Menyusun struktur laporan naskah dinas lengkap menggunakan pengetahuan domain Kementan.
     */
    private function buildLocalReport(array $ctx): array
    {
        $kat = $ctx['kategori'];
        $lokasi = $ctx['tempat_tujuan'];
        $judul = $ctx['judul_kegiatan'];
        $periode = $ctx['periode_fmt'];
        $durasi = $ctx['durasi_text'];
        $unitKerja = $ctx['unit_kerja'];
        $namaList = $ctx['nama_list'];
        $jumlahPelaksana = count($namaList);
        $pelaksanaText = $jumlahPelaksana > 1
            ? 'Tim pelaksana yang terdiri atas ' . $jumlahPelaksana . ' (' . (self::TERBILANG_HARI[$jumlahPelaksana] ?? $jumlahPelaksana) . ') orang'
            : ($jumlahPelaksana === 1 ? 'Pelaksana tugas atas nama ' . $namaList[0] : 'Tim pelaksana');

        $domainContent = $this->getDomainTemplates($kat, $judul, $lokasi, $periode, $durasi, $pelaksanaText, $unitKerja);
        $extracted = $ctx['extracted'];
        $depth = $ctx['gaya_panjang'] ?? 'standar';

        // Ganti penyebutan koordinator spesifik bawaan (PPL/BPP/Poktan/Gapoktan/P3A/Brigade Pangan/UPJA)
        // menjadi redaksi aman apabila tidak muncul pada catatan pengguna (pagar pengaman SPJ)
        $userNotesLower = mb_strtolower($ctx['maksud_raw'] . ' ' . $ctx['isi_raw'], 'UTF-8');
        $sanitizeSpeculative = function ($val) use (&$sanitizeSpeculative, $userNotesLower) {
            if (is_array($val)) {
                return array_map($sanitizeSpeculative, $val);
            }
            $str = (string) $val;
            $replacements = [
                'penyuluh pertanian lapangan (PPL)' => 'petugas teknis terkait setempat',
                'Penyuluh Pertanian Lapangan (PPL)' => 'petugas teknis terkait setempat',
                'Poktan/Gapoktan'                   => 'pihak pengelola dan pemangku kepentingan setempat',
                'P3A/Poktan'                        => 'pengelola teknis dan pihak terkait setempat',
                'Poktan dan P3A'                    => 'pengelola teknis setempat',
                'P3A dan Poktan'                    => 'pengelola teknis setempat',
                'Poktan/UPJA/Brigade Pangan'        => 'pengelola sarana pertanian setempat',
                'Brigade Pangan/UPJA'               => 'pihak pengelola operasional lapangan',
                'Brigade Pangan'                    => 'unit operasional lapangan setempat',
                'kelompok tani/gapoktan'            => 'pihak pelaksana lapangan setempat',
                'kelompok tani/P3A'                 => 'pihak pengelola teknis setempat',
                'kelompok tani (Poktan/Gapoktan)'   => 'pemangku kepentingan terkait setempat',
                'Kelompok Tani/UPJA'                => 'pengelola kegiatan setempat',
                'kelompok tani/UPJA'                => 'pengelola kegiatan setempat',
                'BPP/PPL'                           => 'unit teknis terkait daerah',
                'PPL setempat'                      => 'petugas pendamping daerah setempat',
                'oleh PPL '                         => 'oleh petugas teknis terkait ',
                'bersama PPL'                       => 'bersama petugas teknis daerah',
                'Poktan'                            => 'pengelola kegiatan setempat',
                'Gapoktan'                          => 'pengelola kegiatan setempat',
                'P3A'                               => 'pengelola air setempat',
                'UPJA'                              => 'pengelola alat setempat',
                'PPL'                               => 'petugas teknis daerah',
                'BPP'                               => 'unit teknis daerah',
                'kelompok tani'                     => 'pihak penerima manfaat dan pelaksana setempat',
                'Kelompok Tani'                     => 'pihak penerima manfaat setempat',
                'petani penggarap'                  => 'pihak pelaksana di lokasi kegiatan',
                'petani dan penyuluh setempat'      => 'pihak pelaksana dan instansi terkait setempat',
                'petani penerima'                   => 'pihak penerima manfaat setempat',
                'para petani'                       => 'pihak pemangku kepentingan setempat',
                'petani'                            => 'pelaksana lapangan setempat',
            ];
            foreach ($replacements as $needle => $safe) {
                $needleBase = mb_strtolower(preg_replace('/\s*\(.*?\)/', '', $needle), 'UTF-8');
                if ($needleBase !== '' && !str_contains($userNotesLower, $needleBase)) {
                    $str = str_replace($needle, $safe, $str);
                }
            }
            return $str;
        };
        $domainContent = $sanitizeSpeculative($domainContent);

        // BAB I: Pendahuluan disesuaikan dengan gaya panjang laporan
        $bab1 = $domainContent['pendahuluan'];
        if ($depth === 'ringkas' && count($bab1) > 2) {
            $bab1 = array_slice($bab1, 0, 2);
        } elseif ($depth !== 'ringkas') {
            $bab1[] = "Ruang lingkup penugasan {$judul} di {$lokasi} menjadi instrumen penting untuk menjamin kesesuaian antara perencanaan program di tingkat pusat dengan kesiapan implementasi faktual di daerah. Melalui peninjauan dan koordinasi langsung selama {$durasi}, tim memperoleh gambaran komprehensif mengenai aspek teknis, kesiapan tata kelola, serta kebutuhan sinkronisasi lintas unit kerja sebagai bahan perumusan kebijakan dan pengambilan keputusan pimpinan pada {$unitKerja}.";
            if ($depth === 'lengkap') {
                $bab1[] = "Lebih lanjut, laporan pelaksanaan perjalanan dinas ini disusun secara sistematis mulai dari latar belakang penugasan, maksud dan tujuan, metodologi serta jadwal pelaksanaan, uraian hasil dan temuan lapangan, analisis permasalahan beserta langkah penanganan, hingga kesimpulan dan rekomendasi operasional. Dokumentasi tersebut diharapkan dapat menjadi rujukan akuntabilitas kinerja sekaligus memperkuat kesinambungan pengawalan program pertanian strategis di {$lokasi}.";
            }
        }

        // BAB II: Maksud dan Tujuan
        $bab2Uraian = $domainContent['maksud_uraian'];
        if ($depth !== 'ringkas') {
            $bab2Uraian .= "\n\nSelain pemantauan aspek teknis di lokasi sasaran, penugasan ini juga diarahkan untuk memperkuat sinergi informasi dan akuntabilitas pelaporan antara tim pusat pada {$unitKerja} dengan instansi terkait di {$lokasi}, sehingga setiap langkah percepatan pelaksanaan kegiatan maupun penyempurnaan administrasi dapat ditindaklanjuti secara terukur dan tepat waktu.";
        }

        // BAB III: Waktu, Lokasi, Pelaksana & Metodologi/Alur Pelaksanaan
        $bab3Ringkasan = "Kegiatan {$judul} dilaksanakan selama {$durasi}, bertempat di wilayah {$lokasi}, pada tanggal {$periode}. Pelaksanaan tugas dilakukan oleh {$pelaksanaText} dari lingkungan {$unitKerja} sesuai jadwal dan agenda penugasan yang telah ditetapkan dalam Surat Perjalanan Dinas.";
        if ($depth !== 'ringkas') {
            $bab3Ringkasan .= "\n\nSecara operasional, rangkaian kegiatan dilaksanakan secara bertahap meliputi: (1) tahap persiapan bahan, data awal, dan penyelarasan agenda penugasan sebelum keberangkatan; (2) tahap koordinasi awal serta komunikasi teknis bersama instansi terkait dan pemangku kepentingan di {$lokasi}; (3) tahap pelaksanaan kegiatan inti berupa peninjauan kondisi faktual lapangan, verifikasi kesesuaian teknis/administrasi, serta diskusi pendalaman permasalahan; dan (4) tahap konsolidasi catatan hasil, penyiapan dokumentasi, serta penyusunan kesepakatan tindak lanjut bersama sebelum tim kembali.";
            if ($depth === 'lengkap') {
                $bab3Ringkasan .= "\n\nSelama {$durasi} masa penugasan pada periode {$periode}, pembagian peran di antara pelaksana dijalankan secara terkoordinasi agar pengumpulan informasi teknis, pengamatan kondisi objek kegiatan, konfirmasi kelengkapan dokumen pendukung, dan pendokumentasian lapangan dapat berlangsung efektif, objektif, dan sesuai ketentuan tata naskah dinas Kementerian Pertanian.";
            }
        }

        // Susun BAB IV (Hasil Kegiatan Lapangan) dengan memadukan catatan pengguna + elaborasi domain
        $bab4Paragraf = [];
        if ($extracted['is_minimal']) {
            $bab4Paragraf = $domainContent['hasil_default'];
            if (!empty($ctx['isi_raw']) && mb_strtolower($ctx['isi_raw'], 'UTF-8') !== mb_strtolower($ctx['maksud_raw'], 'UTF-8')) {
                $bab4Paragraf[] = 'Adapun catatan pokok yang terhimpun dari pelaksanaan kegiatan di lapangan meliputi: ' . $this->capitalizeSentence($ctx['isi_raw']);
            }
            if ($depth !== 'ringkas') {
                $bab4Paragraf[] = "Pada aspek tata kelola teknis dan administrasi kegiatan, tim menelaah kesesuaian prosedur pelaksanaan dengan pedoman teknis yang berlaku pada {$unitKerja}. Diskusi mendalam bersama pihak terkait di {$lokasi} difokuskan pada keterpaduan jadwal kerja, kesiapan perangkat pendukung, ketertiban pencatatan progres fisik maupun administrasi, serta langkah antisipatif guna meminimalkan potensi hambatan operasional pada tahapan berikutnya.";
            }
            if ($depth === 'lengkap') {
                $bab4Paragraf[] = "Sebagai penutup rangkaian pelaksanaan inti di {$lokasi}, seluruh catatan hasil peninjauan lapangan, informasi progres pelaksanaan, serta masukan konstruktif dari pemangku kepentingan daerah direkapitulasi secara sistematis. Langkah ini bertujuan memastikan adanya kesamaan pemahaman mengenai prioritas tindak lanjut, pembagian tanggung jawab pemantauan di daerah, serta pemutakhiran data dukung pelaporan kinerja pada {$unitKerja}, Kementerian Pertanian Republik Indonesia.";
            }
        } else {
            // Jika pengguna mengisi uraian/poin detail, masukkan seluruh substansi pengguna secara utuh
            $bab4Paragraf[] = $domainContent['hasil_pembuka'];
            foreach ($extracted['poin_utama'] as $p) {
                $bab4Paragraf[] = $p;
            }
            if (!empty($extracted['metrik'])) {
                $bab4Paragraf[] = 'Berdasarkan pencatatan teknis di lapangan, terdapat beberapa indikator capaian utama yang teridentifikasi, antara lain mencakup ' . implode(', ', $extracted['metrik']) . ', yang selanjutnya menjadi bahan pemutakhiran data dan evaluasi kinerja program pada ' . $unitKerja . '.';
            }
            if ($depth === 'lengkap') {
                $bab4Paragraf[] = "Seluruh temuan faktual tersebut kemudian dikonfirmasi bersama pihak terkait di {$lokasi} guna memastikan keterpaduan tindak lanjut operasional, kelengkapan dokumentasi pertanggungjawaban, dan sinkronisasi pelaporan ke tingkat pusat.";
            }
            $bab4Paragraf[] = $domainContent['hasil_penutup'];
        }

        // Susun BAB V (Evaluasi & Kendala)
        $evaluasiNarasi = $domainContent['evaluasi_narasi'];
        if ($depth !== 'ringkas') {
            $evaluasiNarasi .= "\n\nDari perspektif efektivitas pelaksanaan program, sinergi antara tim pelaksana pusat dan instansi terkait di {$lokasi} memberikan kontribusi signifikan dalam memetakan kondisi faktual secara objektif. Evaluasi menyeluruh menunjukkan bahwa keberlanjutan capaian kegiatan {$judul} sangat ditentukan oleh konsistensi pengawasan mutu di lapangan, kesiapan dukungan operasional daerah, serta ketertiban pemutakhiran data dan pelaporan berkala.";
        }
        if ($depth === 'lengkap') {
            $evaluasiNarasi .= "\n\nSelain itu, diperlukan penguatan mekanisme komunikasi dua arah pasca-penugasan agar setiap dinamika teknis maupun kebutuhan penyesuaian jadwal kerja dapat diidentifikasi sejak dini dan diselesaikan secara kolaboratif sebelum memengaruhi target kinerja tahunan {$unitKerja}.";
        }

        $kendalaList = !empty($extracted['kendala_terdeteksi'])
            ? array_values(array_unique(array_merge($extracted['kendala_terdeteksi'], array_slice($domainContent['kendala'], 0, 2))))
            : $domainContent['kendala'];

        // Susun BAB VI (Kesimpulan & Rekomendasi)
        $kesimpulanText = $domainContent['kesimpulan'];
        if ($depth !== 'ringkas') {
            $kesimpulanText .= "\n\nSecara substansial, seluruh rangkaian koordinasi, peninjauan teknis, dan diskusi tindak lanjut selama {$durasi} di {$lokasi} telah menghasilkan masukan konkret yang bermanfaat bagi penyempurnaan tata kelola, peningkatan kualitas pelaksanaan teknis, serta penguatan sinergi pusat dan daerah dalam menyukseskan target {$unitKerja}.";
        }

        // Nomor dokumen referensi otomatis (jika user belum mengisi nomor surat)
        $kodeKategori = match ($kat) {
            'optimasi_lahan'      => 'OPLAH',
            'irigasi_pompanisasi' => 'IRG',
            'cetak_sawah'         => 'PAT',
            'verifikasi_monev'    => 'MONEV',
            'rakor_bimtek'        => 'RAKOR',
            'alsintan_sarpras'    => 'ALSIN',
            default               => 'LPD',
        };

        return [
            'meta' => [
                'generator'        => 'Smart Report Engine Kementan (Otomatis)',
                'generated_at'     => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
                'kategori'         => $kat,
                'kategori_label'   => $ctx['kategori_label'],
                'kategori_badge'   => $ctx['kategori_badge'],
                'template_laporan' => $ctx['template_laporan'] ?? 'klasik_resmi',
                'gaya_panjang'     => $depth,
                'kode_dokumen'     => $ctx['nomor_surat'] ?: "LPD/{$kodeKategori}/LIP/{$ctx['tahun']}",
                'judul_kegiatan'   => $judul,
                'judul_upper'      => mb_strtoupper($judul, 'UTF-8'),
                'tempat_tujuan'    => $lokasi,
                'tempat_upper'     => mb_strtoupper($lokasi, 'UTF-8'),
                'tanggal_mulai'    => $ctx['tgl_mulai_fmt'],
                'tanggal_selesai'  => $ctx['tgl_selesai_fmt'],
                'periode'          => $periode,
                'durasi_hari'      => $ctx['durasi_hari'],
                'durasi_text'      => $durasi,
                'tanggal_ttd'      => $ctx['tgl_ttd_fmt'],
                'tahun'            => $ctx['tahun'],
                'unit_kerja'       => $unitKerja,
                'pelaksana'        => $namaList,
                'jumlah_pelaksana' => $jumlahPelaksana,
                'metrik_terdeteksi'=> $extracted['metrik'],
            ],
            'bab1_pendahuluan' => $bab1,
            'bab2_maksud_tujuan' => [
                'uraian' => $bab2Uraian,
                'poin'   => $domainContent['tujuan_poin'],
            ],
            'bab3_pelaksanaan' => [
                'ringkasan' => $bab3Ringkasan,
            ],
            'bab4_hasil_kegiatan' => [
                'uraian'       => $bab4Paragraf,
                'poin_capaian' => $domainContent['poin_capaian'],
            ],
            'bab5_evaluasi' => [
                'narasi'           => $evaluasiNarasi,
                'kendala'          => $kendalaList,
                'upaya_penanganan' => $domainContent['upaya_penanganan'],
            ],
            'bab6_kesimpulan_saran' => [
                'kesimpulan'  => $kesimpulanText,
                'rekomendasi' => $domainContent['rekomendasi'],
            ],
            'penutup' => "Demikian laporan perjalanan dinas kegiatan {$judul} di {$lokasi} ini disusun dengan sebenar-benarnya sebagai bentuk pertanggungjawaban pelaksanaan tugas kedinasan serta bahan evaluasi dan pengambilan keputusan bagi pimpinan di lingkungan {$unitKerja}, Kementerian Pertanian Republik Indonesia. Atas perhatian, arahan, dan kerja sama seluruh pihak terkait, diucapkan terima kasih.",
        ];
    }

    /**
     * Basis pengetahuan naskah dinas khusus Kementerian Pertanian (Ditjen Lahan dan Irigasi Pertanian).
     */
    private function getDomainTemplates(
        string $kategori,
        string $judul,
        string $lokasi,
        string $periode,
        string $durasi,
        string $pelaksanaText,
        string $unitKerja
    ): array {
        return match ($kategori) {
            'optimasi_lahan' => [
                'pendahuluan' => [
                    "Dalam rangka mendukung program strategis Kementerian Pertanian Republik Indonesia untuk mempercepat pencapaian swasembada pangan nasional, {$unitKerja} melaksanakan berbagai upaya peningkatan produktivitas dan Indeks Pertanaman (IP) melalui Program Optimasi Lahan (OPLAH). Optimalisasi pemanfaatan lahan pertanian produktif maupun lahan rawa menjadi langkah kunci untuk menjaga ketersediaan pangan nasional secara berkelanjutan.",
                    "Sehubungan dengan hal tersebut, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} melaksanakan perjalanan dinas dalam rangka {$judul} di wilayah {$lokasi}. Kegiatan ini dilaksanakan sebagai bagian dari fungsi pembinaan, koordinasi teknis, dan pengawalan implementasi optimasi lahan agar berjalan tepat lokasi, tepat waktu, serta sesuai spesifikasi teknis yang ditetapkan.",
                ],
                'maksud_uraian' => "Perjalanan dinas ini dimaksudkan untuk melaksanakan {$judul} di wilayah {$lokasi} guna memastikan kesiapan teknis lahan, infrastruktur tata air mikro, serta kelembagaan petani pelaksana berjalan selaras dengan target kinerja {$unitKerja}.",
                'tujuan_poin' => [
                    "Melakukan koordinasi dan sinkronisasi teknis pelaksanaan kegiatan {$judul} bersama Dinas Pertanian daerah dan tim pelaksana lapangan di {$lokasi}.",
                    "Memantau kondisi eksisting lahan, sistem tata air mikro (saluran, tanggul, dan pintu air), serta progres pengolahan lahan oleh kelompok tani/gapoktan.",
                    "Mengidentifikasi potensi kendala teknis maupun administratif di lapangan serta merumuskan langkah percepatan tanam untuk meningkatkan Indeks Pertanaman (IP).",
                    "Menghimpun data dan dokumentasi faktual sebagai bahan pelaporan dan evaluasi pimpinan di Kementerian Pertanian.",
                ],
                'pihak_terkait' => [
                    "Dinas Pertanian Provinsi/Kabupaten di wilayah {$lokasi}",
                    "Koordinator Balai Penyuluhan Pertanian (BPP) dan Penyuluh Pertanian Lapangan (PPL)",
                    "Pengurus Kelompok Tani (Poktan) / Gabungan Kelompok Tani (Gapoktan) penerima manfaat",
                    "Tim Teknis / Pelaksana Konstruksi Tata Air Mikro setempat",
                ],
                'hasil_pembuka' => "Selama pelaksanaan tugas di {$lokasi} pada tanggal {$periode}, tim telah melakukan koordinasi awal dengan instansi pertanian daerah dilanjutkan dengan peninjauan langsung ke lokasi sasaran kegiatan {$judul}. Berdasarkan observasi dan diskusi lapangan, diperoleh hasil pelaksanaan sebagai berikut:",
                'hasil_default' => [
                    "Pada tahap awal pelaksanaan di {$lokasi}, tim melaksanakan rapat koordinasi bersama jajaran Dinas Pertanian setempat dan penyuluh pertanian lapangan (PPL) untuk memetakan progres pelaksanaan {$judul}, kesesuaian data Calon Petani dan Calon Lokasi (CPCL), serta jadwal mobilisasi pelaksanaan pekerjaan fisik di lapangan.",
                    "Selanjutnya dilakukan peninjauan langsung ke hamparan lahan sasaran bersama pengurus Poktan/Gapoktan. Hasil pengamatan menunjukkan bahwa potensi pengembangan lahan di wilayah {$lokasi} sangat mendukung peningkatan Indeks Pertanaman (IP) apabila penataan saluran tata air mikro, normalisasi jaringan, dan kesiapan olah tanah dilaksanakan secara terintegrasi.",
                    "Tim juga melaksanakan diskusi teknis dan pendampingan kepada pengelola lahan terkait pemeliharaan infrastruktur tata air, penjadwalan masa tanam serentak, serta tertib pelaporan progres fisik dan administrasi kegiatan agar selaras dengan pedoman teknis {$unitKerja}, Kementerian Pertanian.",
                ],
                'hasil_penutup' => "Seluruh hasil peninjauan dan kesepakatan tindak lanjut telah dikoordinasikan bersama pihak Dinas Pertanian di {$lokasi} sebagai acuan percepatan penyelesaian kegiatan optimasi lahan pada tahap berikutnya.",
                'poin_capaian' => [
                    "Terlaksananya koordinasi lintas pemangku kepentingan terkait pelaksanaan {$judul} di {$lokasi}.",
                    "Terverifikasinya kondisi lapangan hamparan lahan sasaran beserta kebutuhan perbaikan tata air mikro.",
                    "Tersusunnya catatan evaluasi progres pelaksanaan dan kesepakatan langkah percepatan bersama Dinas Pertanian dan Poktan/Gapoktan.",
                ],
                'evaluasi_narasi' => "Secara umum, pelaksanaan kegiatan {$judul} di wilayah {$lokasi} berjalan dengan baik dan mendapat dukungan penuh dari pemerintah daerah serta kelompok tani setempat. Meski demikian, masih diperlukan pengawalan intensif terhadap dinamika teknis di lapangan agar target luasan tanam dan ketepatan waktu penyelesaian dapat tercapai secara optimal.",
                'kendala' => [
                    "Dinamika kondisi cuaca dan fluktuasi muka air pada sebagian petak lahan yang memengaruhi jadwal pekerjaan fisik maupun olah tanah.",
                    "Keterbatasan aksesibilitas menuju sebagian hamparan lokasi serta kebutuhan sinkronisasi jadwal dukungan alat dan mesin pertanian (alsintan).",
                    "Perlunya percepatan kelengkapan administrasi dan pelaporan progres secara berkala dari tingkat kelompok tani hingga dinas daerah.",
                ],
                'upaya_penanganan' => [
                    "Melakukan penyesuaian jadwal kerja teknis dengan memanfaatkan kondisi cuaca yang kondusif serta memprioritaskan titik saluran air yang kritis.",
                    "Mendorong sinergi antara Dinas Pertanian, BPP/PPL, dan Brigade Pangan/UPJA setempat untuk mendukung percepatan olah tanah dan tanam.",
                    "Meningkatkan pendampingan administrasi pelaporan progres secara terstruktur antara pelaksana daerah dan tim pusat.",
                ],
                'kesimpulan' => "Kegiatan {$judul} di wilayah {$lokasi} pada tanggal {$periode} telah terlaksana dengan baik sesuai rencana tugas. Potensi lahan pertanian di wilayah tersebut sangat strategis untuk mendukung peningkatan produksi dan Indeks Pertanaman (IP) melalui program optimasi lahan Kementerian Pertanian.",
                'rekomendasi' => [
                    "Dinas Pertanian wilayah {$lokasi} diharapkan terus mengawal penyelesaian pekerjaan tata air mikro dan percepatan tanam pada lahan yang telah dioptimasi.",
                    "Diperlukan monitoring berkala dan pemutakhiran laporan progres fisik maupun tanam secara berjenjang ke {$unitKerja}.",
                    "Perlu penguatan peran kelompok tani (Poktan/Gapoktan) dalam operasi dan pemeliharaan jaringan tata air agar manfaat optimasi lahan berkelanjutan.",
                ],
            ],

            'irigasi_pompanisasi' => [
                'pendahuluan' => [
                    "Ketersediaan air irigasi yang andal merupakan faktor penentu utama dalam menjaga stabilitas produksi pangan, khususnya menghadapi anomali iklim dan musim kemarau. Melalui {$unitKerja}, Kementerian Pertanian Republik Indonesia terus mengakselerasi pembangunan dan rehabilitasi jaringan irigasi, perpompaan, perpipaan, serta bangunan konservasi air guna menjamin pasokan air ke lahan pertanian.",
                    "Sebagai bentuk implementasi dan pengawalan program tersebut, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} melaksanakan perjalanan dinas dalam rangka {$judul} di wilayah {$lokasi}. Laporan ini disusun untuk mendokumentasikan hasil peninjauan teknis, evaluasi pemanfaatan prasarana air, serta rencana tindak lanjut di lapangan.",
                ],
                'maksud_uraian' => "Kegiatan perjalanan dinas ini dimaksudkan untuk melaksanakan {$judul} di wilayah {$lokasi} guna memastikan fungsi optimalisasi sarana irigasi dan sumber air pertanian berjalan efektif dalam mengairi lahan sawah sasaran.",
                'tujuan_poin' => [
                    "Melakukan koordinasi teknis dengan Dinas Pertanian setempat terkait pelaksanaan dan pemanfaatan {$judul} di {$lokasi}.",
                    "Meninjau kondisi sumber air, kelayakan teknis jaringan irigasi/perpompaan/perpipaan, serta cakupan luas layanan pengairan lahan sawah.",
                    "Memastikan kesiapan operasional kelompok tani/P3A dalam pengelolaan, pengoperasian, dan pemeliharaan sarana irigasi.",
                    "Menginventarisasi kendala teknis lapangan dan merumuskan rekomendasi penyempurnaan jaringan air pertanian.",
                ],
                'pihak_terkait' => [
                    "Dinas Pertanian dan Instansi Pengelola Sumber Daya Air wilayah {$lokasi}",
                    "Penyuluh Pertanian Lapangan (PPL) dan Petugas Teknis Lapangan",
                    "Perkumpulan Petani Pemakai Air (P3A) dan Kelompok Tani (Poktan) penerima manfaat",
                ],
                'hasil_pembuka' => "Selama pelaksanaan kegiatan {$judul} di {$lokasi} pada tanggal {$periode}, tim telah melakukan verifikasi lapangan terhadap prasarana sumber air dan jaringan distribusi pengairan dengan rincian hasil sebagai berikut:",
                'hasil_default' => [
                    "Tim melaksanakan koordinasi dengan Dinas Pertanian wilayah {$lokasi} guna memperoleh gambaran menyeluruh mengenai sebaran lokasi layanan irigasi/pompanisasi, status pemanfaatan unit/bangunan air, serta kebutuhan dukungan teknis pada daerah sentra padi.",
                    "Peninjauan lapangan dilakukan secara langsung pada titik sumber air dan jaringan saluran distribusi menuju petak sawah petani. Hasil pengamatan mengonfirmasi bahwa dukungan sarana pengairan sangat berperan dalam memperluas areal tanam dan membantu petani menghadapi keterbatasan pasokan air musiman.",
                    "Selain pengecekan teknis, tim memberikan arahan kepada pengurus Poktan dan P3A mengenai tata kelola operasi dan pemeliharaan (O&P) berkala, pengaturan jadwal gilir air yang adil, serta pencatatan luasan lahan yang berhasil terairi secara berkala.",
                ],
                'hasil_penutup' => "Temuan teknis dan catatan kondisi prasarana pengairan di {$lokasi} telah dirangkum bersama dinas setempat sebagai dasar penguatan layanan irigasi pertanian pada periode tanam berjalan.",
                'poin_capaian' => [
                    "Terlaksananya koordinasi dan pemeriksaan teknis langsung terhadap sarana {$judul} di {$lokasi}.",
                    "Teridentifikasinya kapasitas layanan sumber air serta kesiapan operasional kelompok tani/P3A setempat.",
                    "Tersampaikannya pedoman pemeliharaan sarana irigasi dan pelaporan pemanfaatan air secara berkala.",
                ],
                'evaluasi_narasi' => "Secara keseluruhan, pelaksanaan kegiatan {$judul} di {$lokasi} menunjukkan dampak positif terhadap jaminan ketersediaan air pada lahan pertanian sasaran. Evaluasi lapangan menegaskan pentingnya sinkronisasi antara ketersediaan sumber air, kondisi saluran distribusi, dan kesiapan biaya operasional di tingkat kelompok tani.",
                'kendala' => [
                    "Sedimentasi dan kerusakan ringan pada sebagian saluran distribusi tersier yang mengurangi efisiensi aliran air ke petak hilir.",
                    "Fluktuasi debit sumber air pada periode kering serta kebutuhan penyesuaian elevasi/panjang jaringan pipa atau saluran.",
                    "Kebutuhan penguatan manajemen operasional dan pemeliharaan rutin (O&P) di tingkat P3A/Poktan.",
                ],
                'upaya_penanganan' => [
                    "Mendorong gerakan gotong royong pembersihan dan normalisasi saluran tersier bersama P3A dan kelompok tani setempat.",
                    "Menyusun pengaturan pola gilir air dan penyesuaian teknis penempatan unit/jaringan agar jangkauan pengairan lebih merata.",
                    "Melakukan pembinaan berkelanjutan bersama PPL terkait pencatatan kinerja layanan irigasi dan pemeliharaan berkala.",
                ],
                'kesimpulan' => "Pelaksanaan kegiatan {$judul} di wilayah {$lokasi} berjalan lancar dan memberikan kontribusi nyata terhadap penyediaan air irigasi pertanian. Dukungan infrastruktur air yang terkelola dengan baik terbukti mampu meningkatkan ketahanan pertanaman dan produktivitas petani.",
                'rekomendasi' => [
                    "Dinas Pertanian wilayah {$lokasi} perlu mengawal pemanfaatan dan pemeliharaan berkala sarana irigasi/pompanisasi agar berfungsi jangka panjang.",
                    "Pengurus P3A dan Poktan didorong menyusun jadwal pengaturan pembagian air serta iuran pemeliharaan mandiri yang transparan.",
                    "Hasil evaluasi teknis lapangan agar ditindaklanjuti dalam perencanaan peningkatan jaringan irigasi pada tahun anggaran berikutnya.",
                ],
            ],

            'cetak_sawah' => [
                'pendahuluan' => [
                    "Dalam upaya mempercepat terwujudnya swasembada pangan nasional dan mengantisipasi alih fungsi lahan pertanian, Kementerian Pertanian Republik Indonesia melalui {$unitKerja} memprioritaskan program Perluasan Areal Tanam (PAT) dan Cetak Sawah Baru pada wilayah-wilayah potensial.",
                    "Sebagai bagian dari pengawalan program tersebut, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} telah melaksanakan perjalanan dinas dalam rangka {$judul} di wilayah {$lokasi}. Pelaksanaan kegiatan ini bertujuan memastikan tahapan persiapan, pemetaan kesesuaian lahan, hingga percepatan tanam berjalan sesuai target nasional.",
                ],
                'maksud_uraian' => "Perjalanan dinas ini dimaksudkan untuk melaksanakan {$judul} di {$lokasi} dalam rangka mengawal kesiapan lahan, memverifikasi potensi perluasan areal tanam, dan mempercepat realisasi tanam padi secara terukur.",
                'tujuan_poin' => [
                    "Melakukan sinkronisasi target dan realisasi {$judul} bersama Dinas Pertanian dan pemangku kepentingan di {$lokasi}.",
                    "Memverifikasi kondisi biofisik lahan, status legalitas/clear and clean lahan, serta ketersediaan sumber air pendukung.",
                    "Mendorong percepatan pengolahan lahan dan penanaman serentak guna meningkatkan Luas Tambah Tanam (LTT).",
                    "Merumuskan langkah solusi atas kendala teknis di lapangan untuk dilaporkan kepada pimpinan {$unitKerja}.",
                ],
                'pihak_terkait' => [
                    "Dinas Pertanian Provinsi/Kabupaten di wilayah {$lokasi}",
                    "Camat, Kepala Desa/Lurah, dan Penyuluh Pertanian Lapangan (PPL)",
                    "Pengurus Kelompok Tani (Poktan), Gapoktan, dan petani pemilik/penggarap lahan",
                ],
                'hasil_pembuka' => "Berdasarkan rangkaian koordinasi dan peninjauan langsung kegiatan {$judul} di {$lokasi} pada tanggal {$periode}, diperoleh capaian dan temuan lapangan sebagai berikut:",
                'hasil_default' => [
                    "Tim mengadakan pertemuan koordinasi dengan Dinas Pertanian wilayah {$lokasi} guna menelaah perkembangan target perluasan areal tanam/cetak sawah, kesiapan dokumen SID/CPCL, serta keterpaduan dukungan sarana produksi pertanian.",
                    "Kunjungan lapangan dilakukan langsung ke hamparan calon lokasi/areal tanam untuk mengecek topografi, kondisi tutupan lahan, akses jalan usaha tani, serta ketersediaan pasokan air dari sumber terdekat. Secara umum, hamparan lokasi dinilai memiliki potensi baik untuk dikembangkan menjadi areal pertanaman pangan produktif.",
                    "Tim juga berdialog dengan perwakilan petani dan penyuluh setempat guna memastikan komitmen penggarapan lahan pasca-pembukaan/penataan, sekaligus menyepakati rencana percepatan jadwal tanam serta mekanisme pelaporan LTT harian/mingguan.",
                ],
                'hasil_penutup' => "Seluruh data verifikasi hamparan dan rekomendasi teknis telah dikoordinasikan bersama pemerintah daerah setempat guna mempercepat pencapaian target areal tanam di {$lokasi}.",
                'poin_capaian' => [
                    "Terlaksananya koordinasi sinkronisasi target {$judul} di wilayah {$lokasi}.",
                    "Terverifikasinya kondisi fisik lahan, potensi sumber air, dan kesiapan petani penggarap di lokasi sasaran.",
                    "Tersusunnya rencana tindak lanjut percepatan pengolahan tanah dan peningkatan Luas Tambah Tanam (LTT).",
                ],
                'evaluasi_narasi' => "Pelaksanaan kegiatan {$judul} di {$lokasi} berjalan sesuai rencana dengan antusiasme yang baik dari pemerintah daerah dan petani setempat. Namun demikian, keberhasilan jangka panjang membutuhkan keterpaduan antara pembukaan/penataan lahan, dukungan air irigasi, serta ketersediaan benih dan alsintan tepat waktu.",
                'kendala' => [
                    "Variasi kondisi fisik dan tutupan lahan yang memerlukan waktu penataan serta pembersihan lahan secara bertahap.",
                    "Perlunya kepastian dukungan pasokan air dan jalan usaha tani agar seluruh hamparan dapat ditanami tepat musim.",
                    "Kebutuhan sinergi penyediaan benih unggul adaptif lokasi dan alat mesin pertanian pengolahan tanah.",
                ],
                'upaya_penanganan' => [
                    "Menyusun prioritas pengerjaan pada blok lahan yang paling siap secara teknis dan memiliki akses sumber air terdekat.",
                    "Mengintegrasikan dukungan prasarana irigasi, benih, pupuk, dan alsintan melalui koordinasi lintas direktorat serta dinas daerah.",
                    "Melakukan pendampingan intensif oleh PPL sejak tahap penyiapan lahan hingga masa panen pertama.",
                ],
                'kesimpulan' => "Kegiatan {$judul} di wilayah {$lokasi} pada tanggal {$periode} telah terlaksana secara efektif. Lokasi yang ditinjau memiliki potensi strategis untuk berkontribusi pada penambahan areal tanam dan peningkatan produksi beras nasional.",
                'rekomendasi' => [
                    "Pemerintah daerah dan Dinas Pertanian di {$lokasi} agar mengawal aspek legalitas lahan (clean and clear) serta kesiapan petani penggarap.",
                    "Perlu percepatan pemenuhan sarana pendukung irigasi dan alsintan agar lahan segera ditanami pasca-penataan.",
                    "Pelaporan perkembangan Luas Tambah Tanam (LTT) agar diperbarui secara berkala ke {$unitKerja}.",
                ],
            ],

            'verifikasi_monev' => [
                'pendahuluan' => [
                    "Untuk menjamin akuntabilitas, ketepatan sasaran, dan kesesuaian mutu pelaksanaan program pembangunan pertanian, {$unitKerja}, Kementerian Pertanian Republik Indonesia secara berkala melaksanakan kegiatan verifikasi lapangan, monitoring, dan evaluasi (monev) terhadap seluruh program kerja di daerah.",
                    "Sehubungan dengan hal tersebut, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} telah melaksanakan perjalanan dinas dalam rangka {$judul} di wilayah {$lokasi}. Kegiatan ini dilakukan untuk memastikan kesesuaian antara perencanaan teknis, realisasi fisik/administrasi di lapangan, serta manfaat nyata bagi petani.",
                ],
                'maksud_uraian' => "Perjalanan dinas ini dimaksudkan untuk melaksanakan {$judul} di {$lokasi} guna memverifikasi kesesuaian data teknis, menilai progres capaian kegiatan, serta memastikan kepatuhan pelaksanaan terhadap petunjuk teknis yang berlaku.",
                'tujuan_poin' => [
                    "Memverifikasi kelengkapan dokumen perencanaan/CPCL/SID serta kesesuaiannya dengan kondisi faktual di wilayah {$lokasi}.",
                    "Mengevaluasi capaian progres fisik, kualitas pekerjaan, dan ketepatan jadwal pelaksanaan di lapangan.",
                    "Mengidentifikasi potensi risiko, deviasi, atau kendala pelaksanaan secara dini guna perumusan langkah korektif.",
                    "Menyusun berita acara/catatan hasil verifikasi dan rekomendasi tindak lanjut bagi pimpinan.",
                ],
                'pihak_terkait' => [
                    "Pejabat Pembuat Komitmen (PPK) / Tim Teknis Dinas Pertanian wilayah {$lokasi}",
                    "Penyuluh Pertanian Lapangan (PPL) dan pendamping teknis daerah",
                    "Pengurus Kelompok Tani (Poktan) / Gapoktan di lokasi verifikasi",
                ],
                'hasil_pembuka' => "Berdasarkan pelaksanaan {$judul} yang dilakukan secara langsung di {$lokasi} pada tanggal {$periode}, tim telah menghimpun hasil pemeriksaan dokumen dan observasi lapangan sebagai berikut:",
                'hasil_default' => [
                    "Tim melaksanakan verifikasi awal terhadap dokumen administrasi dan data teknis bersama jajaran Dinas Pertanian wilayah {$lokasi}, mencakup kesesuaian daftar kelompok tani, titik koordinat lokasi, serta rencana rincian kegiatan.",
                    "Dilakukan peninjauan lapangan (ground check) secara langsung pada lokasi sasaran untuk mencocokkan kondisi eksisting dengan dokumen perencanaan maupun laporan progres. Secara umum pelaksanaan di lapangan menunjukkan arah yang positif dan selaras dengan tujuan program.",
                    "Tim menyampaikan catatan teknis hasil verifikasi dan evaluasi kepada pengelola kegiatan di daerah serta menekankan pentingnya ketertiban dokumentasi (foto geotagging, laporan berkala, dan pertanggungjawaban administrasi) sesuai ketentuan Kementerian Pertanian.",
                ],
                'hasil_penutup' => "Seluruh catatan temuan dan saran perbaikan hasil monitoring/verifikasi telah dibahas dan disepakati bersama pihak Dinas Pertanian wilayah {$lokasi} untuk segera ditindaklanjuti.",
                'poin_capaian' => [
                    "Terlaksananya verifikasi dokumen dan pengecekan lapangan (ground check) kegiatan {$judul} di {$lokasi}.",
                    "Terpetakannya capaian progres pelaksanaan beserta aspek teknis yang memerlukan percepatan.",
                    "Tersusunnya rekomendasi perbaikan teknis dan administrasi bagi pelaksana kegiatan di daerah.",
                ],
                'evaluasi_narasi' => "Pelaksanaan {$judul} di {$lokasi} berjalan lancar dengan keterbukaan informasi dan dukungan yang baik dari pihak daerah. Evaluasi menunjukkan bahwa pendampingan teknis secara berkala sangat efektif untuk menjaga mutu pekerjaan serta meminimalkan hambatan administratif.",
                'kendala' => [
                    "Masih diperlukannya penyempurnaan kelengkapan dokumen pendukung dan sinkronisasi data spasial/koordinat pada sebagian titik lokasi.",
                    "Jarak tempuh dan sebaran lokasi lapangan yang cukup luas sehingga memerlukan penjadwalan pengawasan yang lebih terstruktur.",
                    "Keterlambatan minor dalam pemutakhiran laporan progres berkala dari pelaksana lapangan ke dinas kabupaten/provinsi.",
                ],
                'upaya_penanganan' => [
                    "Memberikan asistensi langsung mengenai format kelengkapan administrasi dan dokumentasi geotagging sesuai pedoman teknis.",
                    "Menyepakati target waktu pemenuhan kelengkapan data serta mekanisme komunikasi pelaporan yang lebih responsif.",
                    "Melibatkan PPL setempat secara aktif dalam pemantauan rutin mingguan di tingkat desa/kecamatan.",
                ],
                'kesimpulan' => "Kegiatan {$judul} di wilayah {$lokasi} pada tanggal {$periode} telah diselesaikan dengan baik. Hasil verifikasi dan evaluasi lapangan menjadi landasan objektif untuk menjamin ketepatan sasaran, kualitas output, dan akuntabilitas program {$unitKerja}.",
                'rekomendasi' => [
                    "Pelaksana daerah di {$lokasi} agar segera menindaklanjuti catatan perbaikan teknis dan melengkapi dokumen administrasi yang diperlukan.",
                    "Perlu dilakukan pemantauan lanjutan secara berkala guna memastikan seluruh rekomendasi hasil monev telah dipenuhi.",
                    "Hasil verifikasi agar dijadikan bahan pemutakhiran basis data kinerja pada {$unitKerja}, Kementerian Pertanian.",
                ],
            ],

            'rakor_bimtek' => [
                'pendahuluan' => [
                    "Sinergi kebijakan antara pemerintah pusat, pemerintah daerah, dan seluruh pemangku kepentingan pertanian merupakan prasyarat utama dalam menyukseskan program strategis Kementerian Pertanian Republik Indonesia. Melalui forum koordinasi dan peningkatan kapasitas teknis, kesamaan persepsi dan langkah operasional di lapangan dapat terwujud secara efektif.",
                    "Sehubungan dengan hal tersebut, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} melaksanakan perjalanan dinas dalam rangka {$judul} di {$lokasi}. Kegiatan ini menjadi wadah konsolidasi program, penyamaan pedoman teknis, serta perumusan strategi percepatan target di lingkungan {$unitKerja}.",
                ],
                'maksud_uraian' => "Perjalanan dinas ini dimaksudkan untuk menghadiri/melaksanakan {$judul} di {$lokasi} guna memperkuat koordinasi lintas instansi, meningkatkan pemahaman teknis pelaksana, serta menyelaraskan rencana aksi program pertanian.",
                'tujuan_poin' => [
                    "Menyamakan persepsi kebijakan, target kinerja, dan pedoman teknis terkait {$judul} bersama instansi terkait di {$lokasi}.",
                    "Meningkatkan kapasitas SDM pelaksana daerah dalam pengelolaan, pelaksanaan, dan pelaporan kegiatan pertanian.",
                    "Menghimpun masukan, kendala faktual dari daerah, serta menyepakati langkah solusi secara kolaboratif.",
                    "Merumuskan rencana tindak lanjut operasional yang terukur pasca-pertemuan.",
                ],
                'pihak_terkait' => [
                    "Pejabat dan Staf Dinas Pertanian Provinsi/Kabupaten/Kota di wilayah {$lokasi}",
                    "Narasumber, fasilitator teknis, serta perwakilan unit kerja terkait",
                    "Koordinator Penyuluh Pertanian (BPP/PPL) dan perwakilan pemangku kepentingan lokal",
                ],
                'hasil_pembuka' => "Rangkaian kegiatan {$judul} di {$lokasi} pada tanggal {$periode} berlangsung interaktif dan produktif dengan pokok-pokok hasil pembahasan sebagai berikut:",
                'hasil_default' => [
                    "Kegiatan diawali dengan pembukaan dan penyampaian arahan kebijakan strategis terkait percepatan program pembangunan lahan dan irigasi pertanian guna mendukung target ketahanan dan swasembada pangan nasional.",
                    "Sesi pemaparan teknis dan diskusi kelompok membahas mekanisme implementasi di lapangan, tata cara penyiapan dokumen teknis dan administrasi, serta strategi mengatasi hambatan operasional yang sering dihadapi di daerah.",
                    "Melalui forum tanya jawab dan sinkronisasi rencana kerja, peserta dari instansi daerah dan tim pusat menyepakati jadwal percepatan pelaksanaan, pembagian peran pendampingan, serta saluran koordinasi pelaporan progres secara rutin.",
                ],
                'hasil_penutup' => "Seluruh rumusan kesepakatan dan materi hasil {$judul} di {$lokasi} telah didokumentasikan sebagai pedoman tindak lanjut bersama antara pusat dan daerah.",
                'poin_capaian' => [
                    "Terbangunnya kesamaan pemahaman kebijakan dan standar teknis operasional di antara seluruh peserta di {$lokasi}.",
                    "Teridentifikasinya isu-isu strategis daerah beserta kesepakatan pola penyelesaiannya secara sinergis.",
                    "Tersusunnya rencana tindak lanjut dan mekanisme pelaporan berkala pasca-kegiatan.",
                ],
                'evaluasi_narasi' => "Pelaksanaan {$judul} di {$lokasi} berjalan sangat tertib, partisipatif, dan mencapai tujuan yang diharapkan. Antusiasme peserta mencerminkan kuatnya komitmen daerah untuk mendukung keberhasilan program Kementerian Pertanian.",
                'kendala' => [
                    "Perbedaan tingkat pemahaman teknis dan ketersediaan data dukung di beberapa satuan kerja daerah.",
                    "Keterbatasan waktu sesi diskusi mendalam untuk membahas seluruh kasus teknis spesifik per wilayah.",
                ],
                'upaya_penanganan' => [
                    "Menyediakan bahan paparan, pedoman teknis, dan kanal konsultasi lanjutan secara daring agar komunikasi tetap berjalan pasca-kegiatan.",
                    "Menjadwalkan pendampingan teknis lanjutan secara khusus bagi wilayah yang membutuhkan asistensi intensif.",
                ],
                'kesimpulan' => "Kegiatan {$judul} di {$lokasi} pada tanggal {$periode} telah terlaksana dengan baik dan menghasilkan kesepakatan operasional yang konstruktif bagi percepatan pelaksanaan program {$unitKerja}, Kementerian Pertanian.",
                'rekomendasi' => [
                    "Instansi peserta di wilayah {$lokasi} diharapkan segera menindaklanjuti hasil kesepakatan ke dalam rencana aksi lapangan.",
                    "Materi dan pedoman teknis hasil pertemuan perlu segera disosialisasikan hingga tingkat penyuluh lapangan dan kelompok tani.",
                    "Koordinasi lanjutan agar terus dijaga melalui pemantauan progres secara berkala.",
                ],
            ],

            'alsintan_sarpras' => [
                'pendahuluan' => [
                    "Modernisasi pertanian melalui dukungan alat dan mesin pertanian (alsintan) serta sarana produksi pertanian yang tepat guna merupakan pilar penting dalam meningkatkan efisiensi usaha tani dan percepatan olah tanah. {$unitKerja}, Kementerian Pertanian Republik Indonesia terus mendorong optimalisasi pemanfaatan sarana prasarana tersebut bagi kelompok tani dan Brigade Pangan.",
                    "Sehubungan dengan hal itu, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} melaksanakan perjalanan dinas dalam rangka {$judul} di wilayah {$lokasi} untuk memastikan penyaluran, kesiapan operasional, dan pemanfaatan sarana pertanian berjalan tepat sasaran.",
                ],
                'maksud_uraian' => "Perjalanan dinas ini dimaksudkan untuk melaksanakan {$judul} di {$lokasi} guna memastikan dukungan sarana dan prasarana pertanian dimanfaatkan secara optimal, akuntabel, dan berdampak langsung pada percepatan tanam petani.",
                'tujuan_poin' => [
                    "Melakukan koordinasi dengan Dinas Pertanian wilayah {$lokasi} terkait pengelolaan dan pemanfaatan sarana pertanian.",
                    "Memeriksa kondisi fisik, kelayakan operasional, dan penempatan unit alsintan/sarana di kelompok tani atau UPJA/Brigade Pangan.",
                    "Memastikan tata kelola pemanfaatan, perawatan berkala, dan pencatatan kinerja layanan kepada petani berjalan tertib.",
                ],
                'pihak_terkait' => [
                    "Dinas Pertanian Provinsi/Kabupaten wilayah {$lokasi}",
                    "Pengelola UPJA / Brigade Pangan dan Penyuluh Pertanian Lapangan (PPL)",
                    "Pengurus Kelompok Tani (Poktan) / Gapoktan penerima manfaat",
                ],
                'hasil_pembuka' => "Berdasarkan koordinasi dan pengecekan langsung di lapangan terkait {$judul} di wilayah {$lokasi} pada tanggal {$periode}, diperoleh hasil sebagai berikut:",
                'hasil_default' => [
                    "Tim melakukan koordinasi bersama Dinas Pertanian wilayah {$lokasi} untuk mengecek data sebaran, status penerimaan, serta mekanisme pemanfaatan sarana pertanian oleh kelompok penerima manfaat.",
                    "Dilakukan peninjauan langsung ke lokasi penyimpanan dan area operasional guna memeriksa kondisi fisik, kesiapan operator, serta efektivitas penggunaan sarana pada kegiatan pengolahan lahan dan pertanaman.",
                    "Tim memberikan arahan kepada pengurus Poktan/UPJA/Brigade Pangan mengenai pentingnya perawatan rutin, pencatatan luas layanan garapan, serta pemanfaatan secara kolektif agar menjangkau lebih banyak petani di sekitar lokasi.",
                ],
                'hasil_penutup' => "Hasil pengecekan lapangan telah disampaikan kepada Dinas Pertanian di {$lokasi} untuk mendukung pengawasan dan optimalisasi pemanfaatan sarana pertanian secara berkelanjutan.",
                'poin_capaian' => [
                    "Terlaksananya pengecekan langsung kondisi dan pemanfaatan sarana pada kegiatan {$judul} di {$lokasi}.",
                    "Terverifikasinya kesiapan kelembagaan pengelola (Poktan/UPJA/Brigade Pangan) di lapangan.",
                    "Tersampaikannya arahan tata kelola operasional dan pemeliharaan berkala sarana pertanian.",
                ],
                'evaluasi_narasi' => "Pemanfaatan sarana pertanian dalam kegiatan {$judul} di {$lokasi} secara umum berjalan baik dan sangat membantu petani dalam mempercepat pengolahan lahan serta menekan biaya produksi.",
                'kendala' => [
                    "Kebutuhan peningkatan keterampilan teknis operator dalam perawatan preventif peralatan.",
                    "Perlunya penjadwalan mobilisasi peralatan yang lebih terkoordinasi pada puncak musim tanam.",
                ],
                'upaya_penanganan' => [
                    "Mendorong pembinaan rutin bagi operator dan pengelola UPJA/Poktan oleh Dinas Pertanian dan PPL setempat.",
                    "Menyusun jadwal pemakaian kolektif antar-hamparan kelompok tani agar utilisasi alat maksimal.",
                ],
                'kesimpulan' => "Kegiatan {$judul} di wilayah {$lokasi} telah terlaksana dengan baik dan mendukung percepatan modernisasi serta efisiensi usaha tani dalam rangka peningkatan produksi pangan nasional.",
                'rekomendasi' => [
                    "Pengelola di tingkat kelompok tani/UPJA diharapkan menerapkan pencatatan operasional dan perawatan rutin secara disiplin.",
                    "Dinas Pertanian wilayah {$lokasi} agar melakukan pemantauan berkala terhadap utilisasi sarana di lapangan.",
                ],
            ],

            default => [
                'pendahuluan' => [
                    "Dalam rangka mendukung pelaksanaan tugas pokok dan fungsi {$unitKerja}, Kementerian Pertanian Republik Indonesia untuk mewujudkan ketahanan pangan dan pembangunan pertanian yang maju, mandiri, dan modern, diperlukan koordinasi serta pengawalan kegiatan secara langsung di daerah.",
                    "Sehubungan dengan hal tersebut, pada tanggal {$periode} ({$durasi}), {$pelaksanaText} telah melaksanakan perjalanan dinas dalam rangka {$judul} di wilayah {$lokasi}. Laporan ini disusun sebagai bentuk pertanggungjawaban pelaksanaan tugas kedinasan sekaligus bahan evaluasi bagi pimpinan.",
                ],
                'maksud_uraian' => "Perjalanan dinas ini dimaksudkan untuk melaksanakan {$judul} di wilayah {$lokasi} guna memastikan koordinasi, pelaksanaan teknis, serta pencapaian sasaran program {$unitKerja} berjalan efektif dan tepat sasaran.",
                'tujuan_poin' => [
                    "Melakukan koordinasi dan komunikasi kerja dengan instansi terkait di wilayah {$lokasi} sehubungan dengan pelaksanaan {$judul}.",
                    "Meninjau perkembangan pelaksanaan kegiatan secara faktual di lapangan serta mengidentifikasi kebutuhan dukungan teknis.",
                    "Menghimpun informasi, data dukung, dan masukan dari para pemangku kepentingan sebagai bahan evaluasi dan tindak lanjut.",
                ],
                'pihak_terkait' => [
                    "Dinas Pertanian / Instansi terkait di wilayah {$lokasi}",
                    "Petugas teknis dan Penyuluh Pertanian Lapangan (PPL)",
                    "Perwakilan Kelompok Tani / pemangku kepentingan setempat",
                ],
                'hasil_pembuka' => "Selama pelaksanaan perjalanan dinas {$judul} di {$lokasi} pada tanggal {$periode}, tim telah melaksanakan rangkaian koordinasi dan kegiatan lapangan dengan hasil sebagai berikut:",
                'hasil_default' => [
                    "Tim melaksanakan pertemuan koordinasi bersama jajaran instansi pertanian dan pemangku kepentingan terkait di wilayah {$lokasi} guna membahas ruang lingkup pelaksanaan {$judul}, kesiapan sumber daya, serta kesesuaiannya dengan target program Kementerian Pertanian.",
                    "Selanjutnya dilaksanakan peninjauan langsung dan pengumpulan data faktual di lokasi kegiatan untuk menilai kondisi aktual, mengidentifikasi perkembangan capaian, serta memastikan keselarasan pelaksanaan dengan ketentuan teknis yang berlaku.",
                    "Melalui diskusi kerja bersama pihak terkait di daerah, telah dirumuskan sejumlah langkah penguatan koordinasi dan kesepakatan tindak lanjut guna mendukung kelancaran pencapaian target kinerja pada tahap berikutnya.",
                ],
                'hasil_penutup' => "Seluruh rangkaian kegiatan di {$lokasi} telah terdokumentasi dengan baik dan dikoordinasikan bersama pihak terkait sebagai bahan tindak lanjut.",
                'poin_capaian' => [
                    "Terlaksananya koordinasi dan seluruh agenda pokok {$judul} di wilayah {$lokasi} sesuai jadwal.",
                    "Terhimpunnya data lapangan dan masukan konstruktif dari instansi serta pemangku kepentingan daerah.",
                    "Tersusunnya rumusan langkah tindak lanjut guna memperkuat pelaksanaan program {$unitKerja}.",
                ],
                'evaluasi_narasi' => "Secara keseluruhan, pelaksanaan kegiatan {$judul} di {$lokasi} berjalan lancar, tertib, dan mendapat respons positif dari seluruh pihak terkait. Sinergi antara pusat dan daerah menjadi faktor kunci keberhasilan pencapaian target kegiatan.",
                'kendala' => [
                    "Dinamika kondisi lapangan dan jadwal koordinasi antar-unit terkait yang memerlukan penyesuaian teknis secara fleksibel.",
                    "Perlunya pemutakhiran data dan komunikasi pelaporan secara berkelanjutan pasca-kegiatan.",
                ],
                'upaya_penanganan' => [
                    "Menjaga komunikasi aktif dan responsif bersama narahubung di Dinas Pertanian/instansi wilayah {$lokasi}.",
                    "Menyusun kesepakatan jadwal tindak lanjut yang jelas agar setiap catatan evaluasi dapat segera diselesaikan.",
                ],
                'kesimpulan' => "Pelaksanaan perjalanan dinas {$judul} di wilayah {$lokasi} pada tanggal {$periode} telah berjalan dengan baik dan memberikan kontribusi positif terhadap pencapaian sasaran tugas {$unitKerja}, Kementerian Pertanian Republik Indonesia.",
                'rekomendasi' => [
                    "Diperlukan tindak lanjut terukur terhadap seluruh catatan hasil koordinasi dan peninjauan lapangan bersama pihak terkait di {$lokasi}.",
                    "Monitoring dan komunikasi lintas unit kerja agar terus dipertahankan guna memastikan keberlanjutan hasil kegiatan.",
                ],
            ],
        };
    }

    /**
     * Menulis ulang narasi laporan secara dinamis menggunakan Gemini Free Tier (Google AI Studio).
     * Otomatis mencoba fallback antar model gratis aktif (gemini-3.5-flash-lite -> gemini-3.8-flash -> gemini-flash-lite-latest -> gemini-flash-latest).
     * Jika key kosong / invalid / rate-limit / offline, mengembalikan null sehingga langsung fallback mulus ke Mesin Lokal PHP.
     */
    private function tryEnhanceWithGemini(string $apiKey, array $baseReport, array $rawInput): ?array
    {
        if ((int) Cache::get('gemini_api_backoff_until', 0) > time()) {
            return null;
        }

        $primaryModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
        $modelsToTry = array_values(array_unique([
            $primaryModel,
            'gemini-flash-lite-latest',
        ]));

        $meta = $baseReport['meta'];
        $depthKode = $meta['gaya_panjang'] ?? 'standar';
        $pelaksanaStr = !empty($meta['pelaksana']) ? implode(', ', $meta['pelaksana']) : '-';
        $catatanLapangan = trim((string) ($rawInput['isi_laporan'] ?? ''));

        $panduanPanjang = match ($depthKode) {
            'ringkas' => "TARGET GAYA PENULISAN: RINGKAS & PADAT (target ±500–700 kata total).\n"
                . "- Tulis 2–3 kalimat padat dan jelas pada setiap paragraf, langsung menuju substansi utama kegiatan tanpa bertele-tele.\n"
                . "- Struktur proporsional: BAB I (1–2 paragraf), BAB II (1 paragraf + 3 poin tujuan), BAB III (1 paragraf jadwal & alur), BAB IV (2–3 paragraf uraian hasil atau lebih jika catatan user rinci + 3 poin capaian), BAB V (1 paragraf analisis + 2–3 kendala & upaya), BAB VI (1 paragraf kesimpulan + 2–3 rekomendasi).",
            'lengkap' => "TARGET GAYA PENULISAN: LENGKAP & MENDALAM (target ±1.400–2.000+ kata total, setara naskah SPJ komprehensif 4–6 halaman A4).\n"
                . "- WAJIB menulis uraian naskah dinas yang kaya, komprehensif, dan analitis (BUKAN 1–2 kalimat pendek). Setiap paragraf wajib berisi minimal 5–7 kalimat formal (±90–130 kata per paragraf).\n"
                . "- BAB I (Pendahuluan): 3 paragraf utuh (latar belakang kebijakan ketahanan/swasembada pangan Kementan & DLIP, urgensi topik di {$meta['tempat_tujuan']}, serta keterkaitan penugasan).\n"
                . "- BAB II (Maksud & Tujuan): uraian 2 paragraf mendalam (dipisah `\\n\\n`) + 4–5 poin tujuan operasional.\n"
                . "- BAB III (Pelaksanaan): 2–3 paragraf (dipisah `\\n\\n`) mencakup informasi waktu/lokasi/pelaksana dan uraian tahapan/metodologi pelaksanaan selama {$meta['durasi_text']} secara berjenjang.\n"
                . "- BAB IV (Hasil Kegiatan): `uraian` minimal 6–8 paragraf (atau lebih banyak lagi apabila catatan user panjang) yang disusun sistematis per tahapan/hari kegiatan (Koordinasi Awal & Penyelarasan Data, Uraian Kondisi & Pengamatan Teknis, Evaluasi Tata Kelola & Administrasi, serta Konsolidasi Rencana Tindak Lanjut), disertai 5–6 `poin_capaian`.\n"
                . "- BAB V (Evaluasi): `narasi` 2–3 paragraf analisis evaluatif (dipisah `\\n\\n`) + 4–5 `kendala` operasional + 4–5 `upaya_penanganan` konkret.\n"
                . "- BAB VI (Kesimpulan & Saran): `kesimpulan` 2 paragraf menyeluruh (dipisah `\\n\\n`) + 4–5 `rekomendasi` terukur.\n"
                . "- Penutup: 1 paragraf resmi yang utuh (3–4 kalimat).",
            default => "TARGET GAYA PENULISAN: STANDAR RESMI MENDALAM (target ±950–1.350 kata total, ideal untuk SPJ dinas).\n"
                . "- WAJIB menulis uraian yang jelas, informatif, dan menjelaskan secara runtut (HINDARI paragraf pendek 1–2 kalimat!). Setiap paragraf wajib terdiri atas minimal 4–6 kalimat formal (sekitar 70–110 kata per paragraf).\n"
                . "- BAB I (Pendahuluan): 2–3 paragraf berbobot mengenai konteks kebijakan strategis Kementan/DLIP, urgensi kegiatan {$meta['judul_kegiatan']} di {$meta['tempat_tujuan']}, dan dasar penugasan.\n"
                . "- BAB II (Maksud & Tujuan): `uraian` 1–2 paragraf (jika 2 paragraf pisahkan dengan `\\n\\n`) + 4–5 poin tujuan yang relevan dan operasional.\n"
                . "- BAB III (Pelaksanaan): `ringkasan` 2 paragraf (pisahkan `\\n\\n`): paragraf 1 menjelaskan jadwal, lokasi, dan pelaksana; paragraf 2 menjelaskan alur/tahapan pelaksanaan tugas selama {$meta['durasi_text']} (persiapan, koordinasi, pelaksanaan inti, penyusunan hasil).\n"
                . "- BAB IV (Hasil Kegiatan): `uraian` minimal 4–6 paragraf yang runtut per tahapan (Tahap Koordinasi Awal, Hasil Peninjauan/Pembahasan Teknis, Pembahasan Tata Kelola & Administrasi, serta Sinkronisasi Tindak Lanjut) — atau lebih banyak lagi jika catatan lapangan user panjang/detail — plus 4–5 `poin_capaian`.\n"
                . "- BAB V (Evaluasi): `narasi` 2 paragraf analisis evaluatif (pisahkan `\\n\\n`) + 3–4 `kendala` realistis + 3–4 `upaya_penanganan` konkret.\n"
                . "- BAB VI (Kesimpulan & Saran): `kesimpulan` 1–2 paragraf menyeluruh (pisahkan `\\n\\n` bila 2 paragraf) + 3–4 `rekomendasi` operasional.\n"
                . "- Penutup: 1 paragraf penutup resmi yang lengkap (3–4 kalimat).",
        };

        $prompt = "Anda adalah pejabat fungsional penyusun naskah dinas resmi di {$meta['unit_kerja']}, Kementerian Pertanian Republik Indonesia.\n"
            . "Tugas Anda adalah menyusun Laporan Perjalanan Dinas yang resmi, berbobot, menjelaskan secara runtut, natural, dan unik (tidak kaku/tidak terkesan copy-paste).\n\n"
            . "DATA PERJALANAN DINAS:\n"
            . "- Judul / Maksud Kegiatan : {$meta['judul_kegiatan']}\n"
            . "- Bidang / Kategori       : {$meta['kategori_label']}\n"
            . "- Lokasi Tujuan           : {$meta['tempat_tujuan']}\n"
            . "- Waktu & Durasi          : {$meta['periode']} ({$meta['durasi_text']})\n"
            . "- Pelaksana               : {$pelaksanaStr}\n"
            . "- Catatan Lapangan User   : " . ($catatanLapangan !== '' ? $catatanLapangan : '(singkat/tidak ada catatan tambahan)') . "\n\n"
            . $panduanPanjang . "\n\n"
            . "ATURAN KEAMANAN DATA & SPJ (WAJIB DIPATUHI):\n"
            . "1. Pertahankan 100% fakta dari data di atas dan Catatan Lapangan User. JANGAN mengarang angka luas (ha), panjang (meter/km), jumlah unit, persentase, nama orang, atau nama desa/kecamatan fiktif yang tidak ada pada input.\n"
            . "2. JANGAN menyebutkan pihak/instansi koordinator spesifik (seperti BPP, PPL, Poktan, Gapoktan, P3A, Brigade Pangan, UPJA, atau Tim Konstruksi) kecuali disebutkan secara eksplisit pada Catatan Lapangan User. Gunakan redaksi umum yang aman seperti 'instansi pertanian daerah terkait' atau 'pihak terkait setempat'.\n"
            . "3. Bila Catatan Lapangan User singkat (misalnya hanya 1 frasa), tetap perpanjang dan perdalam narasi secara sah melalui elaborasi konteks kebijakan Kementan/DLIP, alur kerja kedinasan selama {$meta['durasi_text']}, aspek teknis kualitatif yang relevan dengan topik '{$meta['judul_kegiatan']}', dan analisis tindak lanjut — BUKAN dengan mengarang fakta angka.\n"
            . "4. Sebaliknya, bila Catatan Lapangan User panjang atau sangat rinci, tidak ada batas maksimal paragraf: jabarkan seluruh temuan dan detail dari catatan tersebut secara utuh.\n"
            . "5. Kembalikan HANYA JSON valid dengan struktur kunci persis seperti referensi berikut:\n"
            . json_encode([
                'bab1_pendahuluan'      => ['paragraf 1...', 'paragraf 2...'],
                'bab2_maksud_tujuan'    => ['uraian' => 'paragraf uraian...', 'poin' => ['poin 1', 'poin 2']],
                'bab3_pelaksanaan'      => ['ringkasan' => "paragraf 1...\n\nparagraf 2..."],
                'bab4_hasil_kegiatan'   => ['uraian' => ['paragraf 1...', 'paragraf 2...', 'paragraf 3...', 'paragraf 4...'], 'poin_capaian' => ['capaian 1', 'capaian 2']],
                'bab5_evaluasi'         => ['narasi' => "paragraf 1...\n\nparagraf 2...", 'kendala' => ['kendala 1'], 'upaya_penanganan' => ['upaya 1']],
                'bab6_kesimpulan_saran' => ['kesimpulan' => 'paragraf kesimpulan...', 'rekomendasi' => ['saran 1', 'saran 2']],
                'penutup'               => 'paragraf penutup resmi...',
            ], JSON_UNESCAPED_UNICODE);

        $verifySsl = (bool) config('services.gemini.verify_ssl', true);

        foreach ($modelsToTry as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

                $http = Http::connectTimeout(4)
                    ->timeout(12)
                    ->acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey]);

                if (!$verifySsl) {
                    $http = $http->withoutVerifying();
                }

                $response = $http->post($url, [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature'      => 0.78,
                        'maxOutputTokens'  => 8192,
                    ],
                ]);

                if (!$response->successful()) {
                    $status = $response->status();
                    if (in_array($status, [429, 503], true)) {
                        Cache::put('gemini_api_backoff_until', time() + 120, 120);
                    }
                    Log::warning("Gemini API ({$model}) HTTP {$status}: " . Str::limit($response->body(), 250));
                    continue;
                }

                $text = (string) $response->json('candidates.0.content.parts.0.text', '');
                $cleanJson = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)));
                $decoded = json_decode($cleanJson, true);

                // Normalisasi fleksibel: terima string maupun array untuk seluruh field paragraf
                $joinIfArray = fn ($v) => is_array($v)
                    ? implode("\n\n", array_filter(array_map('trim', $v)))
                    : trim((string) $v);

                if (is_array($decoded)) {
                    if (isset($decoded['bab1_pendahuluan']) && is_string($decoded['bab1_pendahuluan'])) {
                        $decoded['bab1_pendahuluan'] = array_values(array_filter(array_map('trim', preg_split('/\r?\n\s*\r?\n|\r?\n/', $decoded['bab1_pendahuluan']))));
                    }
                    if (isset($decoded['bab2_maksud_tujuan']['uraian'])) {
                        $decoded['bab2_maksud_tujuan']['uraian'] = $joinIfArray($decoded['bab2_maksud_tujuan']['uraian']);
                    }
                    if (isset($decoded['bab3_pelaksanaan']['ringkasan'])) {
                        $decoded['bab3_pelaksanaan']['ringkasan'] = $joinIfArray($decoded['bab3_pelaksanaan']['ringkasan']);
                    }
                    if (isset($decoded['bab4_hasil_kegiatan']['uraian']) && is_string($decoded['bab4_hasil_kegiatan']['uraian'])) {
                        $decoded['bab4_hasil_kegiatan']['uraian'] = array_values(array_filter(array_map('trim', preg_split('/\r?\n\s*\r?\n|\r?\n/', $decoded['bab4_hasil_kegiatan']['uraian']))));
                    }
                    if (isset($decoded['bab5_evaluasi']['narasi'])) {
                        $decoded['bab5_evaluasi']['narasi'] = $joinIfArray($decoded['bab5_evaluasi']['narasi']);
                    }
                    if (isset($decoded['bab6_kesimpulan_saran']['kesimpulan'])) {
                        $decoded['bab6_kesimpulan_saran']['kesimpulan'] = $joinIfArray($decoded['bab6_kesimpulan_saran']['kesimpulan']);
                    }
                    if (isset($decoded['penutup'])) {
                        $decoded['penutup'] = $joinIfArray($decoded['penutup']);
                    }
                }

                if (
                    !is_array($decoded)
                    || empty($decoded['bab1_pendahuluan']) || !is_array($decoded['bab1_pendahuluan'])
                    || empty($decoded['bab4_hasil_kegiatan']['uraian']) || !is_array($decoded['bab4_hasil_kegiatan']['uraian'])
                    || empty($decoded['penutup'])
                ) {
                    Log::warning("Gemini API ({$model}) returned incomplete JSON structure, trying next fallback.");
                    continue;
                }

                $merged = $baseReport;
                foreach (['bab1_pendahuluan', 'bab2_maksud_tujuan', 'bab3_pelaksanaan', 'bab4_hasil_kegiatan', 'bab5_evaluasi', 'bab6_kesimpulan_saran', 'penutup'] as $key) {
                    if (!empty($decoded[$key])) {
                        $merged[$key] = $decoded[$key];
                    }
                }
                // Pastikan tidak pernah memunculkan daftar pihak_terkait spekulatif
                unset($merged['bab3_pelaksanaan']['pihak_terkait']);

                $merged['meta']['generator'] = "Gemini AI ({$model})";
                return $merged;
            } catch (\Throwable $e) {
                Cache::put('gemini_api_backoff_until', time() + 120, 120);
                Log::warning("Gemini API ({$model}) error: " . $e->getMessage());
            }
        }

        return null;
    }
}

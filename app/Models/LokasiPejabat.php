<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class LokasiPejabat extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'lokasi_pejabat';
    protected $primaryKey = '_id';

    protected $guarded = [];

    private static $memoAll = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$memoAll = null);
        static::deleted(fn () => static::$memoAll = null);
    }

    /**
     * Ambil seluruh data lokasi & penanggung jawab daerah, urut abjad berdasarkan lokasi.
     * Menambahkan 1 contoh bawaan dari format SPD resmi jika collection masih kosong.
     */
    public static function ensureAndAll()
    {
        if (static::$memoAll !== null) {
            return static::$memoAll;
        }

        $rows = static::orderBy('has_pejabat', 'desc')->orderBy('lokasi', 'asc')->get();
        if ($rows->isEmpty()) {
            static::firstOrCreate(
                ['lokasi' => 'Banjarmasin, Kalimantan Selatan'],
                [
                    'lokasi'       => 'Banjarmasin, Kalimantan Selatan',
                    'nama_pejabat' => 'Witnu Susanto, S.P.',
                    'nip'          => '197502282007011001',
                    'jabatan'      => 'Kepala Seksi Serealia',
                    'instansi'     => 'Dinas Pertanian Provinsi Kalimantan Selatan',
                ]
            );
            $rows = static::orderBy('has_pejabat', 'desc')->orderBy('lokasi', 'asc')->get();
        }

        return static::$memoAll = $rows;
    }

    /**
     * Pencocokan cerdas lokasi tujuan:
     * 1. Exact match (case-insensitive)
     * 2. Partial match terpanjang — memprioritaskan daerah yang sudah memiliki data pejabat!
     */
    public static function findByLokasi(string $tempatTujuan): ?self
    {
        $needle = mb_strtolower(trim($tempatTujuan), 'UTF-8');
        if ($needle === '' || $needle === '-') {
            return null;
        }

        $all = static::ensureAndAll();

        // 1. Cocok persis (case-insensitive)
        foreach ($all as $item) {
            if (mb_strtolower(trim((string) $item->lokasi), 'UTF-8') === $needle) {
                return $item;
            }
        }

        // 2. Cocok sebagian (prioritas besar untuk daerah yang sudah punya pejabat)
        $best = null;
        $bestScore = 0;

        foreach ($all as $item) {
            $loc = mb_strtolower(trim((string) $item->lokasi), 'UTF-8');
            if ($loc === '') {
                continue;
            }

            $hasPejabatBonus = trim((string) ($item->nama_pejabat ?? '')) !== '' ? 1000 : 0;
            $firstSegment = trim(explode(',', $loc)[0]);

            if ($firstSegment === $needle) {
                // Cocok persis nama kota/kabupaten sebelum koma (mis. "Bandung" -> "Bandung, Jawa Barat")
                $score = $hasPejabatBonus + 600;
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $item;
                }
            } elseif (str_contains($needle, $loc) || str_contains($loc, $needle)) {
                $score = $hasPejabatBonus + 200 - abs(mb_strlen($loc, 'UTF-8') - mb_strlen($needle, 'UTF-8'));
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $item;
                }
            } else {
                foreach (array_map('trim', explode(',', $loc)) as $seg) {
                    if (mb_strlen($seg, 'UTF-8') >= 4 && str_contains($needle, $seg)) {
                        $score = $hasPejabatBonus + mb_strlen($seg, 'UTF-8');
                        if ($score > $bestScore) {
                            $bestScore = $score;
                            $best = $item;
                        }
                    }
                }
            }
        }

        return $best;
    }
}

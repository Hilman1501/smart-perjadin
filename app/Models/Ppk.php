<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Ppk extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'ppk';
    protected $primaryKey = '_id';

    protected $guarded = [];

    private static $memoAll = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$memoAll = null);
        static::deleted(fn () => static::$memoAll = null);
    }

    /**
     * Daftar PPK bawaan yang otomatis di-seed jika collection ppk masih kosong.
     */
    public static function defaultList(): array
    {
        return [
            [
                'kode'       => 'parwoto',
                'nama'       => 'Parwoto, S.Sos.',
                'nip'        => '197507172001121001',
                'jabatan'    => 'Sekretariat Direktorat Jenderal Lahan dan Irigasi Pertanian',
                'is_default' => true,
            ],
            [
                'kode'       => 'emir',
                'nama'       => 'Emir Kartarajasa, ST, MT',
                'nip'        => '197210302005011001',
                'jabatan'    => 'Direktorat Jenderal Lahan dan Irigasi Pertanian',
                'is_default' => false,
            ],
        ];
    }

    /**
     * Pastikan PPK bawaan selalu tersedia di MongoDB (laporan_dinas.ppk), lalu kembalikan semua daftar PPK.
     */
    public static function ensureAndAll()
    {
        if (static::$memoAll !== null) {
            return static::$memoAll;
        }

        $rows = static::orderBy('is_default', 'desc')->orderBy('nama', 'asc')->get();
        if ($rows->isEmpty()) {
            foreach (static::defaultList() as $item) {
                static::firstOrCreate(['kode' => $item['kode']], $item);
            }
            $rows = static::orderBy('is_default', 'desc')->orderBy('nama', 'asc')->get();
        }

        return static::$memoAll = $rows;
    }

    /**
     * Ambil PPK default (Parwoto, S.Sos.).
     */
    public static function getDefault(): self
    {
        $all = static::ensureAndAll();
        return $all->firstWhere('is_default', true) ?? $all->first();
    }
}

<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Pelaksana extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'pelaksana';
    protected $primaryKey = '_id';

    protected $guarded = [];

    private static $memoOrdered = null;
    private static $memoLookupMap = null;

    protected static function booted(): void
    {
        static::saved(function () {
            static::$memoOrdered = null;
            static::$memoLookupMap = null;
        });
        static::deleted(function () {
            static::$memoOrdered = null;
            static::$memoLookupMap = null;
        });
    }

    /**
     * Ambil seluruh pelaksana terurut abjad berdasarkan nama.
     */
    public static function allOrdered()
    {
        if (static::$memoOrdered !== null) {
            return static::$memoOrdered;
        }

        return static::$memoOrdered = static::orderBy('nama', 'asc')->get();
    }

    /**
     * Peta lookup case-insensitive berdasarkan nama bersih untuk auto-fill SPPD.
     */
    public static function lookupMapByName(): array
    {
        if (static::$memoLookupMap !== null) {
            return static::$memoLookupMap;
        }

        $map = [];
        foreach (static::allOrdered() as $item) {
            $key = mb_strtolower(trim((string) $item->nama), 'UTF-8');
            if ($key !== '') {
                $map[$key] = $item;
            }
        }
        return static::$memoLookupMap = $map;
    }
}
